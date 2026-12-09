<?php

namespace Tests\Feature\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\Project;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectAvailabilityTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    public function test_breadcrumb_collapses_to_home_ellipsis_and_last_two_segments(): void
    {
        $html = Blade::render('<x-ui.breadcrumb :items="$items" />', [
            'items' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Projects', 'url' => '/projects'],
                ['label' => 'Residential', 'url' => '/projects?category=residential'],
                ['label' => 'Borak Park Valley'],
            ],
        ]);

        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('data-breadcrumb-more', $html);
        $this->assertStringContainsString('data-breadcrumb-hidden', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertMatchesRegularExpression('/<li class="breadcrumb__item"[^>]*hidden/', $html);

        $home = strpos($html, 'Home');
        $ellipsis = strpos($html, '…');
        $middle = strpos($html, 'Projects');
        $secondLast = strpos($html, 'Residential');
        $current = strpos($html, 'Borak Park Valley');

        $this->assertNotFalse($home);
        $this->assertNotFalse($ellipsis);
        $this->assertNotFalse($middle);
        $this->assertNotFalse($secondLast);
        $this->assertNotFalse($current);
        // Home, then the expand button, then the last two segments; the
        // hidden middle segment sits in the markup between Home and the
        // button, and the current page is never truncated.
        $this->assertLessThan($ellipsis, $home);
        $this->assertLessThan($ellipsis, $middle);
        $this->assertLessThan($secondLast, $ellipsis);
        $this->assertLessThan($current, $secondLast);
    }

    public function test_breadcrumb_with_three_items_does_not_collapse(): void
    {
        $html = Blade::render('<x-ui.breadcrumb :items="$items" />', [
            'items' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Projects', 'url' => '/projects'],
                ['label' => 'Borak Park Valley'],
            ],
        ]);

        $this->assertStringNotContainsString('data-breadcrumb-more', $html);
        $this->assertStringNotContainsString('aria-expanded', $html);
        $this->assertStringNotContainsString('data-breadcrumb-hidden', $html);
        $this->assertStringContainsString('Home', $html);
        $this->assertStringContainsString('Projects', $html);
        $this->assertStringContainsString('Borak Park Valley', $html);
    }

    public function test_availability_round_trips_as_json_with_all_six_keys(): void
    {
        $rows = [
            ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => 'BDT 2.5 crore'],
            ['floor' => 'Level 6', 'unit' => 'Unit 6B', 'type' => '2 Bedroom', 'area' => '1,100 sq ft', 'status' => 'Sold', 'price' => ''],
        ];

        $project = Project::factory()->create(['availability' => $rows]);

        $this->assertSame($rows, $project->fresh()->availability);
    }

    public function test_availability_is_null_when_nothing_is_listed(): void
    {
        $project = Project::factory()->create();

        $this->assertNull($project->fresh()->availability);
    }

    public function test_the_project_form_has_an_availability_repeater(): void
    {
        $this->seedAccessControl();
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateProject::class)
            ->assertFormFieldExists('availability')
            ->fillForm([
                'availability' => [
                    ['floor' => 'Level 5', 'unit' => 'Unit 5A', 'type' => '3 Bedroom', 'area' => '1,450 sq ft', 'status' => 'Available', 'price' => ''],
                ],
            ])
            ->assertOk();
    }
}
