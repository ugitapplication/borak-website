<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Models\PageBlock;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 6 (View isolation): the View ("Page details") Content section
 * must never inject rendered page HTML raw into the admin document.
 * The Landmarks progress fill is absolutely positioned against a
 * Tailwind `relative` track that has no `relative` utility in the admin
 * document, so it fell back to the viewport and painted a solid
 * brand-blue block over the sidebar and left column. Content is now
 * shown isolated in an iframe pointed at the same draft-aware embed
 * route the Preview tab uses.
 */
class Phase6ViewIsolationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_view_page_does_not_inject_raw_html_content(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create([
            'content' => '<p>Isolated marker words here.</p>',
        ]);

        $this->actingAs($admin);

        $this->get(PageResource::getUrl('view', ['record' => $page]))
            ->assertOk()
            ->assertSee('Page details')
            ->assertDontSee('Isolated marker words here')
            ->assertSee('Page content preview')
            ->assertSee(route('admin.pages.preview', ['page' => $page, 'embed' => 1]));
    }

    public function test_view_page_with_landmarks_block_does_not_leak_progress_fill(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create([
            'content' => null,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        PageBlock::create([
            'page_id' => $page->getKey(),
            'block_type' => 'landmarks',
            'sort_order' => 0,
            'config' => ['landmarks' => [
                ['name' => 'First Landmark Name', 'category' => 'Hotel', 'description' => 'First landmark description.'],
                ['name' => 'Second Landmark Name', 'category' => 'Commercial', 'description' => 'Second landmark description.'],
            ]],
            'label' => 'Landmarks',
        ]);

        $this->actingAs($admin);

        $this->get(PageResource::getUrl('view', ['record' => $page]))
            ->assertOk()
            ->assertDontSee('landmarks-era__progress-fill')
            ->assertDontSee('First Landmark Name')
            ->assertSee('Page content preview')
            ->assertSee(route('admin.pages.preview', ['page' => $page, 'embed' => 1]));
    }

    public function test_view_iframe_target_renders_the_page_as_visitors_see_it(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create([
            'content' => '<p>Isolated marker words here.</p>',
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.pages.preview', ['page' => $page, 'embed' => 1]))
            ->assertOk()
            ->assertSee('Isolated marker words here');
    }
}
