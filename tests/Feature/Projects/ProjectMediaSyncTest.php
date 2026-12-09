<?php

namespace Tests\Feature\Projects;

use App\Domain\Projects\Services\ProjectMediaSynchronizer;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Media\MediaStorageService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectMediaSyncTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function imageHtml(Media $media): string
    {
        return '<p>Body</p><img src="https://example.test/storage/media/test.jpg" data-media-id="'.$media->getKey().'" alt="Image">';
    }

    private function rawImageHtml(string $mediaId): string
    {
        return '<p>Body</p><img src="https://example.test/storage/media/test.jpg" data-media-id="'.$mediaId.'" alt="Image">';
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Media Project',
            'slug' => 'media-project',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => 'upcoming',
            'publication_status' => PublicationStatus::Draft->value,
        ], $overrides);
    }

    private function createProject(array $overrides = []): Project
    {
        return Project::factory()->create($overrides);
    }

    /**
     * @return array<int, int>
     */
    private function mediaIdsFor(Project $project, string $field): array
    {
        return MediaReference::query()
            ->where('referenceable_type', $project->getMorphClass())
            ->where('referenceable_id', $project->getKey())
            ->where('reference_field', $field)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('media_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function test_cover_gallery_and_brochures_are_synced_on_create(): void
    {
        $cover = Media::factory()->public()->create();
        $galleryA = Media::factory()->public()->create();
        $galleryB = Media::factory()->public()->create();
        $brochure = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'cover' => (string) $cover->getKey(),
                'gallery' => [
                    ['media_id' => (string) $galleryA->getKey()],
                    ['media_id' => (string) $galleryB->getKey()],
                ],
                'brochures' => [(string) $brochure->getKey()],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'media-project')->firstOrFail();

        $this->assertSame([$cover->getKey()], $this->mediaIdsFor($project, 'cover'));
        $this->assertSame([$galleryA->getKey(), $galleryB->getKey()], $this->mediaIdsFor($project, 'gallery'));
        $this->assertSame([$brochure->getKey()], $this->mediaIdsFor($project, 'brochures'));

        $sortOrders = MediaReference::query()
            ->where('referenceable_id', $project->getKey())
            ->where('reference_field', 'gallery')
            ->orderBy('sort_order')
            ->pluck('sort_order')
            ->all();

        $this->assertSame([0, 1], $sortOrders);
    }

    public function test_gallery_order_is_persisted_and_can_be_changed(): void
    {
        $galleryA = Media::factory()->public()->create();
        $galleryB = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'ordered']);

        app(MediaReferenceSynchronizer::class)->sync($project, 'gallery', [$galleryA->getKey(), $galleryB->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'gallery' => [
                    ['media_id' => (string) $galleryB->getKey()],
                    ['media_id' => (string) $galleryA->getKey()],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$galleryB->getKey(), $galleryA->getKey()], $this->mediaIdsFor($project->fresh(), 'gallery'));
    }

    public function test_removed_gallery_items_are_detached_and_others_kept(): void
    {
        $galleryA = Media::factory()->public()->create();
        $galleryB = Media::factory()->public()->create();
        $galleryC = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'detach']);

        app(MediaReferenceSynchronizer::class)->sync($project, 'gallery', [$galleryA->getKey(), $galleryB->getKey(), $galleryC->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'gallery' => [
                    ['media_id' => (string) $galleryC->getKey()],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$galleryC->getKey()], $this->mediaIdsFor($project->fresh(), 'gallery'));
    }

    public function test_saving_one_project_never_touches_another_projects_references(): void
    {
        $shared = Media::factory()->public()->create();
        $first = $this->createProject(['slug' => 'first']);
        $second = $this->createProject(['slug' => 'second']);

        app(MediaReferenceSynchronizer::class)->sync($first, 'gallery', [$shared->getKey()]);
        app(MediaReferenceSynchronizer::class)->sync($second, 'gallery', [$shared->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $first->getRouteKey()])
            ->fillForm(['gallery' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([], $this->mediaIdsFor($first->fresh(), 'gallery'));
        $this->assertSame([$shared->getKey()], $this->mediaIdsFor($second->fresh(), 'gallery'));
    }

    public function test_private_image_in_cover_rejects_the_whole_save(): void
    {
        $private = Media::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['cover' => (string) $private->getKey()]))
            ->call('create')
            ->assertHasFormErrors(['cover']);

        $this->assertDatabaseMissing('projects', ['slug' => 'media-project']);
        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_missing_media_in_gallery_rejects_the_whole_save(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'gallery' => [
                    ['media_id' => '999999'],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['gallery']);

        $this->assertDatabaseMissing('projects', ['slug' => 'media-project']);
        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_soft_deleted_media_is_rejected(): void
    {
        $media = Media::factory()->public()->create();
        app(MediaStorageService::class)->delete($media);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['cover' => (string) $media->getKey()]))
            ->call('create')
            ->assertHasFormErrors(['cover']);
    }

    public function test_pdf_cannot_be_used_as_a_cover_image(): void
    {
        $pdf = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['cover' => (string) $pdf->getKey()]))
            ->call('create')
            ->assertHasFormErrors(['cover']);
    }

    public function test_public_image_cannot_be_attached_as_a_brochure(): void
    {
        $image = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['brochures' => [(string) $image->getKey()]]))
            ->call('create')
            ->assertHasFormErrors(['brochures']);
    }

    public function test_non_pdf_document_cannot_be_attached_as_a_brochure(): void
    {
        $wordDocument = Media::factory()->public()->create([
            'category' => Media::CATEGORY_DOCUMENT,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'extension' => 'docx',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['brochures' => [(string) $wordDocument->getKey()]]))
            ->call('create')
            ->assertHasFormErrors(['brochures']);
    }

    /**
     * The Documents picker is gone from the form, but documents stored
     * under the old role must survive an ordinary save untouched.
     */
    public function test_existing_document_references_are_kept_when_saving(): void
    {
        $document = Media::factory()->public()->document()->create();
        $project = $this->createProject(['slug' => 'kept-documents']);

        app(MediaReferenceSynchronizer::class)->sync($project, 'documents', [$document->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['name' => 'Kept Documents Renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$document->getKey()], $this->mediaIdsFor($project->fresh(), 'documents'));
    }

    public function test_duplicate_gallery_selections_are_rejected(): void
    {
        $image = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'gallery' => [
                    ['media_id' => (string) $image->getKey()],
                    ['media_id' => (string) $image->getKey()],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['gallery']);

        $this->assertDatabaseMissing('projects', ['slug' => 'media-project']);
    }

    public function test_multiple_cover_selections_are_rejected_by_the_synchronizer(): void
    {
        $first = Media::factory()->public()->create();
        $second = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'cover-list']);

        $this->expectException(ValidationException::class);

        app(ProjectMediaSynchronizer::class)->sync($project, [
            Project::MEDIA_FIELD_COVER => [$first->getKey(), $second->getKey()],
        ]);
    }

    public function test_embedded_description_image_is_extracted_and_validated(): void
    {
        $image = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['detailed_description' => $this->imageHtml($image)]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'media-project')->firstOrFail();

        $this->assertSame([$image->getKey()], $this->mediaIdsFor($project, 'description'));
    }

    public function test_embedded_private_image_rejects_the_whole_save(): void
    {
        $private = Media::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['detailed_description' => $this->rawImageHtml((string) $private->getKey())]))
            ->call('create')
            ->assertHasFormErrors(['detailed_description']);

        $this->assertDatabaseMissing('projects', ['slug' => 'media-project']);
        $this->assertDatabaseCount('media_references', 0);
    }

    public function test_embedded_image_is_detached_when_the_description_is_cleared(): void
    {
        $image = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'detach-desc', 'detailed_description' => $this->imageHtml($image)]);

        app(MediaReferenceSynchronizer::class)->sync($project, 'description', [$image->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['detailed_description' => '<p>Plain text only.</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([], $this->mediaIdsFor($project->fresh(), 'description'));
    }

    public function test_invalid_embedded_id_on_update_rolls_the_record_back(): void
    {
        $image = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'rollback']);

        app(MediaReferenceSynchronizer::class)->sync($project, 'description', [$image->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['detailed_description' => $this->rawImageHtml('999999')])
            ->call('save')
            ->assertHasFormErrors(['detailed_description']);

        $this->assertSame([$image->getKey()], $this->mediaIdsFor($project->fresh(), 'description'));
    }

    public function test_restoring_a_project_keeps_its_media_references(): void
    {
        $cover = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'restore-me']);

        app(MediaReferenceSynchronizer::class)->sync($project, 'cover', [$cover->getKey()]);

        $project->delete();

        $this->assertSoftDeleted('projects', ['id' => $project->getKey()]);
        $this->assertDatabaseHas('media_references', [
            'media_id' => $cover->getKey(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => 'cover',
        ]);

        $project->restore();

        $this->assertNotSoftDeleted('projects', ['id' => $project->getKey()]);
        $this->assertSame([$cover->getKey()], $this->mediaIdsFor($project->fresh(), 'cover'));
    }

    public function test_deleting_a_project_does_not_delete_media(): void
    {
        $media = Media::factory()->public()->create();
        $project = $this->createProject(['slug' => 'keep-media']);

        app(MediaReferenceSynchronizer::class)->sync($project, 'cover', [$media->getKey()]);

        $project->delete();

        $this->assertNotNull(Media::query()->find($media->getKey()));
        $this->assertNotNull(Media::withTrashed()->find($media->getKey()));
    }

    public function test_unauthorized_user_cannot_open_the_create_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/projects/create')->assertForbidden();
    }
}
