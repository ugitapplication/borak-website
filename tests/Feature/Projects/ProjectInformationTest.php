<?php

namespace Tests\Feature\Projects;

use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\Amenity;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Projects\ProjectSpecifications;
use App\Support\Publishing\PublicationService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectInformationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Structured Project',
            'slug' => 'structured-project',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => ProjectStatus::Upcoming->value,
            'publication_status' => PublicationStatus::Draft->value,
        ], $overrides);
    }

    /**
     * Saving never publishes, so the project is created as a draft and
     * then published through the service: the lifecycle status stays
     * exactly what the form saved, independent of publication.
     */
    public function test_lifecycle_status_is_stored_independently_of_publication(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'project_status' => ProjectStatus::Ongoing->value,
                'short_description' => 'An ongoing development.',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'structured-project')->firstOrFail();

        app(PublicationService::class)->publish($project, $manager);

        $project->refresh();

        $this->assertSame(ProjectStatus::Ongoing, $project->project_status);
        $this->assertSame(PublicationStatus::Published, $project->publication_status);
    }

    public function test_structured_address_and_optional_coordinates_are_persisted(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'address' => '12 Road 5',
                'area' => 'Dhanmondi',
                'city' => 'Dhaka',
                'postal_code' => '1205',
                'latitude' => '23.7461000',
                'longitude' => '90.3760000',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'structured-project')->firstOrFail();

        $this->assertSame('12 Road 5', $project->address);
        $this->assertSame('Dhanmondi', $project->area);
        $this->assertSame('Dhaka', $project->city);
        $this->assertSame('1205', $project->postal_code);
        $this->assertSame('23.7461000', $project->latitude);
        $this->assertSame('90.3760000', $project->longitude);
        $this->assertTrue($project->hasCoordinates());
        $this->assertSame('12 Road 5, Dhanmondi, Dhaka, 1205', $project->locationSummary());
    }

    public function test_coordinates_remain_nullable_and_are_not_required(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['address' => 'Plot 7', 'city' => 'Dhaka']))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'structured-project')->firstOrFail();

        $this->assertNull($project->latitude);
        $this->assertNull($project->longitude);
        $this->assertFalse($project->hasCoordinates());
        $this->assertSame('Plot 7, Dhaka', $project->locationSummary());
    }

    public function test_construction_and_completion_dates_are_persisted_when_consistent(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'construction_started_at' => '2024-01-15',
                'expected_completion_at' => '2026-06-30',
                'actual_completion_at' => '2026-07-15',
                'parking_spaces' => 120,
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'structured-project')->firstOrFail();

        $this->assertSame('2024-01-15', $project->construction_started_at->format('Y-m-d'));
        $this->assertSame('2026-06-30', $project->expected_completion_at->format('Y-m-d'));
        $this->assertSame('2026-07-15', $project->actual_completion_at->format('Y-m-d'));
        $this->assertSame(120, $project->parking_spaces);
    }

    public function test_expected_completion_cannot_precede_construction_start(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'construction_started_at' => '2024-05-01',
                'expected_completion_at' => '2024-04-01',
            ]))
            ->call('create')
            ->assertHasFormErrors(['expected_completion_at']);

        $this->assertDatabaseMissing('projects', ['slug' => 'structured-project']);
    }

    public function test_actual_completion_cannot_precede_construction_start(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'construction_started_at' => '2024-05-01',
                'actual_completion_at' => '2024-01-01',
            ]))
            ->call('create')
            ->assertHasFormErrors(['actual_completion_at']);

        $this->assertDatabaseMissing('projects', ['slug' => 'structured-project']);
    }

    public function test_completion_dates_may_stay_nullable(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload(['construction_started_at' => '2024-05-01']))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'structured-project')->firstOrFail();

        $this->assertNotNull($project->construction_started_at);
        $this->assertNull($project->expected_completion_at);
        $this->assertNull($project->actual_completion_at);
    }

    public function test_grouped_specifications_are_normalised_and_persisted(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'specifications' => [
                    [
                        'group' => 'General',
                        'items' => [
                            ['label' => 'Architect', 'value' => 'XYZ Architects'],
                            ['label' => 'Structural engineer', 'value' => 'ABC Engineering'],
                        ],
                    ],
                    [
                        'group' => 'Building',
                        'items' => [
                            ['label' => 'Lift count', 'value' => '3'],
                        ],
                    ],
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'structured-project')->firstOrFail();

        $this->assertSame([
            [
                'group' => 'General',
                'items' => [
                    ['label' => 'Architect', 'value' => 'XYZ Architects'],
                    ['label' => 'Structural engineer', 'value' => 'ABC Engineering'],
                ],
            ],
            [
                'group' => 'Building',
                'items' => [
                    ['label' => 'Lift count', 'value' => '3'],
                ],
            ],
        ], $project->specifications);
    }

    public function test_normalisation_drops_completely_empty_groups_and_items(): void
    {
        $normalised = ProjectSpecifications::normalize([
            [
                'group' => 'General',
                'items' => [
                    ['label' => 'Architect', 'value' => 'XYZ'],
                    ['label' => '', 'value' => ''],
                ],
            ],
            [
                'group' => '',
                'items' => [['label' => '', 'value' => '']],
            ],
        ]);

        $this->assertSame([
            [
                'group' => 'General',
                'items' => [['label' => 'Architect', 'value' => 'XYZ']],
            ],
        ], $normalised);
    }

    public function test_malformed_specification_structures_are_rejected(): void
    {
        $cases = [
            'not-a-list' => 'General',
            'partially-filled-item' => [[
                'group' => 'General',
                'items' => [['label' => 'Architect', 'value' => '']],
            ]],
            'missing-group-name' => [[
                'group' => '',
                'items' => [['label' => 'Architect', 'value' => 'XYZ']],
            ]],
            'items-not-a-list' => [[
                'group' => 'General',
                'items' => 'Architect',
            ]],
        ];

        foreach ($cases as $case => $state) {
            try {
                ProjectSpecifications::normalize($state);

                $this->fail('Expected specifications to be rejected: '.$case);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(ProjectSpecifications::VALIDATION_KEY, $exception->errors(), $case);
            }
        }
    }

    public function test_display_rendering_ignores_malformed_stored_specifications(): void
    {
        $stored = [
            'not-an-array',
            ['group' => '', 'items' => []],
            ['group' => 'General', 'items' => 'broken'],
            ['group' => 'General', 'items' => [['label' => 'Architect', 'value' => 'XYZ'], ['label' => '', 'value' => '']]],
        ];

        $this->assertSame([
            [
                'group' => 'General',
                'items' => [['label' => 'Architect', 'value' => 'XYZ']],
            ],
        ], ProjectSpecifications::forDisplay($stored));
    }

    public function test_empty_specifications_are_stored_as_null(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(Project::query()->where('slug', 'structured-project')->firstOrFail()->specifications);
    }

    public function test_the_admin_project_view_renders_structured_information(): void
    {
        $project = Project::factory()->create([
            'specifications' => [
                ['group' => 'General', 'items' => [['label' => 'Architect', 'value' => 'XYZ Architects']]],
            ],
            'postal_code' => '1205',
        ]);

        $amenity = Amenity::factory()->create(['name' => 'Rooftop Garden']);
        $project->amenities()->attach($amenity);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get('/admin/projects/'.$project->getKey())
            ->assertOk()
            ->assertSee('XYZ Architects')
            ->assertSee('Rooftop Garden')
            ->assertSee('1205');
    }
}
