<?php

namespace Tests\Feature\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\Media;
use App\Models\Project;
use App\Support\Media\MediaUrlResolver;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectUnitTypes;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectSalesDetailsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    public function test_payment_plan_unit_types_landmarks_and_video_render_on_the_detail_page(): void
    {
        $planImage = Media::factory()->public()->create(['title' => 'Type A plan']);

        Project::factory()->published()->create([
            'slug' => 'sales-tower',
            'payment_plan' => [
                ['label' => 'On booking', 'percent' => 20, 'note' => 'Within 30 days'],
                ['label' => 'During construction', 'percent' => 60, 'note' => null],
                ['label' => 'On handover', 'percent' => 20, 'note' => null],
            ],
            'unit_types' => [
                ['name' => '3 Bedroom — Type A', 'bedrooms' => 3, 'bathrooms' => 2, 'size' => '1,450 – 1,620 sq ft', 'plan_media_id' => $planImage->getKey(), 'note' => 'Corner unit'],
            ],
            'landmarks' => [
                ['name' => 'Hazrat Shahjalal Intl Airport', 'distance' => '25 min drive'],
            ],
            'video_url' => 'https://www.youtube.com/watch?v=example',
            'address' => 'Road 1, Banani',
            'city' => 'Dhaka',
        ]);

        $this->get('/projects/sales-tower')
            ->assertOk()
            ->assertSee('Payment plan')
            ->assertSee('On booking')
            ->assertSee('20%')
            ->assertSee('Within 30 days')
            ->assertSee('Unit types')
            ->assertSee('3 Bedroom — Type A')
            ->assertSee('3 Bed')
            ->assertSee('1,450 – 1,620 sq ft')
            ->assertSee('Corner unit')
            // Unit-types fix: the plan sits in a capped, contained box on a
            // Borak tint band — never a cover-cropped, row-stretching image.
            ->assertSee('project-detail__unit-types-section', false)
            ->assertSee('lg:max-h-[560px]', false)
            ->assertSee('h-auto w-full object-contain', false)
            ->assertSee('Nearby')
            ->assertSee('Hazrat Shahjalal Intl Airport')
            ->assertSee('25 min drive')
            ->assertSee('Watch the project film')
            ->assertSee('https://www.youtube.com/watch?v=example', false);
    }

    public function test_a_floor_plan_pdf_opens_from_the_action_bar(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'plan-book-tower']);

        $planBook = Media::factory()->public()->document()->create(['title' => 'Floor Plan Book']);
        $project->mediaReferences()->create([
            'media_id' => $planBook->getKey(),
            'reference_field' => Project::MEDIA_FIELD_FLOOR_PLANS,
            'sort_order' => 0,
        ]);

        $this->get('/projects/plan-book-tower')
            ->assertOk()
            ->assertSee('Floor Plans')
            ->assertSee(app(MediaUrlResolver::class)->url($planBook), false)
            ->assertDontSee('Floor Plan Book');
    }

    public function test_multiple_downloads_are_listed_in_a_dropdown_menu(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'multi-file-tower']);

        $brochureA = Media::factory()->public()->document()->create(['title' => 'Main Brochure']);
        $brochureB = Media::factory()->public()->document()->create(['title' => 'Price Brochure']);
        $planA = Media::factory()->public()->document()->create(['title' => 'Plans North']);
        $planB = Media::factory()->public()->document()->create(['title' => 'Plans South']);

        foreach ([[$brochureA, Project::MEDIA_FIELD_BROCHURES, 0], [$brochureB, Project::MEDIA_FIELD_BROCHURES, 1], [$planA, Project::MEDIA_FIELD_FLOOR_PLANS, 0], [$planB, Project::MEDIA_FIELD_FLOOR_PLANS, 1]] as [$media, $field, $order]) {
            $project->mediaReferences()->create([
                'media_id' => $media->getKey(),
                'reference_field' => $field,
                'sort_order' => $order,
            ]);
        }

        $this->get('/projects/multi-file-tower')
            ->assertOk()
            ->assertSee('data-dropdown', false)
            ->assertSee('Main Brochure')
            ->assertSee('Price Brochure')
            ->assertSee('Plans North')
            ->assertSee('Plans South');
    }

    public function test_unit_types_render_as_tab_panels(): void
    {
        Project::factory()->published()->create([
            'slug' => 'tabbed-tower',
            'unit_types' => [
                ['name' => 'Type A', 'bedrooms' => 3, 'bathrooms' => 2, 'size' => '1,450 sq ft'],
                ['name' => 'Type B', 'bedrooms' => 4, 'bathrooms' => 3, 'size' => '1,900 sq ft'],
            ],
        ]);

        $this->get('/projects/tabbed-tower')
            ->assertOk()
            ->assertSee('data-unit-tab="0"', false)
            ->assertSee('data-unit-tab="1"', false)
            ->assertSee('data-unit-panel="0"', false)
            ->assertSee('data-unit-panel="1"', false)
            // Plan-less panels get the same capped box and tint band.
            ->assertSee('project-detail__unit-types-section', false)
            ->assertSee('lg:max-h-[560px]', false)
            ->assertSee('Type A')
            ->assertSee('Type B');
    }

    public function test_sections_stay_hidden_when_the_sales_details_are_empty(): void
    {
        Project::factory()->published()->create(['slug' => 'plain-tower']);

        $this->get('/projects/plain-tower')
            ->assertOk()
            ->assertDontSee('Payment plan')
            ->assertDontSee('Unit types')
            ->assertDontSee('Watch the project film');
    }

    public function test_a_private_plan_image_is_never_shown_for_a_unit_type(): void
    {
        $privateImage = Media::factory()->create(['title' => 'Secret Plan']);

        Project::factory()->published()->create([
            'slug' => 'guarded-tower',
            'unit_types' => [
                ['name' => 'Type B', 'bedrooms' => 2, 'bathrooms' => 1, 'size' => null, 'plan_media_id' => $privateImage->getKey(), 'note' => null],
            ],
        ]);

        $this->get('/projects/guarded-tower')
            ->assertOk()
            ->assertSee('Type B')
            ->assertDontSee('Secret Plan')
            ->assertDontSee('/media/'.$privateImage->getKey().'/file', false);
    }

    public function test_the_project_form_opens_when_a_media_title_is_missing(): void
    {
        $this->seedAccessControl();
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $untitled = Media::factory()->public()->create(['title' => null]);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'unit_types' => [
                    ['name' => 'Type A', 'plan_media_id' => $untitled->getKey()],
                ],
            ])
            ->assertOk();
    }

    public function test_payment_plan_normalize_rejects_an_out_of_range_percent(): void
    {
        $this->expectException(ValidationException::class);

        ProjectPaymentPlan::normalize([
            ['label' => 'On booking', 'percent' => 140, 'note' => null],
        ]);
    }

    public function test_unit_type_normalize_drops_completely_empty_rows(): void
    {
        $this->assertNull(ProjectUnitTypes::normalize([
            ['name' => '', 'bedrooms' => null, 'bathrooms' => null, 'size' => '', 'plan_media_id' => null, 'note' => ''],
        ]));
    }
}
