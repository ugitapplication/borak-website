<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Pages\PageHistory;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\User;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 4 (History + View + list) of the Pages create/edit rebuild
 * (audit §4.5, §4.9): History is a plain-language log, Compare shows
 * words not tags, Restore names its cost, View is "Page details" with
 * the right-rail facts and real content, the list gains a Last-edited
 * column, and the sidebar badge links to the filtered list.
 */
class Phase4HistoryViewListTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function pageWithTwoRevisions(User $admin): Page
    {
        $page = Page::factory()->create([
            'content' => '<p>First sentence. Second sentence.</p>',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $recorder->record($page, $admin, 'v1', ContentRevision::ORIGIN_CREATE);

        $page->update(['content' => '<p>First sentence. Changed sentence.</p>']);
        $recorder->record($page, $admin, null, ContentRevision::ORIGIN_SAVE);

        return $page->fresh();
    }

    public function test_history_log_uses_plain_language_not_origin_and_summary(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = $this->pageWithTwoRevisions($admin);

        $this->actingAs($admin);

        Livewire::test(PageHistory::class, ['record' => $page->getKey()])
            ->assertSee('Created')
            ->assertSee('Saved edits')
            ->assertSee('Content changed')
            ->assertSee('You')
            ->assertDontSee('Origin')
            ->assertDontSee('v1');
    }

    public function test_history_log_names_restore_source_date(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = $this->pageWithTwoRevisions($admin);

        app(ContentRevisionRecorder::class)->record(
            $page,
            $admin,
            'Restored from revision #1.',
            ContentRevision::ORIGIN_RESTORE,
        );

        $this->actingAs($admin);

        Livewire::test(PageHistory::class, ['record' => $page->getKey()])
            ->assertSee('Restored from');
    }

    public function test_compare_shows_words_not_tags_and_nothing_else_changed(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = $this->pageWithTwoRevisions($admin);

        $this->actingAs($admin);

        Livewire::test(PageHistory::class, ['record' => $page->getKey()])
            ->assertSee('First sentence.')
            ->assertSee('Changed sentence.')
            ->assertSee('Nothing else changed')
            ->assertDontSee('&lt;p&gt;')
            ->assertDontSee('field(s) unchanged');
    }

    public function test_restore_button_names_the_cost_and_is_not_a_red_link(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = $this->pageWithTwoRevisions($admin);

        $this->actingAs($admin);

        Livewire::test(PageHistory::class, ['record' => $page->getKey()])
            ->assertSee('This replaces the current content with the version from')
            ->assertSee('nothing is lost')
            ->assertDontSee('text-danger-600');
    }

    public function test_view_page_is_page_details_and_renders_draft_content(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create([
            'content' => '<p>Draft body words here.</p>',
            'requires_review' => true,
        ]);

        $this->actingAs($admin);

        $this->get(PageResource::getUrl('view', ['record' => $page]))
            ->assertOk()
            ->assertSee('Page details')
            // Content is isolated in a preview iframe (Phase 6), never
            // injected raw into the admin document.
            ->assertDontSee('Draft body words here')
            ->assertSee('Page content preview')
            ->assertSee(route('admin.pages.preview', ['page' => $page, 'embed' => 1]))
            ->assertSee('Requires review')
            ->assertSee('Yes');
    }

    public function test_view_page_renders_draft_blocks_page_content(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create([
            'content' => null,
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        PageBlock::create([
            'page_id' => $page->getKey(),
            'block_type' => 'rich_text',
            'sort_order' => 0,
            'config' => ['content' => '<p>Blocks body words here.</p>'],
            'label' => 'Intro copy',
        ]);

        $this->actingAs($admin);

        // Block pages store NULL in `content`, so the old entry showed
        // its "No content yet" placeholder for every block page. Content
        // is now isolated in a preview iframe (Phase 6), never injected
        // raw into the admin document.
        $this->get(PageResource::getUrl('view', ['record' => $page]))
            ->assertOk()
            ->assertDontSee('Blocks body words here')
            ->assertDontSee('No content yet')
            ->assertSee('Page content preview')
            ->assertSee(route('admin.pages.preview', ['page' => $page, 'embed' => 1]));
    }

    public function test_edit_header_has_no_view_action(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        $page = Page::factory()->create();

        $this->actingAs($admin);

        Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->assertDontSee('Page details');
    }

    public function test_list_shows_last_edited_column(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        Page::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ListPages::class)
            ->assertSee('Last edited')
            ->assertSee('System');
    }

    public function test_sidebar_badge_links_to_filtered_list(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $waiting = Page::factory()->create(['title' => 'Waiting Page Title']);
        app(ReviewService::class)->submit($waiting, $admin);
        Page::factory()->create(['title' => 'Other Page Title']);

        $this->actingAs($admin);

        $this->assertSame('1 page waiting for approval', (string) PageResource::getNavigationBadgeTooltip());

        $url = PageResource::getNavigationItems()[0]->getUrl();

        $this->assertStringContainsString('filters', $url);
        $this->assertStringContainsString('awaiting_review', $url);

        $this->get($url)
            ->assertOk()
            ->assertSee('Waiting Page Title')
            ->assertDontSee('Other Page Title');
    }

    public function test_awaiting_review_filter_hides_when_nothing_waits(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);
        Page::factory()->create(['title' => 'Ordinary Page Title']);

        $this->actingAs($admin);

        $this->assertNull(PageResource::getNavigationBadge());
        $this->assertSame(PageResource::getUrl(), PageResource::getNavigationItems()[0]->getUrl());
    }
}
