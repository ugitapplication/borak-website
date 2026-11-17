<?php

namespace Tests\Feature\Projects;

use App\Domain\Projects\Services\ProjectMediaUploadService;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Media\MediaReferenceSynchronizer;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectMediaUploadTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        config()->set('media.disks.public', 'public');
        config()->set('media.disks.private', 'local');

        $this->seedAccessControl();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Uploaded Project',
            'slug' => 'uploaded-project',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => 'upcoming',
            'publication_status' => PublicationStatus::Draft->value,
        ], $overrides);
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

    private function image(string $name = 'image.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 800, 600);
    }

    private function pdf(string $name = 'document.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%fake-body\n%%EOF");
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, string>
     */
    private function namesForIds(array $ids): array
    {
        $names = Media::query()->whereIn('id', $ids)->pluck('original_name', 'id');

        return array_map(static fn (int $id): string => (string) $names[$id], $ids);
    }

    public function test_a_cover_image_can_be_uploaded_directly_from_the_project_form(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'cover_uploads' => [$this->image('cover.jpg')],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'uploaded-project')->firstOrFail();
        $media = Media::query()->sole();

        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame(Media::CATEGORY_IMAGE, $media->category);
        $this->assertSame([$media->getKey()], $this->mediaIdsFor($project, Project::MEDIA_FIELD_COVER));
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_multiple_gallery_images_can_be_uploaded_and_are_appended_after_library_selections(): void
    {
        $libraryImage = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'gallery' => [['media_id' => (string) $libraryImage->getKey()]],
                'gallery_uploads' => [
                    $this->image('first.jpg'),
                    $this->image('second.jpg'),
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'uploaded-project')->firstOrFail();
        $galleryIds = $this->mediaIdsFor($project, Project::MEDIA_FIELD_GALLERY);

        $this->assertSame($libraryImage->getKey(), $galleryIds[0]);
        $this->assertSame(['first.jpg', 'second.jpg'], array_slice($this->namesForIds($galleryIds), 1));
    }

    public function test_an_uploaded_cover_replaces_the_selected_library_cover(): void
    {
        $existingCover = Media::factory()->public()->create();
        $project = Project::factory()->create(['slug' => 'replace-cover']);

        app(MediaReferenceSynchronizer::class)->sync($project, Project::MEDIA_FIELD_COVER, [$existingCover->getKey()]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'cover' => (string) $existingCover->getKey(),
                'cover_uploads' => [$this->image('replacement.jpg')],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $uploaded = Media::query()->whereKeyNot($existingCover->getKey())->sole();

        $this->assertSame([$uploaded->getKey()], $this->mediaIdsFor($project->fresh(), Project::MEDIA_FIELD_COVER));
        $this->assertNotNull(Media::query()->find($existingCover->getKey()));
    }

    public function test_floor_plan_uploads_keep_their_uploaded_order(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'floor_plan_uploads' => [
                    $this->image('plan-a.jpg'),
                    $this->image('plan-b.jpg'),
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'uploaded-project')->firstOrFail();

        $this->assertSame(
            ['plan-a.jpg', 'plan-b.jpg'],
            $this->namesForIds($this->mediaIdsFor($project, Project::MEDIA_FIELD_FLOOR_PLANS)),
        );
    }

    public function test_pdf_uploads_are_accepted_for_document_roles(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'brochure_uploads' => [$this->pdf('brochure.pdf')],
                'document_uploads' => [$this->pdf('approval.pdf')],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'uploaded-project')->firstOrFail();
        $brochure = Media::query()->where('original_name', 'brochure.pdf')->sole();
        $document = Media::query()->where('original_name', 'approval.pdf')->sole();

        $this->assertSame(Media::CATEGORY_DOCUMENT, $brochure->category);
        $this->assertSame(Media::VISIBILITY_PUBLIC, $brochure->visibility);
        $this->assertSame([$brochure->getKey()], $this->mediaIdsFor($project, Project::MEDIA_FIELD_BROCHURES));
        $this->assertSame([$document->getKey()], $this->mediaIdsFor($project, Project::MEDIA_FIELD_DOCUMENTS));
    }

    public function test_a_document_uploaded_into_an_image_role_is_rejected_and_cleaned_up(): void
    {
        $user = $this->userWithRole(Roles::CONTENT_MANAGER);

        try {
            app(ProjectMediaUploadService::class)->store([
                'gallery_uploads' => [$this->pdf()],
            ], $user);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('data.gallery_uploads', $exception->errors());
        }

        $this->assertSame(0, Media::query()->count());
        $this->assertSame(1, Media::withTrashed()->count());
    }

    public function test_an_image_uploaded_into_a_document_role_is_rejected_and_cleaned_up(): void
    {
        $user = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->expectException(ValidationException::class);

        try {
            app(ProjectMediaUploadService::class)->store([
                'document_uploads' => [$this->image('photo.jpg')],
            ], $user);
        } finally {
            $this->assertSame(0, Media::query()->count());
        }
    }

    public function test_uploaded_media_is_discarded_when_the_project_save_fails(): void
    {
        $private = Media::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'cover_uploads' => [$this->image('orphan.jpg')],
                'detailed_description' => '<p>Body</p><img src="x" data-media-id="'.$private->getKey().'" alt="Secret">',
            ]))
            ->call('create')
            ->assertHasFormErrors(['detailed_description']);

        $this->assertDatabaseMissing('projects', ['slug' => 'uploaded-project']);
        $this->assertDatabaseCount('media_references', 0);
        $this->assertSoftDeleted('media', ['original_name' => 'orphan.jpg']);

        $orphan = Media::withTrashed()->where('original_name', 'orphan.jpg')->firstOrFail();

        Storage::disk('public')->assertMissing($orphan->path);
        $this->assertNotSoftDeleted('media', ['id' => $private->getKey()]);
    }

    public function test_uploading_without_saving_creates_no_media_record(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'cover_uploads' => [$this->image('pending.jpg')],
            ]));

        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('media_references', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_uploading_without_the_media_upload_permission_is_forbidden_and_leaves_no_media(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $actor->roles->each->revokePermissionTo(Permissions::MEDIA_UPLOAD);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertFalse($actor->fresh()->can(Permissions::MEDIA_UPLOAD));

        $this->actingAs($actor);

        try {
            Livewire::test(CreateProject::class)
                ->fillForm($this->basePayload([
                    'cover_uploads' => [$this->image('forbidden.jpg')],
                ]))
                ->call('create');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_media_uploads_are_rejected_for_users_without_project_create_access(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/projects/create')->assertForbidden();
    }
}
