<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ReservedSlugTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_new_reserved_slugs_are_rejected_on_page_creation(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        foreach ([
            'company',
            'investors',
            'governance',
            'news',
            'media',
            'lands',
            'buyers',
            'landowners',
            'search',
            'privacy',
            'terms',
            'cookies',
            'accessibility',
            'download',
        ] as $slug) {
            Livewire::test(CreatePage::class)
                ->fillForm([
                    'title' => ucfirst(str_replace('-', ' ', $slug)),
                    'slug' => $slug,
                    'content' => '<p>Body.</p>',
                    'status' => PageStatus::Draft->value,
                    'template' => 'default',
                ])
                ->call('create')
                ->assertHasFormErrors(['slug']);
        }
    }

    public function test_existing_reserved_slugs_still_reject_cms_creation(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        foreach (['admin', 'api', 'careers', 'contact', 'login', 'projects'] as $slug) {
            Livewire::test(CreatePage::class)
                ->fillForm([
                    'title' => ucfirst(str_replace('-', ' ', $slug)),
                    'slug' => $slug,
                    'content' => '<p>Body.</p>',
                    'status' => PageStatus::Draft->value,
                    'template' => 'default',
                ])
                ->call('create')
                ->assertHasFormErrors(['slug']);
        }
    }

    public function test_a_legal_page_can_keep_its_reserved_slug_when_edited(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $page = Page::factory()->published()->create([
            'slug' => 'cookies',
            'title' => 'Cookie Policy',
            'content' => '<p>Original cookie policy.</p>',
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Cookie Policy',
                'slug' => 'cookies',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Updated cookie policy.</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('cookies', $page->fresh()->slug);
    }

    public function test_another_page_cannot_be_renamed_onto_a_reserved_slug(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $page = Page::factory()->create([
            'slug' => 'annual-dinner',
            'title' => 'Annual Dinner',
            'status' => PageStatus::Draft,
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'slug' => 'cookies',
                'slug_unlocked' => true,
            ])
            ->call('save')
            ->assertHasFormErrors(['slug']);

        $this->assertSame('annual-dinner', $page->fresh()->slug);
    }

    public function test_reserved_paths_are_served_only_by_their_own_routes(): void
    {
        foreach (['privacy', 'terms', 'cookies', 'accessibility'] as $slug) {
            Page::factory()->published()->create([
                'slug' => $slug,
                'title' => 'Reserved '.ucfirst($slug),
                'content' => '<p>Body for '.$slug.'.</p>',
            ]);
        }

        // The four legal slugs have explicit routes (LegalPageController), so
        // their CMS page is served there. The catch-all never renders a
        // reserved path itself.
        foreach (['privacy', 'terms', 'cookies', 'accessibility'] as $slug) {
            $this->get('/'.$slug)
                ->assertOk()
                ->assertSee('Body for '.$slug.'.');
        }

        // A reserved path with no module route stays unreachable: the
        // catch-all excludes it rather than serving a page.
        $this->get('/news')->assertNotFound();
        $this->get('/lands')->assertNotFound();
    }

    public function test_restoring_a_snapshot_does_not_reclaim_reserved_slugs(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create([
            'slug' => 'about-us',
            'title' => 'About Us',
            'content' => '<p>Original content.</p>',
        ]);

        $revision = $page->revisions()->create([
            'revision_number' => 1,
            'snapshot' => [
                'kind' => 'page',
                'title' => $page->title,
                'slug' => 'privacy', // reserved: must never be restored
                'content_type' => 'html',
                'content' => $page->content,
                'content_version' => 1,
                'template' => 'default',
            ],
            'fingerprint' => hash('sha256', 'reserved-slug-guard'),
            'author_id' => $actor->id,
            'summary' => 'Attempt to move onto a reserved slug.',
            'origin' => 'create',
        ]);

        app(ContentRevisionRestorer::class)->restore($revision, $actor);

        $this->assertSame('about-us', $page->fresh()->slug);
    }

    public function test_module_routes_win_over_cms_catch_all(): void
    {
        // Explicit module routes are registered before the CMS catch-all and
        // carry real slugs of their own; the catch-all must not swallow them.
        $this->get('/projects')->assertOk();
        $this->get('/contact')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }
}
