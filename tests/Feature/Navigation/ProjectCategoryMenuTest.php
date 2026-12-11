<?php

namespace Tests\Feature\Navigation;

use App\Enums\PublicationStatus;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Navigation\NavigationMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class ProjectCategoryMenuTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_projects_root_gets_category_children_in_sort_order(): void
    {
        $this->createProjectsRoot();

        $residential = $this->createCategory('Residential', 'residential', 10);
        $commercial = $this->createCategory('Commercial', 'commercial', 20);
        $land = $this->createCategory('Land', 'land', 30);
        $hospitality = $this->createCategory('Hospitality', 'hospitality', 60);
        $empty = $this->createCategory('Empty', 'empty', 70);
        $other = $this->createCategory('Other', 'other', 99);

        Project::factory()->published()->create(['category_id' => $residential->id]);
        Project::factory()->published()->create(['category_id' => $commercial->id]);
        Project::factory()->published()->create(['category_id' => $land->id]);
        Project::factory()->create(['category_id' => $hospitality->id]); // draft only
        Project::factory()->published()->create(['category_id' => $other->id]);

        $projects = $this->projectsRoot();

        $this->assertSame(
            ['Residential', 'Commercial', 'Land', 'Other'],
            $projects->children->pluck('label')->all(),
        );
        $this->assertSame(
            [
                '/projects?category=residential',
                '/projects?category=commercial',
                '/projects?category=land',
                '/projects?category=other',
            ],
            $projects->children->map(fn (NavigationItem $child): string => $child->resolvedUrl())->all(),
        );

        // Every injected child is a plain leaf link: renderable, no children.
        foreach ($projects->children as $child) {
            $this->assertTrue($child->isRenderable());
            $this->assertTrue($child->children->isEmpty());
            $this->assertFalse($child->opensInNewTab());
        }

        // Categories with only draft projects, or no projects at all, stay out.
        $this->assertNotContains('Hospitality', $projects->children->pluck('label')->all());
        $this->assertNotContains('Empty', $projects->children->pluck('label')->all());
    }

    public function test_projects_has_no_children_when_no_category_has_published_projects(): void
    {
        $this->createProjectsRoot();

        $land = $this->createCategory('Land', 'land', 30);
        Project::factory()->create(['category_id' => $land->id]); // draft only

        $this->assertTrue($this->projectsRoot()->children->isEmpty());
    }

    public function test_children_track_published_projects(): void
    {
        $this->createProjectsRoot();

        $land = $this->createCategory('Land', 'land', 30);
        $project = Project::factory()->create(['category_id' => $land->id]);

        $this->assertTrue($this->projectsRoot()->children->isEmpty());

        $project->update([
            'publication_status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);

        $this->assertSame(['Land'], $this->projectsRoot()->children->pluck('label')->all());
        $this->assertSame(
            ['/projects?category=land'],
            $this->projectsRoot()->children->map(fn (NavigationItem $child): string => $child->resolvedUrl())->all(),
        );
    }

    public function test_children_attach_by_resolved_url_not_label(): void
    {
        $this->createProjectsRoot('Our Projects');

        $land = $this->createCategory('Land', 'land', 30);
        Project::factory()->published()->create(['category_id' => $land->id]);

        $this->assertSame(['Land'], $this->projectsRoot()->children->pluck('label')->all());
    }

    public function test_footer_projects_root_gets_active_categories_excluding_other(): void
    {
        NavigationItem::factory()->footer()->create([
            'label' => 'Projects',
            'key' => 'footer-projects',
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 20,
        ]);

        $this->createCategory('Residential', 'residential', 10);
        $this->createCategory('Commercial', 'commercial', 20);
        $this->createCategory('Other', 'other', 99);
        ProjectCategory::factory()->create([
            'name' => 'Land',
            'slug' => 'land',
            'sort_order' => 30,
            'is_active' => false,
        ]);

        // No projects at all: the footer column is a directory of the
        // types Borak offers, so active categories list even before
        // their first project publishes. The Other catch-all and
        // inactive categories stay out.
        $footer = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_FOOTER);
        $footerProjects = $footer->first(
            fn (NavigationItem $item): bool => $item->key === 'footer-projects',
        );

        $this->assertNotNull($footerProjects);
        $this->assertSame(
            ['Residential', 'Commercial'],
            $footerProjects->children->pluck('label')->all(),
        );
        $this->assertSame(
            [
                '/projects?category=residential',
                '/projects?category=commercial',
            ],
            $footerProjects->children->map(fn (NavigationItem $child): string => $child->resolvedUrl())->all(),
        );
    }

    public function test_unkeyed_footer_projects_link_gets_no_category_children(): void
    {
        $this->createProjectsRoot();

        NavigationItem::factory()->footer()->create([
            'label' => 'Projects',
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 20,
        ]);

        $land = $this->createCategory('Land', 'land', 30);
        Project::factory()->published()->create(['category_id' => $land->id]);

        $footer = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_FOOTER);
        $footerProjects = $footer->first(
            fn (NavigationItem $item): bool => trim(
                (string) parse_url($item->resolvedUrl(), PHP_URL_PATH),
                '/',
            ) === 'projects',
        );

        $this->assertNotNull($footerProjects);
        $this->assertTrue($footerProjects->children->isEmpty());
    }

    public function test_overlay_renders_category_sublinks_and_expand_button(): void
    {
        $page = Page::factory()->published()->create(['title' => 'About Us', 'slug' => 'about-us']);
        $this->createProjectsRoot();

        NavigationItem::factory()->footer()->create([
            'label' => 'Projects',
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 20,
        ]);

        $residential = $this->createCategory('Residential', 'residential', 10);
        $land = $this->createCategory('Land', 'land', 30);
        Project::factory()->published()->create(['category_id' => $residential->id]);
        Project::factory()->published()->create(['category_id' => $land->id]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');
        $footer = Str::after($html, '<footer');

        // The overlay (rendered inside the header) shows the types as sublinks.
        $this->assertStringContainsString('href="/projects?category=residential"', $header);
        $this->assertStringContainsString('href="/projects?category=land"', $header);
        $this->assertStringContainsString('Residential', $header);
        $this->assertStringContainsString('Land', $header);

        // Projects now has children, so the overlay shows its expand button.
        $this->assertStringContainsString('aria-label="Show Projects pages"', $header);

        // This footer Projects item has no system key, so it stays a plain
        // link with no category children; only the keyed footer-projects
        // root gets the dynamic category column.
        $this->assertStringNotContainsString('/projects?category=', $footer);
    }

    private function createProjectsRoot(string $label = 'Projects'): NavigationItem
    {
        return NavigationItem::factory()->create([
            'label' => $label,
            'page_id' => null,
            'url' => '/projects',
            'sort_order' => 20,
        ]);
    }

    private function createCategory(string $name, string $slug, int $sortOrder): ProjectCategory
    {
        return ProjectCategory::factory()->create([
            'name' => $name,
            'slug' => $slug,
            'sort_order' => $sortOrder,
        ]);
    }

    private function projectsRoot(): NavigationItem
    {
        $roots = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_HEADER);

        $projects = $roots->first(
            fn (NavigationItem $item): bool => trim(
                (string) parse_url($item->resolvedUrl(), PHP_URL_PATH),
                '/',
            ) === 'projects',
        );

        $this->assertNotNull($projects, 'Expected a Projects root item in the header menu.');

        return $projects;
    }
}
