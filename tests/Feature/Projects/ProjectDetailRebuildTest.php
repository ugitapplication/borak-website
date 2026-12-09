<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectDetailRebuildTest extends TestCase
{
    use RefreshDatabase;

    public function test_availability_section_renders_rows_with_status_pills_and_price_on_request(): void
    {
        Project::factory()->published()->create([
            'slug' => 'available-tower',
            'availability' => [
                ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
                ['floor' => 'Level 6', 'unit' => 'Unit 6B', 'type' => '2 Bedroom', 'area' => '1,100 sq ft', 'status' => 'Sold', 'price' => 'BDT 1.8 crore'],
                ['floor' => 'Level 7', 'unit' => 'Unit 7A', 'type' => '3 Bedroom', 'area' => '1,500 sq ft', 'status' => 'Rented', 'price' => ''],
            ],
        ]);

        $response = $this->get('/projects/available-tower')->assertOk();

        $response
            ->assertSee('What is available now')
            ->assertSee('Level 5')
            ->assertSee('Unit 5A')
            ->assertSee('3 Bedroom')
            ->assertSee('1,450 sq ft')
            ->assertSee('Available')
            ->assertSee('Sold')
            ->assertSee('Rented')
            ->assertSee('BDT 1.8 crore')
            // Blank price is never invented: it reads as on request.
            ->assertSee('Price on request')
            ->assertSee('Enquire about availability');
    }

    public function test_availability_section_hides_entirely_when_no_rows_exist(): void
    {
        Project::factory()->published()->create(['slug' => 'no-availability-tower']);

        $this->get('/projects/no-availability-tower')
            ->assertOk()
            ->assertDontSee('What is available now')
            ->assertDontSee('Enquire about availability')
            ->assertDontSee('Price on request');
    }

    public function test_prev_next_pager_follows_list_order(): void
    {
        $first = Project::factory()->published()->create([
            'name' => 'First Tower', 'slug' => 'first-tower', 'display_order' => 1,
        ]);
        Project::factory()->published()->create([
            'name' => 'Middle Tower', 'slug' => 'middle-tower', 'display_order' => 2,
        ]);
        $last = Project::factory()->published()->create([
            'name' => 'Last Tower', 'slug' => 'last-tower', 'display_order' => 3,
        ]);

        $html = $this->get('/projects/middle-tower')->assertOk()->getContent();

        $this->assertStringContainsString('Previous project', $html);
        $this->assertStringContainsString('Next project', $html);
        $this->assertStringContainsString($first->publicUrl(), $html);
        $this->assertStringContainsString($last->publicUrl(), $html);
        $this->assertStringContainsString('First Tower', $html);
        $this->assertStringContainsString('Last Tower', $html);
    }

    public function test_pager_hides_when_the_project_has_no_neighbours(): void
    {
        Project::factory()->published()->create(['slug' => 'only-tower']);

        $this->get('/projects/only-tower')
            ->assertOk()
            ->assertDontSee('Previous project')
            ->assertDontSee('Next project');
    }

    public function test_facts_are_merged_into_one_band_and_the_reply_promise_is_gone(): void
    {
        Project::factory()->published()->create([
            'slug' => 'merged-facts-tower',
            'total_units' => 42,
            'floor_count' => 12,
        ]);

        $html = $this->get('/projects/merged-facts-tower')->assertOk()->getContent();

        $this->assertStringContainsString('At A Glance', $html);
        $this->assertStringNotContainsString('More details', $html);
        // The unconfirmed reply-time promise is printed nowhere.
        $this->assertStringNotContainsString('We reply within one working day', $html);
        // The price sentence lives exactly once, in the enquiry band.
        $this->assertSame(1, substr_count($html, 'pricing is confirmed by the sales team'));
    }
}
