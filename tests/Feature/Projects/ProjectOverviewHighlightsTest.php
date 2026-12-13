<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectOverviewHighlightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_highlights_render_in_split_overview_on_cream_section(): void
    {
        Project::factory()->published()->create([
            'slug' => 'highlight-tower',
            'short_description' => 'A calm tower above the lake.',
            'detailed_description' => '<p>Full description here.</p>',
            'highlights' => [
                ['text' => 'Rooftop garden with city views'],
                ['text' => '  '],
                ['text' => 'Double-height lobby'],
            ],
            'total_units' => 42,
        ]);

        $html = $this->get('/projects/highlight-tower')->assertOk()->getContent();

        $this->assertStringContainsString('project-detail__overview', $html);
        $this->assertStringContainsString('project-detail__overview-split', $html);
        $this->assertStringContainsString('project-detail__overview-lead', $html);
        $this->assertStringContainsString('A calm tower above the lake.', $html);
        $this->assertStringContainsString('Highlights', $html);
        $this->assertStringContainsString('project-detail__highlights-list', $html);
        $this->assertStringContainsString('Rooftop garden with city views', $html);
        $this->assertStringContainsString('Double-height lobby', $html);
        $this->assertSame(2, substr_count($html, 'project-detail__highlights-text'));
        $this->assertStringContainsString('Full description here.', $html);
        $this->assertStringNotContainsString('Project overview', $html);
        $this->assertStringContainsString('project-detail__ataglance', $html);
        $this->assertStringContainsString('project-detail__ataglance-fact', $html);
        $this->assertStringContainsString('At A Glance', $html);
        $this->assertStringNotContainsString('border-r border-b border-line bg-surface p-4', $html);
    }

    public function test_highlights_list_hides_when_empty(): void
    {
        Project::factory()->published()->create([
            'slug' => 'plain-tower',
            'short_description' => 'A calm tower above the lake.',
            'highlights' => [],
        ]);

        $this->get('/projects/plain-tower')
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('A calm tower above the lake.')
            ->assertDontSee('Highlights')
            ->assertDontSee('project-detail__highlights-list');
    }

    public function test_overview_renders_from_highlights_alone(): void
    {
        Project::factory()->published()->create([
            'slug' => 'highlights-only-tower',
            'short_description' => null,
            'detailed_description' => null,
            'highlights' => [
                ['text' => 'Rooftop garden with city views'],
            ],
        ]);

        $this->get('/projects/highlights-only-tower')
            ->assertOk()
            ->assertSee('Highlights')
            ->assertSee('Rooftop garden with city views');
    }

    public function test_highlights_are_cast_to_array(): void
    {
        $project = Project::factory()->published()->create([
            'slug' => 'cast-tower',
            'highlights' => [
                ['text' => 'Rooftop garden with city views'],
            ],
        ]);

        $this->assertSame(
            [['text' => 'Rooftop garden with city views']],
            $project->refresh()->highlights
        );
    }
}
