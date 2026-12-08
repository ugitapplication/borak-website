<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Support\Publishing\PublicationService;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PageEditorSaveTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    /**
     * Regression test for the save bug reported 2026-11-24: editing a
     * published page that had been approved could never be saved, because
     * the approval gate ran on every edit (any edit creates a new revision,
     * whose fingerprint never matches the approval) and rolled the whole
     * save back. Saving an edit to a live page must work: the edit is held
     * as pending changes, the record goes Changed, and the public site
     * keeps showing the old content until Publish changes applies it.
     * The approval simply turns stale until it is approved again.
     */
    public function test_editing_a_published_approved_page_saves_the_edit(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 'approved-edit', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $reviewer);

        $this->actingAs($reviewer);
        app(PublicationService::class)->publish($page, $reviewer);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Edited title',
                'slug' => 'approved-edit',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Edited body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        // The live row is untouched; the edits live in the pending revision.
        $this->assertSame('T', $page->title);
        $this->assertSame('<p>Body</p>', $page->content);
        $this->assertSame(PageStatus::Changed, $page->status);
        $this->assertTrue(PendingChanges::hasPendingChanges($page));
        $this->assertSame(
            'Edited title',
            PendingChanges::effectiveSnapshot($page)['title'] ?? null,
        );
        $this->assertSame(
            '<p>Edited body</p>',
            PendingChanges::effectiveSnapshot($page)['content'] ?? null,
        );
        $this->assertFalse(app(ReviewIntegrity::class)->currentMatchesApproval($page));

        $this->get('/approved-edit')
            ->assertOk()
            ->assertSee('Body')
            ->assertDontSee('Edited body');
    }

    /**
     * The stale-approval flag must actually reach the editor's eye: after
     * an approved page is edited, reopening it shows "Approval outdated"
     * in the Saved state panel. The panel reads it from
     * ReviewStatusResolver, which compares the live fingerprint with the
     * approved revision — the same comparison the gate uses.
     */
    public function test_an_edited_approved_page_shows_approval_outdated_in_the_editor(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'T', 'slug' => 'approved-edit-ui', 'content' => '<p>Body</p>', 'requires_review' => true]);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $reviewer);

        $this->actingAs($reviewer);
        app(PublicationService::class)->publish($page, $reviewer);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Edited title',
                'slug' => 'approved-edit-ui',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Edited body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // Phase 2: the old "Saved state" panel is gone; the status card
        // says the edits are not live yet and that they need a
        // reviewer's OK again, and the approval stamp is voided.
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertSee('Your edits are not live yet.')
            ->assertSee('These edits need a reviewer’s OK before they can go live.');

        $page->refresh();

        $this->assertFalse($page->isApproved());
        $this->assertNull($page->approved_by);
    }

    public function test_homepage_cannot_be_unpublished_from_the_service(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($manager);

        try {
            app(PublicationService::class)->unpublish($page, $manager);
            $this->fail('Unpublishing the homepage should have been blocked.');
        } catch (ValidationException) {
            $this->assertSame(PageStatus::Published, $page->fresh()->status);
        }
    }

    public function test_homepage_cannot_be_saved_as_a_draft(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'BORAK',
            'slug' => Page::homeSlug(),
            'status' => PageStatus::Published,
            'published_at' => now(),
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'BORAK',
                'status' => PageStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame(PageStatus::Published, $page->fresh()->status);
    }

    public function test_the_page_editor_shows_the_image_picker_for_the_hero_background(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Picker Page',
                'slug' => 'picker-page',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'blocks' => [
                    [
                        'type' => 'hero',
                        'data' => ['heading' => 'Built for life', 'align' => 'left', '_enabled' => true],
                    ],
                ],
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'picker-page')->firstOrFail();

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertSee('Choose an image')
            ->assertSee('Media Library');
    }
}
