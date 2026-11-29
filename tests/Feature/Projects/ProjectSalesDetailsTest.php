<?php

namespace Tests\Feature\Projects;

use App\Models\Media;
use App\Models\Project;
use App\Support\Projects\ProjectPaymentPlan;
use App\Support\Projects\ProjectUnitTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProjectSalesDetailsTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('Nearby')
            ->assertSee('Hazrat Shahjalal Intl Airport')
            ->assertSee('25 min drive')
            ->assertSee('Watch the project film')
            ->assertSee('https://www.youtube.com/watch?v=example', false);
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
