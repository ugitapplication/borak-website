<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\User;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class PageManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_content_manager_can_create_a_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'About Borak',
                'slug' => 'about-borak',
                'excerpt' => 'A short introduction.',
                'content' => '<p>Borak company profile.</p>',
                'template' => 'default',
                'status' => PageStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'about-borak')->firstOrFail();

        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
        $this->assertSame($manager->getKey(), $page->created_by);
        $this->assertSame($manager->getKey(), $page->updated_by);
    }

    public function test_duplicate_slug_is_rejected(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        Page::factory()->create(['slug' => 'services']);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Services',
                'slug' => 'services',
                'content' => '<p>Services.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertDatabaseCount('pages', 1);
    }

    public function test_slug_is_generated_from_the_title_when_it_is_empty(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->set('data.title', 'Our Services')
            ->assertSet('data.slug', 'our-services');
    }

    public function test_manual_slug_is_preserved_when_the_title_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->set('data.slug', 'join-our-team')
            ->set('data.title', 'Careers at Borak')
            ->assertSet('data.slug', 'join-our-team');
    }

    public function test_user_without_permission_cannot_open_page_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/pages')->assertForbidden();
        $this->get('/admin/pages/create')->assertForbidden();
    }

    public function test_editor_can_view_the_page_list_and_a_draft_detail(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $this->actingAs($editor);

        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/pages/'.$page->getKey())->assertOk();
    }

    public function test_viewer_can_read_the_page_list_but_cannot_create_pages(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);

        $this->actingAs($viewer);

        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/pages/create')->assertForbidden();
    }

    public function test_viewer_cannot_edit_a_page(): void
    {
        $viewer = $this->userWithRole(Roles::VIEWER);
        $page = Page::factory()->create();

        $this->actingAs($viewer);

        $this->get('/admin/pages/'.$page->getKey().'/edit')->assertForbidden();
    }

    public function test_content_manager_can_view_page_details(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create();

        $this->actingAs($manager);

        $this->get('/admin/pages/'.$page->getKey())->assertOk();
    }

    public function test_editor_cannot_edit_a_published_page(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->published()->create();

        $this->actingAs($editor);

        $this->get('/admin/pages/'.$page->getKey().'/edit')->assertForbidden();
    }

    public function test_editor_cannot_publish_a_page(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $this->actingAs($editor);

        $this->assertFalse(Gate::allows('publish', $page));

        Livewire::test(ListPages::class)
            ->assertTableActionHidden('publish', $page);
    }

    public function test_editor_cannot_change_a_draft_to_published_through_the_form(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create();

        $this->actingAs($editor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => '<p>Reviewed content.</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame(PageStatus::Draft, $page->fresh()->status);
        $this->assertNull($page->fresh()->published_at);
    }

    public function test_content_manager_can_publish_a_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create();

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('publish', $page)
            ->assertHasNoTableActionErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);
    }

    public function test_content_manager_can_unpublish_a_page(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create();

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('unpublish', $page)
            ->assertHasNoTableActionErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
    }

    public function test_deleting_a_page_soft_deletes_it(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create();

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('delete', $page);

        $this->assertSoftDeleted('pages', ['id' => $page->getKey()]);
        $this->assertNull(Page::query()->find($page->getKey()));
        $this->assertNotNull(Page::withTrashed()->find($page->getKey()));
    }

    public function test_a_soft_deleted_page_can_be_restored_from_the_list(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create();
        $page->delete();

        $this->assertSoftDeleted('pages', ['id' => $page->getKey()]);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->callTableAction('restore', Page::withTrashed()->findOrFail($page->getKey()))
            ->assertHasNoTableActionErrors();

        $this->assertNotSoftDeleted('pages', ['id' => $page->getKey()]);
        $this->assertNotNull(Page::query()->find($page->getKey()));
    }

    public function test_navigation_badge_counts_pages_awaiting_review(): void
    {
        $this->assertNull(PageResource::getNavigationBadge());

        $author = $this->userWithRole(Roles::EDITOR);
        $reviewer = $this->userWithRole(Roles::CONTENT_MANAGER);

        $page = Page::factory()->create(['title' => 'T', 'slug' => 'badge-page', 'content' => '<p>Body</p>']);
        app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);

        $this->assertSame('1', PageResource::getNavigationBadge());
        $this->assertSame('1 page waiting for approval', PageResource::getNavigationBadgeTooltip());

        app(ReviewService::class)->approve($page, $reviewer, 'Looks good');

        $this->assertNull(PageResource::getNavigationBadge());
    }
}
