<?php

namespace Tests\Feature\PopupNotices;

use App\Enums\PageStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\PopupNotices\Pages\CreatePopupNotice;
use App\Filament\Resources\PopupNotices\Pages\EditPopupNotice;
use App\Filament\Resources\PopupNotices\Pages\ListPopupNotices;
use App\Filament\Resources\PopupNotices\Pages\ViewPopupNotice;
use App\Filament\Resources\PopupNotices\PopupNoticeResource;
use App\Models\Media;
use App\Models\Page;
use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Media\MediaUrlResolver;
use App\Support\Publishing\PublicationService;
use App\Support\Publishing\ScheduledPublisher;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * A popup notice overlays the public site once, in a native <dialog>,
 * when it is live for the page: published, active, inside its display
 * window. Anything else — a draft, an inactive notice, an expired or
 * future one, or a homepage-only notice on another page — renders
 * nothing. The PDF routes follow the investor-document pattern:
 * public routes 404 drafts, admin routes serve them to an authorised
 * editor.
 */
class PopupNoticeTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->seedAccessControl();
    }

    private function homepage(): Page
    {
        return Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'template' => 'home',
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    private function publicPdf(): Media
    {
        $media = Media::factory()->document()->public()->create();

        Storage::disk($media->disk)->put($media->path, 'fake pdf content');

        return $media;
    }

    private function publicImage(): Media
    {
        $media = Media::factory()->public()->create();

        Storage::disk($media->disk)->put($media->path, 'fake image content');

        return $media;
    }

    public function test_homepage_renders_nothing_when_no_notice_is_live(): void
    {
        $this->homepage();

        $this->get('/')->assertOk()->assertDontSee('data-popup-notice', false);
    }

    public function test_homepage_renders_the_live_text_notice_dialog(): void
    {
        $this->homepage();

        $notice = PopupNotice::factory()->published()->create([
            'title' => 'Annual General Meeting',
            'body' => '<p>The meeting will be held soon.</p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-popup-notice', false)
            ->assertSee('data-popup-notice-id="'.$notice->getKey().'"', false)
            ->assertSee('Annual General Meeting')
            ->assertSee('The meeting will be held soon.', false);
    }

    public function test_homepage_hides_draft_inactive_expired_and_future_notices(): void
    {
        $this->homepage();

        PopupNotice::factory()->create(['title' => 'Draft notice']);
        PopupNotice::factory()->published()->inactive()->create(['title' => 'Inactive notice']);
        PopupNotice::factory()->published()->create([
            'title' => 'Expired notice',
            'ends_at' => now()->subDay()->toDateString(),
        ]);
        PopupNotice::factory()->published()->create([
            'title' => 'Future notice',
            'starts_at' => now()->addDay()->toDateString(),
        ]);

        $this->get('/')->assertOk()->assertDontSee('data-popup-notice', false);
    }

    public function test_homepage_only_notice_does_not_render_on_another_page(): void
    {
        $this->homepage();

        $page = Page::factory()->published()->create([
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        PopupNotice::factory()->published()->create(['title' => 'Homepage only notice']);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertDontSee('data-popup-notice', false);

        PopupNotice::factory()->published()->allPages()->create(['title' => 'Everywhere notice']);

        $this->get(route('pages.show', $page->slug))
            ->assertOk()
            ->assertSee('Everywhere notice');
    }

    public function test_image_notice_renders_the_image(): void
    {
        $this->homepage();

        $image = $this->publicImage();

        PopupNotice::factory()->published()->image()->create([
            'title' => 'Image notice',
            'image_media_id' => $image->getKey(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee(app(MediaUrlResolver::class)->absoluteUrl($image), false);
    }

    public function test_image_notice_without_a_title_renders_clean_without_a_heading(): void
    {
        $this->homepage();

        $image = $this->publicImage();

        PopupNotice::factory()->published()->image()->create([
            'title' => null,
            'label' => null,
            'image_media_id' => $image->getKey(),
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('popup-notice--wide', false);
        $response->assertSee('popup-notice--clean', false);
        $response->assertSee('aria-label="Popup notice"', false);
        $response->assertSee(app(MediaUrlResolver::class)->absoluteUrl($image), false);

        // The dialog itself takes the initial focus (tabindex + the
        // focus call in app.js), so the close button never shows its
        // ring on open — the ring only appears when a keyboard user
        // tabs to it.
        preg_match('/<dialog[^>]*>/', $response->getContent(), $tag);

        $this->assertStringContainsString('tabindex="-1"', $tag[0] ?? '');

        $dialog = $this->popupDialogHtml($response->getContent());

        $this->assertNotSame('', $dialog);
        $this->assertStringNotContainsString('<h2', $dialog);
        $this->assertStringNotContainsString('u-eyebrow', $dialog);
        $this->assertStringNotContainsString('popup-notice-title', $dialog);
    }

    public function test_label_renders_as_the_eyebrow_when_set(): void
    {
        $this->homepage();

        PopupNotice::factory()->published()->create([
            'title' => 'Annual General Meeting',
            'label' => 'Offer',
            'body' => '<p>The meeting will be held soon.</p>',
        ]);

        $response = $this->get('/')->assertOk();

        $dialog = $this->popupDialogHtml($response->getContent());

        $this->assertNotSame('', $dialog);
        $this->assertStringContainsString('<p class="u-eyebrow">Offer</p>', $dialog);
        $this->assertStringContainsString('Annual General Meeting', $dialog);
        $this->assertStringNotContainsString('<p class="u-eyebrow">Notice</p>', $dialog);
    }

    /**
     * The dialog markup only: the homepage itself renders eyebrows and
     * headings elsewhere, so negative assertions must stay inside it.
     */
    private function popupDialogHtml(string $html): string
    {
        preg_match('/<dialog[^>]*data-popup-notice[^>]*>(.*?)<\/dialog>/s', $html, $matches);

        return $matches[1] ?? '';
    }

    public function test_pdf_notice_renders_the_preview_frame_and_download_link(): void
    {
        $this->homepage();

        $pdf = $this->publicPdf();

        $notice = PopupNotice::factory()->published()->pdf()->create([
            'title' => 'PDF notice',
            'pdf_media_id' => $pdf->getKey(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee($notice->previewUrl(), false)
            ->assertSee($notice->downloadUrl(), false);
    }

    public function test_public_pdf_preview_is_inline_for_a_live_notice_and_404_for_a_draft(): void
    {
        $pdf = $this->publicPdf();

        $live = PopupNotice::factory()->published()->pdf()->create([
            'pdf_media_id' => $pdf->getKey(),
        ]);
        $draft = PopupNotice::factory()->pdf()->create([
            'pdf_media_id' => $pdf->getKey(),
        ]);

        $response = $this->get($live->previewUrl())->assertOk();

        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));

        $this->get($draft->previewUrl())->assertNotFound();
        $this->get($draft->downloadUrl())->assertNotFound();
    }

    public function test_editor_with_view_permission_can_preview_a_draft_pdf(): void
    {
        $pdf = $this->publicPdf();

        $draft = PopupNotice::factory()->pdf()->create([
            'pdf_media_id' => $pdf->getKey(),
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get($draft->adminPreviewUrl())->assertOk();
        $this->get($draft->adminDownloadUrl())->assertOk();
    }

    public function test_guest_is_redirected_to_the_admin_login_on_admin_routes(): void
    {
        $pdf = $this->publicPdf();

        $draft = PopupNotice::factory()->pdf()->create([
            'pdf_media_id' => $pdf->getKey(),
        ]);

        $this->get($draft->adminDownloadUrl())
            ->assertRedirect(route('filament.admin.auth.login'));

        $this->get($draft->adminPreviewUrl())
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_user_without_view_permission_is_forbidden_on_admin_routes(): void
    {
        $pdf = $this->publicPdf();

        $draft = PopupNotice::factory()->pdf()->create([
            'pdf_media_id' => $pdf->getKey(),
        ]);

        $this->actingAs(User::factory()->create());

        $this->get($draft->adminDownloadUrl())->assertForbidden();
        $this->get($draft->adminPreviewUrl())->assertForbidden();
    }

    public function test_popup_notice_form_saves_a_text_notice_as_draft(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreatePopupNotice::class)
            ->fillForm([
                'title' => 'Annual General Meeting',
                'content_type' => 'text',
                'body' => '<p>The meeting will be held soon.</p>',
                'show_on' => 'homepage',
                'is_active' => true,
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $notice = PopupNotice::query()->sole();

        $this->assertSame('Annual General Meeting', $notice->title);
        $this->assertStringContainsString('The meeting will be held soon.', $notice->body);
        $this->assertTrue($notice->isDraft());
    }

    public function test_popup_notice_form_saves_a_text_notice_without_a_title(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreatePopupNotice::class)
            ->fillForm([
                'title' => '',
                'label' => 'Offer',
                'content_type' => 'text',
                'body' => '<p>The meeting will be held soon.</p>',
                'show_on' => 'homepage',
                'is_active' => true,
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $notice = PopupNotice::query()->sole();

        $this->assertNull($notice->title);
        $this->assertSame('Offer', $notice->label);
        $this->assertStringContainsString('The meeting will be held soon.', $notice->body);
        $this->assertTrue($notice->isDraft());
    }

    public function test_popup_notice_form_refuses_a_notice_with_no_content_at_all(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        Livewire::test(CreatePopupNotice::class)
            ->fillForm([
                'title' => '',
                'content_type' => 'text',
                'body' => '',
                'show_on' => 'homepage',
                'is_active' => true,
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['title']);

        $this->assertSame(0, PopupNotice::query()->count());
    }

    public function test_editing_a_published_notice_saves_as_pending_changes(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $notice = PopupNotice::factory()->published()->create([
            'title' => 'Old title',
            'body' => '<p>Old text.</p>',
        ]);

        $this->assertTrue($notice->isApproved());

        Livewire::test(EditPopupNotice::class, ['record' => $notice->getKey()])
            ->fillForm([
                'title' => 'New title',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $notice->refresh();

        $this->assertSame(PublicationStatus::Changed, $notice->publication_status);
        $this->assertSame('Old title', $notice->title);
        $this->assertTrue(PendingChanges::hasPendingChanges($notice));
        $this->assertSame(
            'New title',
            PendingChanges::effectiveSnapshot($notice)['fields']['title'] ?? null,
        );
        $this->assertNull($notice->approved_by);
        $this->assertNull($notice->approved_at);

        $this->homepage();

        $this->get('/')
            ->assertOk()
            ->assertSee('Old title')
            ->assertDontSee('New title');
    }

    public function test_editing_only_the_label_on_a_published_notice_saves_as_pending_changes(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $notice = PopupNotice::factory()->published()->create([
            'title' => 'Old title',
            'body' => '<p>Old text.</p>',
        ]);

        Livewire::test(EditPopupNotice::class, ['record' => $notice->getKey()])
            ->fillForm([
                'label' => 'Offer',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $notice->refresh();

        $this->assertSame(PublicationStatus::Changed, $notice->publication_status);
        $this->assertNull($notice->label);
        $this->assertTrue(PendingChanges::hasPendingChanges($notice));
        $this->assertSame(
            'Offer',
            PendingChanges::effectiveSnapshot($notice)['fields']['label'] ?? null,
        );
        $this->assertNull($notice->approved_by);
        $this->assertNull($notice->approved_at);
    }

    public function test_publish_changes_applies_the_pending_edits(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $notice = PopupNotice::factory()->published()->create([
            'title' => 'Old title',
            'body' => '<p>Old text.</p>',
        ]);

        Livewire::test(EditPopupNotice::class, ['record' => $notice->getKey()])
            ->fillForm([
                'title' => 'New title',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(PublicationStatus::Changed, $notice->refresh()->publication_status);

        app(PublicationService::class)->publishChanges($notice->refresh(), $admin);

        $notice->refresh();

        $this->assertSame(PublicationStatus::Published, $notice->publication_status);
        $this->assertSame('New title', $notice->title);
        $this->assertFalse(PendingChanges::hasPendingChanges($notice));
    }

    public function test_publish_changes_applies_a_removed_title_and_label(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $notice = PopupNotice::factory()->published()->create([
            'title' => 'Old title',
            'label' => 'Offer',
            'body' => '<p>Old text.</p>',
        ]);

        Livewire::test(EditPopupNotice::class, ['record' => $notice->getKey()])
            ->fillForm([
                'title' => '',
                'label' => '',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(PublicationStatus::Changed, $notice->refresh()->publication_status);
        $this->assertSame('Old title', $notice->title);

        app(PublicationService::class)->publishChanges($notice->refresh(), $admin);

        $notice->refresh();

        $this->assertSame(PublicationStatus::Published, $notice->publication_status);
        $this->assertNull($notice->title);
        $this->assertNull($notice->label);
        $this->assertFalse(PendingChanges::hasPendingChanges($notice));
    }

    public function test_content_manager_can_toggle_active_from_the_table(): void
    {
        $notice = PopupNotice::factory()->published()->create(['is_active' => true]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ListPopupNotices::class)
            ->assertTableActionVisible('toggleActive', $notice)
            ->callTableAction('toggleActive', $notice)
            ->assertHasNoTableActionErrors();

        $this->assertFalse($notice->fresh()->is_active);

        Livewire::test(ListPopupNotices::class)
            ->callTableAction('toggleActive', $notice)
            ->assertHasNoTableActionErrors();

        $this->assertTrue($notice->fresh()->is_active);
    }

    public function test_content_manager_can_publish_and_unpublish_from_the_table(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $notice = PopupNotice::factory()->create();

        $this->actingAs($manager);

        Livewire::test(ListPopupNotices::class)
            ->assertTableActionVisible('publish', $notice)
            ->callTableAction('publish', $notice)
            ->assertHasNoTableActionErrors();

        $notice->refresh();

        $this->assertSame(PublicationStatus::Published, $notice->publication_status);
        $this->assertNotNull($notice->published_at);

        Livewire::test(ListPopupNotices::class)
            ->assertTableActionVisible('unpublish', $notice)
            ->callTableAction('unpublish', $notice)
            ->assertHasNoTableActionErrors();

        $notice->refresh();

        $this->assertSame(PublicationStatus::Draft, $notice->publication_status);
        $this->assertNull($notice->published_at);
    }

    public function test_view_page_shows_publish_edit_and_preview_actions(): void
    {
        $draft = PopupNotice::factory()->create();
        $live = PopupNotice::factory()->published()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ViewPopupNotice::class, ['record' => $draft->getKey()])
            ->assertActionVisible('publish')
            ->assertActionVisible('edit')
            ->assertActionVisible('preview_popup')
            ->assertActionHidden('unpublish');

        Livewire::test(ViewPopupNotice::class, ['record' => $live->getKey()])
            ->assertActionVisible('unpublish')
            ->assertActionVisible('edit')
            ->assertActionVisible('preview_popup')
            ->assertActionHidden('publish');
    }

    public function test_scheduled_notice_publishes_when_approved(): void
    {
        $approver = User::factory()->create();

        $notice = PopupNotice::factory()->create([
            'title' => 'Scheduled notice',
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->subMinute(),
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);

        $result = app(ScheduledPublisher::class)->run();

        $this->assertSame(1, $result['popup_notices']['published']);
        $this->assertTrue($notice->refresh()->isPublished());
    }

    public function test_publish_is_blocked_for_an_image_notice_without_an_image(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $notice = PopupNotice::factory()->image()->create();

        try {
            app(PublicationService::class)->publish($notice, $admin);

            $this->fail('Publishing an image notice without an image should be blocked.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Choose a public image before publishing.',
                collect($exception->errors())->flatten()->first(),
            );
        }
    }

    public function test_publish_succeeds_for_a_complete_text_notice(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        $notice = PopupNotice::factory()->create([
            'body' => '<p>Complete notice text.</p>',
        ]);

        app(PublicationService::class)->publish($notice, $admin);

        $this->assertTrue($notice->refresh()->isPublished());
    }

    public function test_navigation_badge_counts_notices_awaiting_approval(): void
    {
        $this->assertNull(PopupNoticeResource::getNavigationBadge());

        $approver = User::factory()->create();

        PopupNotice::factory()->create(['title' => 'Draft one']);
        // A real approval stamps both fields (see isApproved()): an
        // approved_by without an approved_at is not approved, so it
        // still counts as awaiting.
        PopupNotice::factory()->create([
            'title' => 'Approved draft',
            'approved_by' => $approver->getKey(),
            'approved_at' => now(),
        ]);

        $this->assertSame('1', PopupNoticeResource::getNavigationBadge());
        $this->assertSame('1 popup notice awaiting approval', PopupNoticeResource::getNavigationBadgeTooltip());
    }

    public function test_popup_notices_list_renders_the_records(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        PopupNotice::factory()->create(['title' => 'First notice']);
        PopupNotice::factory()->create(['title' => 'Second notice']);

        Livewire::test(ListPopupNotices::class)
            ->assertOk()
            ->assertSee('First notice')
            ->assertSee('Second notice');
    }
}
