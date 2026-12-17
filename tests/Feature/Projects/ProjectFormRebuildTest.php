<?php

namespace Tests\Feature\Projects;

use App\Enums\LandAreaUnit;
use App\Enums\ProgressCalculationMode;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectFormRebuildTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rebuild Tower',
            'slug' => 'rebuild-tower',
            'category_id' => (string) ProjectCategory::factory()->create()->getKey(),
            'project_status' => 'upcoming',
            'publication_status' => PublicationStatus::Draft->value,
        ], $overrides);
    }

    public function test_project_without_a_land_category_is_not_a_land_project(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertFalse($project->isLand());
    }

    public function test_project_form_has_no_project_type_field(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->assertDontSee('Project type');
    }

    public function test_land_project_hides_building_fields_and_saves_land_fields(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $landCategoryId = (string) ProjectCategory::factory()->land()->create()->getKey();

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'category_id' => $landCategoryId,
                'building_count' => 3,
                'floor_label' => 'G+9',
                'total_units' => 40,
                'parking_spaces' => 20,
                'unit_types' => [
                    ['name' => 'Type A', 'bedrooms' => 3, 'bathrooms' => 2],
                ],
                'manual_progress_percentage' => 55,
                'plot_no' => 'Plot 12',
                'land_type' => 'Residential',
                'facing' => 'South-facing',
                'price_per_katha' => '2500000',
                'deed_mutation_status' => 'Mutation done',
                'road_size_value' => '40',
                'road_size_unit' => 'ft',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertTrue($project->isLand());
        $this->assertSame('Plot 12', $project->plot_no);
        $this->assertSame('Residential', $project->land_type);
        $this->assertSame('South-facing', $project->facing);
        $this->assertSame('2500000.00', (string) $project->price_per_katha);
        $this->assertSame('Mutation done', $project->deed_mutation_status);
        $this->assertSame('40.00', (string) $project->road_size_value);

        // Building facts submitted for a land project are ignored, not stored.
        $this->assertNull($project->building_count);
        $this->assertNull($project->floor_label);
        $this->assertNull($project->total_units);
        $this->assertNull($project->parking_spaces);
        $this->assertNull($project->unit_types);
        $this->assertNull($project->manual_progress_percentage);
    }

    public function test_space_size_range_saves_from_the_create_form(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'space_size_min_value' => '3000',
                'space_size_max_value' => '3500',
                'space_size_unit' => 'sqft',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertSame('3000.00', (string) $project->space_size_min_value);
        $this->assertSame('3500.00', (string) $project->space_size_max_value);
        $this->assertSame('sqft', $project->space_size_unit);
        $this->assertSame('3,000 – 3,500 sq ft', $project->spaceSizeLabel());
    }

    public function test_space_size_range_rejects_an_inverted_range(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'space_size_min_value' => '3500',
                'space_size_max_value' => '3000',
            ]))
            ->call('create')
            ->assertHasFormErrors(['space_size_max_value']);
    }

    public function test_payment_plan_must_total_100_when_every_stage_has_a_percent(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'payment_plan' => [
                    ['label' => 'On booking', 'percent' => '20', 'note' => null],
                    ['label' => 'On handover', 'percent' => '40', 'note' => null],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['payment_plan']);

        $this->assertNull(Project::query()->where('slug', 'rebuild-tower')->first());
    }

    public function test_payment_plan_totalling_100_saves(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'payment_plan' => [
                    ['label' => 'On booking', 'percent' => '20', 'note' => null],
                    ['label' => 'On handover', 'percent' => '80', 'note' => null],
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertSame(20, $project->payment_plan[0]['percent']);
        $this->assertSame(80, $project->payment_plan[1]['percent']);
    }

    public function test_payment_plan_with_a_blank_percent_saves_while_being_composed(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        // A stage whose percent is still blank means the plan is being
        // composed: the draft must save, and only a fully-percented
        // plan that does not add up is rejected.
        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'payment_plan' => [
                    ['label' => 'On booking', 'percent' => '20', 'note' => null],
                    ['label' => 'On handover', 'percent' => null, 'note' => null],
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertSame(20, $project->payment_plan[0]['percent']);
        $this->assertNull($project->payment_plan[1]['percent']);
    }

    public function test_space_size_min_only_saves_and_renders_as_a_single_value(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        // A project whose spaces are all the same size no longer has
        // to type the same number twice: the smallest alone is enough.
        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'space_size_min_value' => '3000',
                'space_size_unit' => 'sqft',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertSame('3000.00', (string) $project->space_size_min_value);
        $this->assertNull($project->space_size_max_value);
        $this->assertSame('3,000 sq ft', $project->spaceSizeLabel());
    }

    public function test_unit_size_field_is_removed_from_the_form(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        // Unit size and Space Size are one fact now: submitting a
        // Unit size through the create form stores nothing — Space
        // Size is the single size input.
        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'unit_size_value' => '1450',
                'unit_size_unit' => 'sqft',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertNull($project->unit_size_value);
        $this->assertNull($project->space_size_min_value);
    }

    public function test_editing_a_project_keeps_its_stored_unit_size(): void
    {
        $project = Project::factory()->create([
            'unit_size_value' => 1450,
            'unit_size_unit' => 'sqft',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['name' => 'Rebuild Tower Renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        // The field is gone from the form, but the stored value must
        // survive an edit: it still renders, as the Space Size row.
        $this->assertSame('1450.00', (string) $fresh->unit_size_value);
        $this->assertSame('1,450 sq ft', $fresh->spaceSizeLabel());
    }

    public function test_land_project_ignores_the_space_size_range(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $landCategoryId = (string) ProjectCategory::factory()->land()->create()->getKey();

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'category_id' => $landCategoryId,
                'space_size_min_value' => '3000',
                'space_size_max_value' => '3500',
                'space_size_unit' => 'sqft',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertTrue($project->isLand());
        $this->assertNull($project->space_size_min_value);
        $this->assertNull($project->space_size_max_value);
    }

    public function test_switching_a_project_to_land_keeps_its_stored_progress_and_unit_types(): void
    {
        $project = Project::factory()->create([
            'progress_calculation_mode' => ProgressCalculationMode::Manual,
            'manual_progress_percentage' => 60,
            'unit_types' => [
                ['name' => 'Type A', 'bedrooms' => 3, 'bathrooms' => 2, 'size' => null, 'plan_media_id' => null, 'note' => null],
            ],
        ]);
        $project->workItems()->create([
            'name' => 'Foundation',
            'progress_percentage' => 100,
            'weight_percentage' => '100.00',
            'display_order' => 0,
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $landCategoryId = (string) ProjectCategory::factory()->land()->create()->getKey();

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['category_id' => $landCategoryId])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        $this->assertTrue($fresh->isLand());
        $this->assertSame(60, $fresh->manual_progress_percentage);
        $this->assertSame(ProgressCalculationMode::Manual, $fresh->progress_calculation_mode);
        $this->assertCount(1, $fresh->workItems);
        $this->assertSame('Type A', $fresh->unit_types[0]['name']);
    }

    public function test_specification_label_select_stores_the_picked_label(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'specifications' => [
                    ['group' => 'General', 'items' => [
                        ['label_choice' => 'Lift count', 'value' => '2'],
                        ['label_choice' => 'custom', 'label_custom' => 'Solar panels', 'value' => 'Yes'],
                    ]],
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertSame('Lift count', $project->specifications[0]['items'][0]['label']);
        $this->assertSame('Solar panels', $project->specifications[0]['items'][1]['label']);
    }

    public function test_editing_a_project_keeps_its_specification_labels(): void
    {
        $project = Project::factory()->create([
            'specifications' => [
                ['group' => 'General', 'items' => [
                    ['label' => 'Lift count', 'value' => '2'],
                    ['label' => 'Solar panels', 'value' => 'Yes'],
                ]],
            ],
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['name' => 'Rebuild Tower Renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $project->fresh();

        $this->assertSame('Lift count', $fresh->specifications[0]['items'][0]['label']);
        $this->assertSame('Solar panels', $fresh->specifications[0]['items'][1]['label']);
    }

    public function test_progress_mode_defaults_to_manual_on_create(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload())
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'rebuild-tower')->firstOrFail();

        $this->assertSame(ProgressCalculationMode::Manual, $project->progress_calculation_mode);
    }

    public function test_weight_is_required_when_automatic_mode_is_selected(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'progress_calculation_mode' => ProgressCalculationMode::Automatic->value,
                'work_items' => [
                    ['name' => 'Foundation', 'progress_percentage' => 50],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['work_items.0.weight_percentage']);
    }

    public function test_canonical_url_is_capped_at_255_and_seo_description_at_160(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'canonical_url' => 'https://example.test/'.str_repeat('a', 300),
            ]))
            ->call('create')
            ->assertHasFormErrors(['canonical_url']);

        Livewire::test(CreateProject::class)
            ->fillForm($this->basePayload([
                'slug' => 'rebuild-tower-two',
                'seo_description' => str_repeat('a', 200),
            ]))
            ->call('create')
            ->assertHasFormErrors(['seo_description']);
    }

    public function test_publish_checklist_is_shown_on_the_create_form(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->assertOk()
            ->assertSee('Before you publish')
            ->assertSee('Still missing');
    }

    public function test_availability_warning_shows_when_an_available_row_has_no_toggle(): void
    {
        $project = Project::factory()->create([
            'is_for_sale' => false,
            'is_for_rent' => false,
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
            ],
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->assertSee('Switch one of the toggles on.');
    }

    public function test_availability_warning_shows_when_every_row_is_sold_but_a_toggle_is_on(): void
    {
        $project = Project::factory()->create([
            'is_for_sale' => true,
            'is_for_rent' => false,
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Sold', 'price' => ''],
            ],
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->assertSee('Switch the toggle off, or add an Available row.');
    }

    public function test_card_shows_no_pill_when_every_availability_row_is_sold(): void
    {
        Project::factory()->published()->create([
            'slug' => 'all-sold-tower',
            'is_for_sale' => true,
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Sold', 'price' => ''],
            ],
        ]);

        $this->get('/projects')
            ->assertOk()
            ->assertDontSee('For sale');
    }

    public function test_card_shows_the_pill_when_an_availability_row_is_available(): void
    {
        Project::factory()->published()->create([
            'slug' => 'one-free-tower',
            'is_for_sale' => true,
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
            ],
        ]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('For sale');
    }

    public function test_land_project_detail_page_hides_building_sections(): void
    {
        Project::factory()->land()->published()->create([
            'slug' => 'open-plot',
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
        ]);

        $this->get('/projects/open-plot')
            ->assertOk()
            ->assertDontSee('Unit types')
            ->assertDontSee('Construction progress');
    }

    public function test_tagline_renders_as_the_overview_heading(): void
    {
        Project::factory()->published()->create([
            'slug' => 'tagged-tower',
            'tagline' => 'A quiet address above the city',
        ]);

        $this->get('/projects/tagged-tower')
            ->assertOk()
            ->assertSee('<h2 class="project-detail__title">A quiet address above the city</h2>', false);
    }

    public function test_no_tagline_means_no_overview_heading(): void
    {
        Project::factory()->published()->create([
            'slug' => 'plain-tagged-tower',
            'short_description' => 'A short description.',
        ]);

        $html = $this->get('/projects/plain-tagged-tower')->assertOk()->getContent();

        $overview = Str::betweenFirst($html, '<section id="overview"', '</section>');

        $this->assertStringNotContainsString('<h2 class="project-detail__title">', $overview);
    }
}
