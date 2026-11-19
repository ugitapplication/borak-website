<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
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

    public function test_reserved_paths_are_not_rendered_as_public_pages(): void
    {
        foreach (['privacy', 'terms', 'cookies', 'accessibility'] as $slug) {
            Page::factory()->published()->create([
                'slug' => $slug,
                'title' => 'Reserved '.ucfirst($slug),
                'content' => '<p>Body.</p>',
            ]);
        }

        // Reserved paths have no module route in this phase, so the CMS page
        // must never be served at them: the catch-all excludes them and the
        // request resolves to a 404 rather than the reserved page body.
        foreach (['privacy', 'terms', 'cookies', 'accessibility'] as $slug) {
            $this->get('/'.$slug)->assertNotFound();
        }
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
