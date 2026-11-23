<?php

namespace Tests\Feature\Projects;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Amenities\Pages\CreateAmenity;
use App\Filament\Resources\Amenities\Pages\EditAmenity;
use App\Filament\Resources\Amenities\Pages\ListAmenities;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Amenity;
use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Amenities\AmenityIcon;
use App\Support\Media\MediaUrlResolver;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class AmenityManagementTest extends TestCase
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
            'name' => 'Amenity Project',
            'slug' => 'amenity-project',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => 'upcoming',
            'publication_status' => PublicationStatus::Draft->value,
        ], $overrides);
    }

    public function test_content_manager_can_create_an_amenity(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Swimming Pool',
                'slug' => 'swimming-pool',
                'description' => 'A heated outdoor pool.',
                'icon' => AmenityIcon::Pool->value,
                'display_order' => 4,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $amenity = Amenity::query()->where('slug', 'swimming-pool')->firstOrFail();

        $this->assertSame('Swimming Pool', $amenity->name);
        $this->assertSame(AmenityIcon::Pool->value, $amenity->icon);
        $this->assertSame(4, $amenity->display_order);
        $this->assertTrue($amenity->is_active);
    }

    public function test_slugs_must_be_unique_and_canonical(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Amenity::factory()->create(['slug' => 'gym']);

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Roof Gym',
                'slug' => 'gym',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertDatabaseCount('amenities', 1);

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Covered Parking',
                'slug' => 'Covered Parking!',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_updating_an_amenity_preserves_existing_assignments(): void
    {
        $amenity = Amenity::factory()->create(['name' => 'Old Parking']);
        $project = Project::factory()->create();
        $project->amenities()->attach($amenity);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditAmenity::class, ['record' => $amenity->getRouteKey()])
            ->fillForm(['name' => 'Covered Parking'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Covered Parking', $amenity->fresh()->name);
        $this->assertSame([$amenity->getKey()], $project->amenities()->pluck('amenities.id')->all());
    }

    public function test_amenity_authorization_follows_the_role_permissions(): void
    {
        $amenity = Amenity::factory()->create();

        $viewer = $this->userWithRole(Roles::VIEWER);
        $editor = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $outsider = User::factory()->create();

        $this->assertTrue($viewer->can(Permissions::AMENITIES_VIEW));
        $this->assertFalse($viewer->can('create', Amenity::class));
        $this->assertFalse($viewer->can('update', $amenity));
        $this->assertFalse($viewer->can('delete', $amenity));

        $this->assertTrue($editor->can('viewAny', Amenity::class));
        $this->assertFalse($editor->can('create', Amenity::class));

        $this->assertTrue($manager->can('create', Amenity::class));
        $this->assertTrue($manager->can('update', $amenity));
        $this->assertTrue($manager->can('delete', $amenity));

        $this->assertFalse($outsider->can('viewAny', Amenity::class));
    }

    public function test_amenities_can_be_assigned_and_detached_from_a_project(): void
    {
        $pool = Amenity::factory()->create();
        $gym = Amenity::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'amenities' => [(string) $pool->getKey(), (string) $gym->getKey()],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'amenity-project')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [$pool->getKey(), $gym->getKey()],
            $project->amenities()->pluck('amenities.id')->all(),
        );

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['amenities' => [(string) $pool->getKey()]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$pool->getKey()], $project->fresh()->amenities()->pluck('amenities.id')->all());
        $this->assertNotNull(Amenity::query()->find($gym->getKey()));
    }

    public function test_duplicate_amenity_relationships_are_prevented(): void
    {
        $pool = Amenity::factory()->create();
        $project = Project::factory()->create();

        $project->amenities()->sync([$pool->getKey(), $pool->getKey()]);

        $this->assertSame(1, $project->amenities()->count());

        $this->expectException(QueryException::class);

        $project->amenities()->attach($pool->getKey());
    }

    public function test_inactive_amenities_cannot_be_newly_assigned(): void
    {
        $inactive = Amenity::factory()->inactive()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'amenities' => [(string) $inactive->getKey()],
            ]))
            ->call('create')
            ->assertHasFormErrors(['amenities.0']);

        $this->assertDatabaseMissing('projects', ['slug' => 'amenity-project']);
    }

    public function test_an_inactive_assignment_survives_unrelated_project_edits(): void
    {
        $amenity = Amenity::factory()->create();
        $project = Project::factory()->create(['slug' => 'existing-project']);
        $project->amenities()->attach($amenity);

        $amenity->update(['is_active' => false]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['name' => 'Renamed Project'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Renamed Project', $project->fresh()->name);
        $this->assertSame([$amenity->getKey()], $project->fresh()->amenities()->pluck('amenities.id')->all());
    }

    public function test_amenities_in_use_cannot_be_deleted_but_unused_ones_can(): void
    {
        $used = Amenity::factory()->create();
        $unused = Amenity::factory()->create();

        $project = Project::factory()->create();
        $project->amenities()->attach($used);

        $this->assertFalse($used->isDeletable());
        $this->assertTrue($unused->isDeletable());

        $unused->delete();

        $this->assertDatabaseMissing('amenities', ['id' => $unused->getKey()]);
        $this->assertDatabaseHas('amenities', ['id' => $used->getKey()]);
    }

    public function test_unknown_icons_are_ignored_and_known_icons_resolve(): void
    {
        $this->assertSame(AmenityIcon::Parking, AmenityIcon::fromStored('parking'));
        $this->assertNull(AmenityIcon::fromStored('made-up-icon'));
        $this->assertNull(AmenityIcon::fromStored(null));
        $this->assertArrayHasKey('parking', AmenityIcon::options());
    }

    public function test_content_manager_can_save_a_custom_icon_from_the_media_library(): void
    {
        $media = Media::factory()->public()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Rooftop Lounge',
                'slug' => 'rooftop-lounge',
                'icon' => AmenityIcon::Pool->value,
                'custom_icon_media_id' => (string) $media->getKey(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $amenity = Amenity::query()->where('slug', 'rooftop-lounge')->firstOrFail();

        $this->assertSame(AmenityIcon::Pool->value, $amenity->icon);
        $this->assertSame((int) $media->getKey(), $amenity->custom_icon_media_id);
    }

    public function test_private_media_and_documents_are_rejected_as_a_custom_icon(): void
    {
        $privateImage = Media::factory()->create();
        $publicDocument = Media::factory()->public()->document()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Private Icon',
                'slug' => 'private-icon',
                'custom_icon_media_id' => (string) $privateImage->getKey(),
            ])
            ->call('create')
            ->assertHasFormErrors(['custom_icon_media_id']);

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Document Icon',
                'slug' => 'document-icon',
                'custom_icon_media_id' => (string) $publicDocument->getKey(),
            ])
            ->call('create')
            ->assertHasFormErrors(['custom_icon_media_id']);

        $this->assertDatabaseCount('amenities', 0);
    }

    public function test_project_page_prefers_the_custom_icon_image_over_the_curated_icon(): void
    {
        $media = Media::factory()->public()->create();
        $amenity = Amenity::factory()->create([
            'icon' => AmenityIcon::Pool->value,
            'custom_icon_media_id' => $media->getKey(),
        ]);

        $project = Project::factory()->published()->create(['slug' => 'custom-icon-tower']);
        $project->amenities()->attach($amenity);

        $url = app(MediaUrlResolver::class)->url($media, 'thumb');

        $this->get('/projects/custom-icon-tower')
            ->assertOk()
            ->assertSee($amenity->name)
            ->assertSee($url)
            ->assertDontSee(AmenityIcon::Pool->svgBody(), false);
    }

    public function test_project_page_falls_back_to_the_curated_icon_without_a_custom_image(): void
    {
        $amenity = Amenity::factory()->create(['icon' => AmenityIcon::Pool->value]);

        $project = Project::factory()->published()->create(['slug' => 'curated-icon-tower']);
        $project->amenities()->attach($amenity);

        $this->get('/projects/curated-icon-tower')
            ->assertOk()
            ->assertSee($amenity->name)
            ->assertSee(AmenityIcon::Pool->svgBody(), false);
    }

    public function test_amenities_list_shows_the_custom_icon_image(): void
    {
        $media = Media::factory()->public()->create();
        Amenity::factory()->create([
            'name' => 'List Custom Icon',
            'icon' => null,
            'custom_icon_media_id' => $media->getKey(),
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ListAmenities::class)
            ->assertSee('List Custom Icon')
            ->assertSee(app(MediaUrlResolver::class)->url($media, 'thumb'));
    }

    public function test_amenities_list_shows_the_curated_icon_when_there_is_no_custom_image(): void
    {
        Amenity::factory()->create([
            'name' => 'List Curated Icon',
            'icon' => AmenityIcon::Pool->value,
            'custom_icon_media_id' => null,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ListAmenities::class)
            ->assertSee('List Curated Icon')
            ->assertSee(AmenityIcon::Pool->svgBody(), false);
    }

    public function test_content_manager_can_upload_a_new_icon_from_the_amenity_form(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Indoor Games Room',
                'slug' => 'indoor-games-room',
                'icon' => AmenityIcon::Pool->value,
                'icon_upload' => UploadedFile::fake()->image('games-room.png', 256, 256),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $amenity = Amenity::query()->where('slug', 'indoor-games-room')->firstOrFail();

        $this->assertNull($amenity->icon);
        $this->assertNotNull($amenity->custom_icon_media_id);

        $media = Media::query()->findOrFail($amenity->custom_icon_media_id);

        $this->assertSame(Media::VISIBILITY_PUBLIC, $media->visibility);
        $this->assertSame(Media::CATEGORY_IMAGE, $media->category);
        $this->assertSame('Indoor Games Room', $media->alt_text);
        $this->assertSame($manager->getKey(), $media->uploaded_by);
        $this->assertTrue(Storage::disk('public')->exists($media->path));
    }

    public function test_editing_an_amenity_can_replace_the_icon_with_an_upload(): void
    {
        $amenity = Amenity::factory()->create([
            'icon' => AmenityIcon::Gym->value,
            'custom_icon_media_id' => null,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditAmenity::class, ['record' => $amenity->getRouteKey()])
            ->fillForm([
                'icon_upload' => UploadedFile::fake()->image('new-icon.png', 128, 128),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $amenity->refresh();

        $this->assertNull($amenity->icon);
        $this->assertNotNull($amenity->custom_icon_media_id);
        $this->assertSame(
            Media::VISIBILITY_PUBLIC,
            Media::query()->findOrFail($amenity->custom_icon_media_id)->visibility,
        );
    }

    public function test_a_non_image_cannot_be_uploaded_as_an_icon(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateAmenity::class)
            ->fillForm([
                'name' => 'Bad Icon',
                'slug' => 'bad-icon',
                'icon_upload' => UploadedFile::fake()->create('icon.svg', 4, 'image/svg+xml'),
            ])
            ->call('create')
            ->assertHasFormErrors(['icon_upload']);

        $this->assertDatabaseCount('amenities', 0);
        $this->assertDatabaseCount('media', 0);
    }
}
