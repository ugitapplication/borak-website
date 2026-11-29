<?php

namespace Tests\Feature\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectMediaPickerTest extends TestCase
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
            'name' => 'Visual Picker Project',
            'slug' => 'visual-picker-project',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => 'upcoming',
            'publication_status' => 'draft',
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

    public function test_public_images_can_be_added_from_the_library_and_are_saved_in_selection_order(): void
    {
        $images = Media::factory()->public()->count(3)->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.gallery', 'addMediaLibraryItems', ['ids' => $images->pluck('id')->all()])
            ->assertSet('data.gallery', $images->pluck('id')->map(static fn (int $id): array => ['media_id' => (string) $id])->all())
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'visual-picker-project')->firstOrFail();

        $this->assertSame(
            $images->pluck('id')->all(),
            $this->mediaIdsFor($project, Project::MEDIA_FIELD_GALLERY),
        );
    }

    public function test_adding_the_same_image_twice_does_not_duplicate_the_selection(): void
    {
        $images = Media::factory()->public()->count(3)->create();
        $ids = $images->pluck('id')->all();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.gallery', 'addMediaLibraryItems', ['ids' => [$ids[0], $ids[0], $ids[1]]])
            ->call('callSchemaComponentMethod', 'form.gallery', 'addMediaLibraryItems', ['ids' => [$ids[1], $ids[2]]])
            ->assertSet('data.gallery', array_map(static fn (int $id): array => ['media_id' => (string) $id], $ids));
    }

    public function test_private_deleted_wrong_kind_and_missing_ids_are_rejected_by_the_image_pickers(): void
    {
        $public = Media::factory()->public()->create();
        $private = Media::factory()->create();
        $document = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.gallery', 'addMediaLibraryItems', ['ids' => [$public->getKey(), $private->getKey(), $document->getKey(), 999999]])
            ->assertSet('data.gallery', [['media_id' => (string) $public->getKey()]]);
    }

    public function test_floor_plan_picker_accepts_public_images_and_pdf_documents_only(): void
    {
        $public = Media::factory()->public()->create();
        $private = Media::factory()->create();
        $document = Media::factory()->public()->document()->create();
        $privateDocument = Media::factory()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.floor_plans', 'addMediaLibraryItems', ['ids' => [$public->getKey(), $private->getKey(), $document->getKey(), $privateDocument->getKey(), 999999]])
            ->assertSet('data.floor_plans', [
                ['media_id' => (string) $public->getKey()],
                ['media_id' => (string) $document->getKey()],
            ]);
    }

    public function test_document_pickers_accept_only_public_pdf_documents(): void
    {
        $image = Media::factory()->public()->create();
        $pdf = Media::factory()->public()->document()->create();
        $privatePdf = Media::factory()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.documents', 'addMediaLibraryItems', ['ids' => [$image->getKey(), $pdf->getKey(), $privatePdf->getKey()]])
            ->assertSet('data.documents', [(string) $pdf->getKey()])
            ->call('callSchemaComponentMethod', 'form.brochures', 'addMediaLibraryItems', ['ids' => [$pdf->getKey()]])
            ->assertSet('data.brochures', [(string) $pdf->getKey()]);
    }

    public function test_cover_selection_is_scalar_and_can_be_replaced_and_removed(): void
    {
        $first = Media::factory()->public()->create();
        $second = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.cover', 'addMediaLibraryItems', ['ids' => [$first->getKey()]])
            ->assertSet('data.cover', (string) $first->getKey())
            ->call('callSchemaComponentMethod', 'form.cover', 'addMediaLibraryItems', ['ids' => [$second->getKey()]])
            ->assertSet('data.cover', (string) $second->getKey())
            ->call('callSchemaComponentMethod', 'form.cover', 'removeMediaItem', ['mediaId' => (string) $second->getKey()])
            ->assertSet('data.cover', null);
    }

    public function test_reordering_accepts_only_permutations_of_the_current_selection(): void
    {
        $images = Media::factory()->public()->count(3)->create();
        $ids = $images->pluck('id')->all();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $component = Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.gallery', 'addMediaLibraryItems', ['ids' => $ids]);

        $component
            ->call('callSchemaComponentMethod', 'form.gallery', 'reorderMediaItems', ['orderedIds' => [$ids[2], $ids[0], $ids[1]]])
            ->assertSet('data.gallery', [
                ['media_id' => (string) $ids[2]],
                ['media_id' => (string) $ids[0]],
                ['media_id' => (string) $ids[1]],
            ])
            // Unknown id injected: order must not change.
            ->call('callSchemaComponentMethod', 'form.gallery', 'reorderMediaItems', ['orderedIds' => [$ids[2], $ids[0], 999999]])
            ->assertSet('data.gallery', [
                ['media_id' => (string) $ids[2]],
                ['media_id' => (string) $ids[0]],
                ['media_id' => (string) $ids[1]],
            ])
            // Missing id: order must not change.
            ->call('callSchemaComponentMethod', 'form.gallery', 'reorderMediaItems', ['orderedIds' => [$ids[0], $ids[1]]])
            ->assertSet('data.gallery', [
                ['media_id' => (string) $ids[2]],
                ['media_id' => (string) $ids[0]],
                ['media_id' => (string) $ids[1]],
            ]);
    }

    public function test_removing_an_item_detaches_the_project_reference_but_never_deletes_the_library_media(): void
    {
        $images = Media::factory()->public()->count(2)->create();
        $ids = $images->pluck('id')->all();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('callSchemaComponentMethod', 'form.gallery', 'addMediaLibraryItems', ['ids' => $ids])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'visual-picker-project')->firstOrFail();

        $this->assertSame($ids, $this->mediaIdsFor($project, Project::MEDIA_FIELD_GALLERY));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->assertSet('data.gallery', [
                ['media_id' => (string) $ids[0]],
                ['media_id' => (string) $ids[1]],
            ])
            ->call('callSchemaComponentMethod', 'form.gallery', 'removeMediaItem', ['mediaId' => (string) $ids[0]])
            ->assertSet('data.gallery', [['media_id' => (string) $ids[1]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$ids[1]], $this->mediaIdsFor($project->fresh(), Project::MEDIA_FIELD_GALLERY));
        $this->assertNotNull(Media::query()->find($ids[0]), 'Library media must survive detaching from the project.');
    }

    public function test_library_search_is_scoped_to_eligible_media_and_paginates(): void
    {
        Media::factory()->public()->count(25)->create();
        Media::factory()->public()->create(['title' => 'Lakeside Horizon Tower']);
        Media::factory()->create(); // private, not eligible
        Media::factory()->public()->document()->create(); // wrong kind for images

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $page = Livewire::test(CreateProject::class)->fillForm($this->basePayload());

        $first = $page->instance()->callSchemaComponentMethod('form.gallery', 'searchMediaLibrary', ['query' => '', 'page' => 1]);

        $this->assertSame(26, $first['total']);
        $this->assertCount(24, $first['items']);
        $this->assertSame(2, $first['lastPage']);

        $second = $page->instance()->callSchemaComponentMethod('form.gallery', 'searchMediaLibrary', ['query' => '', 'page' => 2]);

        $this->assertCount(2, $second['items']);

        $hit = $page->instance()->callSchemaComponentMethod('form.gallery', 'searchMediaLibrary', ['query' => 'horizon', 'page' => 1]);

        $this->assertSame(1, $hit['total']);
        $this->assertSame('Lakeside Horizon Tower', $hit['items'][0]['title']);

        $documents = $page->instance()->callSchemaComponentMethod('form.brochures', 'searchMediaLibrary', ['query' => '', 'page' => 1]);

        $this->assertSame(1, $documents['total']);
        $this->assertNull($documents['items'][0]['thumb']);
    }

    public function test_library_actions_require_the_media_view_permission(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $actor->roles->each->revokePermissionTo(Permissions::MEDIA_VIEW);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertFalse($actor->fresh()->can(Permissions::MEDIA_VIEW));

        $this->actingAs($actor);

        $page = Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload());

        foreach ([
            ['searchMediaLibrary', ['query' => '', 'page' => 1]],
            ['addMediaLibraryItems', ['ids' => [1]]],
            ['removeMediaItem', ['mediaId' => 1]],
            ['reorderMediaItems', ['orderedIds' => [1]]],
        ] as [$method, $arguments]) {
            try {
                // Resolve the component and dispatch through the same bridge
                // the frontend uses. Livewire turns the 403 into an error
                // response, so the authorization itself is asserted at the
                // dispatch boundary.
                $page->instance()->callSchemaComponentMethod('form.gallery', $method, $arguments);

                $this->fail("Expected a 403 HTTP exception for [{$method}] without media.view.");
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
    }

    public function test_a_stale_media_id_renders_as_a_removable_missing_card_instead_of_crashing(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'gallery' => [['media_id' => '999999']],
            ]))
            ->assertSee('This media is no longer available');
    }
}
