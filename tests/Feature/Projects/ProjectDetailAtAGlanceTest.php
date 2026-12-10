<?php

namespace Tests\Feature\Projects;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectWorkItem;
use App\Support\Media\MediaUrlResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectDetailAtAGlanceTest extends TestCase
{
    use RefreshDatabase;

    private function attachMedia(Project $project, Media $media, string $field, ?int $sortOrder = null): MediaReference
    {
        return MediaReference::query()->create([
            'media_id' => $media->getKey(),
            'referenceable_type' => $project->getMorphClass(),
            'referenceable_id' => $project->getKey(),
            'reference_field' => $field,
            'sort_order' => $sortOrder ?? 0,
        ]);
    }

    public function test_at_a_glance_panel_shows_stored_fields_and_katha_conversion(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'glance-tower',
            'project_status' => ProjectStatus::Ongoing,
            'total_units' => 42,
            'floor_count' => 12,
            'floor_label' => 'G+12',
            'basement_count' => 2,
            'land_area_value' => 7200,
            'land_area_unit' => LandAreaUnit::Sqft, // 10 katha
            'rajuk_approval_ref' => 'RAJUK/2024/123',
            'specifications' => [
                ['label' => 'Unit size', 'value' => '1,450 – 2,100 sq ft'],
                ['label' => 'Road size', 'value' => '40 ft wide'],
            ],
        ]);

        $this->get('/projects/glance-tower')
            ->assertOk()
            ->assertSee('At A Glance')
            ->assertSee('Ongoing')
            ->assertSee('42')
            ->assertSee('G+12')
            // The katha conversion is not duplicated on the page: Land
            // Size in At A Glance is the same land area, so "Land Area
            // in Katha" never appears in Specifications either.
            ->assertDontSee('Land Area in Katha')
            ->assertSee('1,450 – 2,100 sq ft')
            ->assertSee('40 ft wide')
            ->assertSee('RAJUK/2024/123')
            ->assertSee('pricing is confirmed by the sales team');
    }

    public function test_at_a_glance_is_its_own_sky_section_without_numbering(): void
    {
        Project::factory()->published()->create([
            'slug' => 'sky-glance-tower',
            'project_status' => ProjectStatus::Ongoing,
            'total_units' => 42,
        ]);

        $html = $this->get('/projects/sky-glance-tower')->assertOk()->getContent();

        $this->assertStringContainsString('id="at-a-glance"', $html);
        $this->assertStringContainsString('project-detail__ataglance', $html);
        $this->assertStringContainsString('project-ataglance-heading', $html);
        $this->assertStringContainsString('project-detail__ataglance-title', $html);
        // The facts still render, as hairline rows in the new band.
        $this->assertStringContainsString('project-detail__ataglance-fact', $html);
        $this->assertStringContainsString('Ongoing', $html);
        $this->assertStringContainsString('42', $html);
        // No numbering anywhere on the page: the badge is gone.
        $this->assertStringNotContainsString('project-detail__ataglance-badge', $html);
    }

    public function test_at_a_glance_shows_only_six_key_facts_and_moves_the_rest_to_specifications(): void
    {
        Project::factory()->published()->create([
            'slug' => 'six-facts-tower',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Commercial'])->getKey(),
            'code' => 'BM-01',
            'project_status' => ProjectStatus::Completed,
            'total_units' => 28,
            'floor_label' => 'B2+G+20',
            'basement_count' => 2,
            'building_count' => 1,
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
            'parking_spaces' => 80,
            'parking_info' => 'Two basement levels plus visitor bays',
            'construction_started_at' => '2018-11-01',
            'expected_completion_at' => '2020-11-01',
            'actual_completion_at' => '2021-11-01',
            'architect' => 'Test Architect',
            'rajuk_approval_ref' => 'RAJUK/2021/999',
            'specifications' => [],
        ]);

        $html = $this->get('/projects/six-facts-tower')->assertOk()->getContent();

        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');

        // Exactly six key facts, in order.
        $this->assertSame(6, substr_count($glance, 'project-detail__ataglance-fact">'));
        $positions = array_map(
            fn (string $label) => strpos($glance, $label),
            ['Type', 'Present Status', 'Total units', 'Floors', 'Land Size', 'Parking spaces'],
        );
        $this->assertSame($positions, collect($positions)->sort()->values()->all());
        $this->assertStringContainsString('Commercial', $glance);
        $this->assertStringContainsString('Completed', $glance);
        $this->assertStringContainsString('28', $glance);
        $this->assertStringContainsString('B2+G+20', $glance);
        $this->assertStringContainsString('10 Katha', $glance);
        $this->assertStringContainsString('80', $glance);
        // No numbering, no deduped rows, no moved rows in the band.
        $this->assertStringNotContainsString('project-detail__ataglance-badge', $glance);
        $this->assertStringNotContainsString('Basement', $glance);
        $this->assertStringNotContainsString('Project code', $glance);
        $this->assertStringNotContainsString('Buildings', $glance);
        $this->assertStringNotContainsString('Construction started', $glance);
        $this->assertStringNotContainsString('visitor bays', $glance);

        // The moved facts still render on the page, in Specifications.
        $specs = Str::betweenFirst($html, '<section id="specifications"', '</section>');
        $this->assertStringContainsString('Project facts', $specs);
        $this->assertStringContainsString('Project code', $specs);
        $this->assertStringContainsString('BM-01', $specs);
        $this->assertStringContainsString('Buildings', $specs);
        $this->assertStringContainsString('>1<', $specs);
        $this->assertStringContainsString('Construction started', $specs);
        $this->assertStringContainsString('Nov 2018', $specs);
        $this->assertStringContainsString('Expected completion', $specs);
        $this->assertStringContainsString('Nov 2020', $specs);
        $this->assertStringContainsString('Actual completion', $specs);
        $this->assertStringContainsString('Nov 2021', $specs);
        $this->assertStringContainsString('Architect', $specs);
        $this->assertStringContainsString('Test Architect', $specs);
        $this->assertStringContainsString('RAJUK Approval', $specs);
        $this->assertStringContainsString('RAJUK/2021/999', $specs);
    }

    public function test_at_a_glance_omits_fields_with_no_stored_value(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'sparse-tower',
            'total_units' => null,
            'rajuk_approval_ref' => null,
            'specifications' => [],
        ]);

        $this->get('/projects/sparse-tower')
            ->assertOk()
            ->assertSee('At A Glance')
            ->assertDontSee('Total Units')
            ->assertDontSee('RAJUK Approval');
    }

    public function test_construction_progress_summary_renders_on_the_detail_page(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'progress-tower',
            'project_status' => ProjectStatus::Ongoing,
            'manual_progress_percentage' => 45,
        ]);

        ProjectWorkItem::factory()->create([
            'project_id' => $project->getKey(),
            'name' => 'Foundation',
            'progress_percentage' => 100,
            'display_order' => 1,
        ]);
        ProjectWorkItem::factory()->create([
            'project_id' => $project->getKey(),
            'name' => 'Superstructure',
            'progress_percentage' => 45,
            'display_order' => 2,
        ]);

        // The detail page carries the summary, the top work items
        // inline, and the link; the full breakdown lives on the
        // dedicated progress page (see ConstructionProgressManagementTest
        // for the same contract).
        $this->get('/projects/progress-tower')
            ->assertOk()
            ->assertSee('Construction progress')
            ->assertSee('45%')
            ->assertSee('Latest work')
            ->assertSee('Foundation')
            ->assertSee('Superstructure')
            ->assertSee('View construction progress');

        $this->get('/projects/progress-tower/construction-progress')
            ->assertOk()
            ->assertSee('Foundation')
            ->assertSee('Superstructure');
    }

    public function test_completed_project_shows_completion_date_instead_of_a_progress_bar(): void
    {
        Project::factory()->published()->create([
            'slug' => 'completed-tower',
            'project_status' => ProjectStatus::Completed,
            'manual_progress_percentage' => 100,
            'actual_completion_at' => '2021-11-01',
        ]);

        $html = $this->get('/projects/completed-tower')->assertOk()->getContent();

        $progress = Str::betweenFirst($html, '<section id="progress"', '</section>');

        $this->assertStringContainsString('Completed November 2021', $progress);
        $this->assertStringNotContainsString('project-detail__progress-bar', $progress);
    }

    public function test_brochure_download_link_is_shown_when_a_brochure_exists(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'brochure-tower']);
        $brochure = Media::factory()->public()->document()->create(['title' => 'E-Brochure']);

        $this->attachMedia($project, $brochure, 'brochures');

        $this->get('/projects/brochure-tower')
            ->assertOk()
            ->assertSee('Download Brochure')
            ->assertSee(app(MediaUrlResolver::class)->url($brochure), false)
            ->assertDontSee('E-Brochure');
    }

    public function test_map_embed_renders_only_when_coordinates_exist(): void
    {
        $withCoordinates = Project::factory()->published()->create([
            'slug' => 'mapped-tower',
            'latitude' => 23.8103,
            'longitude' => 90.4125,
        ]);
        $withoutCoordinates = Project::factory()->published()->create([
            'slug' => 'unmapped-tower',
            'latitude' => null,
            'longitude' => null,
        ]);

        $this->get('/projects/mapped-tower')
            ->assertOk()
            ->assertSee('www.google.com/maps?q=23.8103,90.4125', false)
            ->assertSee('Open in Google Maps');

        // Without coordinates there is no embed, but the address
        // fallback still offers Google Maps for the stored address.
        $this->get('/projects/unmapped-tower')
            ->assertOk()
            ->assertDontSee('output=embed', false)
            ->assertSee('Open in Google Maps')
            ->assertSee('No coordinates are saved');
    }

    public function test_enquiry_form_is_shown_on_the_project_detail_page(): void
    {
        Project::factory()->published()->create(['slug' => 'enquiry-tower']);

        $this->get('/projects/enquiry-tower')
            ->assertOk()
            ->assertSee('Send an enquiry')
            ->assertSee('Book a site visit')
            ->assertSee('name="phone"', false);
    }

    public function test_stored_unit_size_renders_as_space_size_and_wins_over_legacy_spec_labels(): void
    {
        Project::factory()->published()->create([
            'slug' => 'dedicated-sizes-tower',
            'unit_size_value' => 1450,
            'unit_size_unit' => 'sqft',
            'road_size_value' => 40,
            'road_size_unit' => 'ft',
            'specifications' => [
                ['group' => 'General', 'items' => [
                    ['label' => 'Unit size', 'value' => '9,999 sq ft'],
                    ['label' => 'Road size', 'value' => '99 ft wide'],
                ]],
            ],
        ]);

        // Unit size and Space Size are one fact now: the stored Unit
        // size renders as the Space Size row (formatted the same way
        // as a range), there is no "Unit Size" row anywhere, and the
        // legacy magic-labelled items are only a fallback and must
        // not render twice.
        $html = $this->get('/projects/dedicated-sizes-tower')->assertOk()->getContent();

        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');
        $this->assertStringContainsString('Space Size', $glance);
        $this->assertStringContainsString('1,450 sq ft', $glance);
        $this->assertStringNotContainsString('Unit Size', $glance);

        $specs = Str::betweenFirst($html, '<section id="specifications"', '</section>');
        $this->assertStringContainsString('Space Size', $specs);
        $this->assertStringContainsString('1,450 sq ft', $specs);
        $this->assertStringNotContainsString('Unit Size', $specs);

        $this->assertStringContainsString('40 ft', $html);
        $this->assertStringNotContainsString('9,999 sq ft', $html);
        $this->assertStringNotContainsString('99 ft wide', $html);
    }

    public function test_size_values_render_without_trailing_zeros(): void
    {
        Project::factory()->published()->create([
            'slug' => 'fractional-sizes-tower',
            'unit_size_value' => 1450.5,
            'unit_size_unit' => 'sqft',
            'road_size_value' => 40.25,
            'road_size_unit' => 'ft',
            'land_area_value' => 5.5,
            'land_area_unit' => LandAreaUnit::Katha,
        ]);

        // Space Size already formats this way ("3,000 – 3,500 sq ft");
        // Unit, Road and Land sizes must match it, never the raw
        // decimal-cast "1450.50" / "40.25" / "5.50".
        $this->get('/projects/fractional-sizes-tower')
            ->assertOk()
            ->assertSee('1,450.5 sq ft')
            ->assertSee('40.25 ft')
            ->assertSee('5.5 Katha')
            ->assertDontSee('1450.50 sq ft')
            ->assertDontSee('5.50 Katha');
    }

    public function test_space_size_range_wins_over_a_stored_unit_size(): void
    {
        Project::factory()->published()->create([
            'slug' => 'range-beats-unit-tower',
            'unit_size_value' => 1450,
            'unit_size_unit' => 'sqft',
            'space_size_min_value' => 3000,
            'space_size_max_value' => 3500,
            'space_size_unit' => 'sqft',
            'specifications' => [],
        ]);

        // The dedicated range wins; the stored Unit size must not
        // render a second size anywhere on the page.
        $this->get('/projects/range-beats-unit-tower')
            ->assertOk()
            ->assertSee('3,000 – 3,500 sq ft')
            ->assertDontSee('1,450 sq ft')
            ->assertDontSee('1450');
    }

    public function test_space_size_min_only_renders_as_a_single_value(): void
    {
        Project::factory()->published()->create([
            'slug' => 'min-only-tower',
            'space_size_min_value' => 3000,
            'space_size_max_value' => null,
            'space_size_unit' => 'sqft',
            'specifications' => [],
        ]);

        $html = $this->get('/projects/min-only-tower')->assertOk()->getContent();

        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');
        $this->assertStringContainsString('Space Size', $glance);
        $this->assertStringContainsString('3,000 sq ft', $glance);
    }

    public function test_land_project_shows_its_land_details_in_project_facts(): void
    {
        Project::factory()->published()->land()->create([
            'slug' => 'land-facts-plot',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Land'])->getKey(),
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
            'plot_no' => 'PLOT-9',
            'land_type' => 'Residential',
            'facing' => 'East-facing',
            'price_per_katha' => 9200000,
            'deed_mutation_status' => 'Mutation in progress',
            'specifications' => [],
        ]);

        $html = $this->get('/projects/land-facts-plot')->assertOk()->getContent();

        // The five land details render in Specifications, under
        // Project facts — never in the At A Glance band.
        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');
        $this->assertStringNotContainsString('Plot no.', $glance);
        $this->assertStringNotContainsString('Land type', $glance);
        $this->assertStringNotContainsString('Price per katha', $glance);

        $specs = Str::betweenFirst($html, '<section id="specifications"', '</section>');
        $this->assertStringContainsString('Project facts', $specs);
        $this->assertStringContainsString('Plot no.', $specs);
        $this->assertStringContainsString('PLOT-9', $specs);
        $this->assertStringContainsString('Land type', $specs);
        $this->assertStringContainsString('Residential', $specs);
        $this->assertStringContainsString('Facing', $specs);
        $this->assertStringContainsString('East-facing', $specs);
        $this->assertStringContainsString('Price per katha', $specs);
        $this->assertStringContainsString('BDT 92,00,000 / katha', $specs);
        $this->assertStringContainsString('Deed / mutation status', $specs);
        $this->assertStringContainsString('Mutation in progress', $specs);
    }

    public function test_land_project_with_empty_land_details_shows_no_land_rows(): void
    {
        Project::factory()->published()->land()->create([
            'slug' => 'land-no-facts-plot',
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
            'plot_no' => null,
            'land_type' => null,
            'facing' => null,
            'price_per_katha' => null,
            'deed_mutation_status' => null,
            'specifications' => [],
        ]);

        // Empty values render nothing: no blank rows.
        $this->get('/projects/land-no-facts-plot')
            ->assertOk()
            ->assertDontSee('Plot no.')
            ->assertDontSee('Land type')
            ->assertDontSee('Facing')
            ->assertDontSee('Price per katha')
            ->assertDontSee('Deed / mutation status');
    }

    public function test_land_details_do_not_leak_onto_a_non_land_project(): void
    {
        Project::factory()->published()->create([
            'slug' => 'tower-with-land-values',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Apartment'])->getKey(),
            'plot_no' => 'PLOT-9',
            'land_type' => 'Residential',
            'facing' => 'East-facing',
            'price_per_katha' => 9200000,
            'deed_mutation_status' => 'Mutation in progress',
            'specifications' => [],
        ]);

        // Land-only fields stored on a non-Land project (for example
        // from before a type switch) must not appear on its page.
        $this->get('/projects/tower-with-land-values')
            ->assertOk()
            ->assertDontSee('Plot no.')
            ->assertDontSee('PLOT-9')
            ->assertDontSee('Land type')
            ->assertDontSee('East-facing')
            ->assertDontSee('BDT 92,00,000 / katha')
            ->assertDontSee('Mutation in progress');
    }

    public function test_space_size_range_renders_in_at_a_glance_as_a_seventh_fact_and_stays_in_specifications(): void
    {
        Project::factory()->published()->create([
            'slug' => 'space-size-tower',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Apartment'])->getKey(),
            'project_status' => ProjectStatus::Ongoing,
            'total_units' => 42,
            'floor_label' => 'G+12',
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
            'parking_spaces' => 80,
            'space_size_min_value' => 3000,
            'space_size_max_value' => 3500,
            'space_size_unit' => 'sqft',
            'specifications' => [],
        ]);

        $html = $this->get('/projects/space-size-tower')->assertOk()->getContent();

        // Seven key facts in the band, Space Size next to Land Size.
        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');
        $this->assertSame(7, substr_count($glance, 'project-detail__ataglance-fact">'));
        $positions = array_map(
            fn (string $label) => strpos($glance, $label),
            ['Type', 'Present Status', 'Total units', 'Floors', 'Land Size', 'Space Size', 'Parking spaces'],
        );
        $this->assertSame($positions, collect($positions)->sort()->values()->all());
        $this->assertStringContainsString('Apartment', $glance);
        $this->assertStringContainsString('3,000 – 3,500 sq ft', $glance);

        // The range also stays in Specifications, under Project facts.
        $specs = Str::betweenFirst($html, '<section id="specifications"', '</section>');
        $this->assertStringContainsString('Space Size', $specs);
        $this->assertStringContainsString('3,000 – 3,500 sq ft', $specs);

        // And on the project card in the list.
        $this->get('/projects')->assertOk()->assertSee('3,000 – 3,500 sq ft');
    }

    public function test_space_size_range_is_hidden_when_empty_and_for_land_projects(): void
    {
        Project::factory()->published()->create([
            'slug' => 'no-space-size-tower',
            'space_size_min_value' => null,
            'space_size_max_value' => null,
            'specifications' => [],
        ]);

        $this->get('/projects/no-space-size-tower')
            ->assertOk()
            ->assertDontSee('Space Size');

        // A range stored before a type switch to Land must not leak
        // onto the land page: land size is the Land area. The other
        // six facts are forced here only to prove the band count: a
        // real land project shows fewer, but Space Size must never
        // be among them.
        Project::factory()->published()->land()->create([
            'slug' => 'land-space-size-plot',
            'category_id' => ProjectCategory::factory()->create(['name' => 'Land'])->getKey(),
            'project_status' => ProjectStatus::Ongoing,
            'total_units' => 12,
            'floor_label' => 'G+5',
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
            'parking_spaces' => 20,
            'space_size_min_value' => 3000,
            'space_size_max_value' => 3500,
            'space_size_unit' => 'sqft',
            'specifications' => [],
        ]);

        $html = $this->get('/projects/land-space-size-plot')->assertOk()->getContent();

        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');
        $this->assertSame(6, substr_count($glance, 'project-detail__ataglance-fact">'));
        $positions = array_map(
            fn (string $label) => strpos($glance, $label),
            ['Type', 'Present Status', 'Total units', 'Floors', 'Land Size', 'Parking spaces'],
        );
        $this->assertSame($positions, collect($positions)->sort()->values()->all());
        $this->assertStringNotContainsString('Space Size', $glance);
        $this->assertStringNotContainsString('3,000 – 3,500 sq ft', $glance);
        $this->assertStringNotContainsString('3,000 – 3,500 sq ft', $html);
    }

    public function test_land_project_with_legacy_space_size_spec_item_keeps_it_out_of_at_a_glance(): void
    {
        Project::factory()->published()->land()->create([
            'slug' => 'land-legacy-space-size-plot',
            'land_area_value' => 10,
            'land_area_unit' => LandAreaUnit::Katha,
            'specifications' => [
                ['group' => 'General', 'items' => [
                    ['label' => 'Space size', 'value' => '2,800 – 3,200 sq ft'],
                ]],
            ],
        ]);

        $html = $this->get('/projects/land-legacy-space-size-plot')->assertOk()->getContent();

        // The legacy item stays in Specifications, where the admin
        // entered it, and must not leak into the band as a seventh
        // fact on a land page.
        $glance = Str::betweenFirst($html, '<section id="at-a-glance"', '</section>');
        $this->assertStringNotContainsString('Space Size', $glance);
        $this->assertStringNotContainsString('2,800 – 3,200 sq ft', $glance);
        $this->assertSame(1, substr_count($html, '2,800 – 3,200 sq ft'));
    }

    public function test_dedicated_space_size_wins_over_legacy_spec_label(): void
    {
        Project::factory()->published()->create([
            'slug' => 'dedicated-space-size-tower',
            'space_size_min_value' => 3000,
            'space_size_max_value' => 3500,
            'space_size_unit' => 'sqft',
            'specifications' => [
                ['group' => 'General', 'items' => [
                    ['label' => 'Space size', 'value' => '9,999 sq ft'],
                ]],
            ],
        ]);

        // The dedicated range wins; the legacy magic-labelled item is
        // only a fallback and must not render twice.
        $this->get('/projects/dedicated-space-size-tower')
            ->assertOk()
            ->assertSee('3,000 – 3,500 sq ft')
            ->assertDontSee('9,999 sq ft');
    }

    public function test_legacy_spec_label_still_feeds_space_size_when_no_dedicated_range_exists(): void
    {
        Project::factory()->published()->create([
            'slug' => 'legacy-space-size-tower',
            'specifications' => [
                ['group' => 'General', 'items' => [
                    ['label' => 'Space size', 'value' => '2,800 – 3,200 sq ft'],
                ]],
            ],
        ]);

        $this->get('/projects/legacy-space-size-tower')
            ->assertOk()
            ->assertSee('2,800 – 3,200 sq ft');
    }

    public function test_legacy_spec_labels_still_feed_at_a_glance_when_no_dedicated_sizes_exist(): void
    {
        Project::factory()->published()->create([
            'slug' => 'legacy-sizes-tower',
            'specifications' => [
                ['group' => 'General', 'items' => [
                    ['label' => 'Unit size', 'value' => '1,450 – 2,100 sq ft'],
                    ['label' => 'Road size', 'value' => '40 ft wide'],
                ]],
            ],
        ]);

        $this->get('/projects/legacy-sizes-tower')
            ->assertOk()
            ->assertSee('1,450 – 2,100 sq ft')
            ->assertSee('40 ft wide');
    }
}
