<?php

namespace Tests\Feature\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\User;
use App\Support\Roles;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 3 (One editor) of the Pages create/edit rebuild (audit §4.1,
 * §4.9): the Filament form editor is the only editor. The React visual
 * editor is its Preview tab — a read-only render of the page as visitors
 * see it. Both losing routes redirect to the Edit page with the Preview
 * tab open, never deleted, so bookmarks survive. The duplicate-page
 * notification points at the single editor, never at a second editor.
 */
class Phase3OneEditorTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_builder_route_redirects_to_edit_page_with_preview_tab(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create();

        $this->actingAs($admin);

        $this->get(PageResource::getUrl('visual-editor', ['record' => $page]))
            ->assertRedirect(PageResource::getUrl('edit', ['record' => $page]).'?tab=preview');
    }

    public function test_builder_route_forbidden_without_update_permission(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = Page::factory()->create();

        $this->actingAs($viewer);

        $this->get(PageResource::getUrl('visual-editor', ['record' => $page]))
            ->assertForbidden();
    }

    public function test_standalone_visual_editor_route_redirects_to_edit_page_with_preview_tab(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = Page::factory()->create();

        $this->actingAs($admin);

        $this->get(route('admin.pages.visual-editor', $page))
            ->assertRedirect(route('filament.admin.resources.pages.edit', ['record' => $page, 'tab' => 'preview']));

        // A viewer may view the page, so the retired route redirects them
        // too — the Edit page itself is what refuses them, not this route.
        $this->actingAs($viewer);

        $this->get(route('admin.pages.visual-editor', $page))
            ->assertRedirect(route('filament.admin.resources.pages.edit', ['record' => $page, 'tab' => 'preview']));
    }

    public function test_edit_page_has_edit_and_preview_tabs_and_no_second_editor(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create(['content' => '<p>Hello</p>']);

        $html = html_entity_decode($this->editPageHtml($page, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Edit', $html);
        $this->assertStringContainsString('Preview', $html);
        $this->assertStringContainsString('Page preview', $html);
        $this->assertStringContainsString(route('admin.pages.preview', ['page' => $page]).'?embed=1', $html);
        $this->assertStringNotContainsString('Visual editor', $html);
        // The retired React editor must not be offered. The media picker
        // legitimately uses /api/visual-editor/* endpoints (Phase 5a), so
        // assert the retired editor ROUTES, not the bare substring.
        $this->assertStringNotContainsString(route('admin.pages.visual-editor', $page), $html);
        $this->assertStringNotContainsString('/builder', $html);
    }

    public function test_preview_tab_refresh_shows_unsaved_edits_without_saving(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $page = Page::factory()->create(['title' => 'Saved title', 'content' => '<p>Saved body</p>']);

        $this->actingAs($admin);

        $test = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->set('data.title', 'Unsaved title')
            ->call('refreshPagePreview');

        $nonce = $test->get('previewNonce');

        $this->assertIsString($nonce);
        $this->assertNotSame('', $nonce);

        $html = html_entity_decode($test->html(), ENT_QUOTES);

        $this->assertStringContainsString('state='.$nonce, $html);
        $this->assertStringContainsString('Showing your unsaved edits.', $html);

        // The refresh only previews — nothing was written to the page.
        $this->assertSame('Saved title', $page->fresh()->title);
    }

    public function test_duplicate_notification_points_at_the_single_editor(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'News', 'slug' => 'news-page']);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('duplicate', $page);

        // The title-only assertNotified() helper cannot see the body, so
        // pull the sent notification from the mailbox the same way
        // Notification::assertNotified() does and check the wording.
        // (The mailbox is consumed by a pull, so this is the one pull.)
        app(NotificationMailbox::class)->flush();

        $notificationsComponent = new Notifications;
        $notificationsComponent->mount();
        $notificationsComponent->pullNotifications();

        $notification = $notificationsComponent->notifications->first(
            fn (Notification $mounted): bool => $mounted->getTitle() === 'Page duplicated',
        );

        $this->assertNotNull($notification);
        $this->assertSame('The copy "News (Copy)" was created as a draft. Edit it, then submit it for review.', $notification->getBody());
        $this->assertStringNotContainsString('visual editor', $notification->getBody() ?? '');
    }

    public function test_create_page_has_no_preview_tab(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $html = html_entity_decode(Livewire::test(CreatePage::class)->html(), ENT_QUOTES);

        $this->assertStringNotContainsString('Page preview', $html);
        $this->assertStringNotContainsString('Preview my unsaved edits', $html);
    }

    private function editPageHtml(Page $page, User $actor): string
    {
        $this->actingAs($actor);

        return Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->html();
    }
}
