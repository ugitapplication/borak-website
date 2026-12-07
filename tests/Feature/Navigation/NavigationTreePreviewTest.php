<?php

namespace Tests\Feature\Navigation;

use App\Livewire\NavigationTreeEditor;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationTreePreviewTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    private function editor(string $location = NavigationItem::LOCATION_HEADER): mixed
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        return Livewire::test(NavigationTreeEditor::class, ['location' => $location]);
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

    /** @return Collection<int, NavigationItem> */
    private function previewLabels(mixed $component): Collection
    {
        return $component->viewData('headerPreview');
    }

    public function test_preview_header_tab_shows_the_inline_links_visitors_see(): void
    {
        $this->createProjectsRoot();
        $aboutPage = Page::factory()->published()->create(['title' => 'About Us', 'slug' => 'about-us']);
        NavigationItem::factory()->forPage($aboutPage)->create(['key' => 'about-us', 'label' => 'About Us']);

        $component = $this->editor()
            ->assertSee('Preview — how visitors see it')
            ->assertSeeHtml('data-preview-panel="header"');

        $primary = $component->viewData('headerPrimary');

        $this->assertSame('Projects', $primary['projects']->label);
        $this->assertSame('About Us', $primary['about']->label);
        $this->assertSame('/projects', $primary['projects']->resolvedUrl());
    }

    public function test_preview_menu_overlay_renders_through_the_public_tree_renderer(): void
    {
        $root = NavigationItem::factory()->create(['label' => 'Investors']);
        NavigationItem::factory()->childOf($root)->create(['label' => 'Financial Results']);

        $component = $this->editor()
            ->set('previewTab', 'overlay')
            ->assertSeeHtml('data-preview-panel="overlay"')
            ->assertSeeHtml('menu-overlay__sublink');

        $preview = $this->previewLabels($component);

        $this->assertSame('Investors', $preview->first()->label);
        $this->assertSame('Financial Results', $preview->first()->children->first()->label);
    }

    public function test_preview_shows_project_types_under_projects(): void
    {
        $this->createProjectsRoot();
        $residential = $this->createCategory('Residential', 'residential', 10);
        Project::factory()->published()->create(['category_id' => $residential->id]);

        $this->editor()
            ->set('previewTab', 'overlay')
            ->assertSee('Residential');

        // The type appears only in the preview: it is an in-memory child
        // of the public menu, never a row in the tree editor.
        $this->editor()
            ->assertDontSee('Residential');
    }

    public function test_preview_updates_after_an_item_is_hidden(): void
    {
        $item = NavigationItem::factory()->create(['label' => 'Hide me']);

        $component = $this->editor();

        $this->assertContains('Hide me', $this->previewLabels($component)->pluck('label')->all());

        $component->call('toggleActive', $item->getKey())
            ->assertSee('Hidden — Inactive');

        $this->assertNotContains('Hide me', $this->previewLabels($component)->pluck('label')->all());
    }

    public function test_preview_updates_after_a_rename(): void
    {
        $item = NavigationItem::factory()->create(['label' => 'Old label']);

        $component = $this->editor()
            ->call('openRename', $item->getKey())
            ->set('renamingLabel', 'New label')
            ->call('saveRename');

        $this->assertSame('New label', $this->previewLabels($component)->first()->label);
    }

    public function test_inactive_item_gets_a_hidden_badge_and_stays_out_of_the_preview(): void
    {
        NavigationItem::factory()->inactive()->create(['label' => 'Switched off']);

        $component = $this->editor()->assertSee('Hidden — Inactive');

        $this->assertNotContains('Switched off', $this->previewLabels($component)->pluck('label')->all());
    }

    public function test_draft_page_item_gets_a_hidden_badge(): void
    {
        $draftPage = Page::factory()->create(['title' => 'Not ready yet']);
        NavigationItem::factory()->forPage($draftPage)->create(['label' => 'Draft link']);

        $component = $this->editor()->assertSee('Hidden — Page is a draft');

        $this->assertNotContains('Draft link', $this->previewLabels($component)->pluck('label')->all());
    }

    public function test_child_of_an_inactive_parent_gets_a_hidden_badge_that_clears_when_the_parent_returns(): void
    {
        $parent = NavigationItem::factory()->inactive()->create(['label' => 'Parent off']);
        NavigationItem::factory()->childOf($parent)->create(['label' => 'Child link']);

        $component = $this->editor()->assertSee('Hidden — Parent is inactive');

        $this->assertTrue($this->previewLabels($component)->isEmpty());

        $component->call('toggleActive', $parent->getKey())
            ->assertDontSee('Hidden — Parent is inactive');

        $this->assertContains('Child link', $this->previewLabels($component)->first()->children->pluck('label')->all());
    }

    public function test_child_whose_parent_moved_to_the_other_menu_gets_a_hidden_badge(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Moved parent']);
        NavigationItem::factory()->childOf($parent)->create(['label' => 'Orphaned child']);

        $parent->update(['location' => NavigationItem::LOCATION_FOOTER]);

        $this->editor()
            ->assertSee('Orphaned child')
            ->assertSee('Hidden — Parent is in another menu');
    }

    public function test_footer_preview_groups_links_the_way_the_public_footer_does(): void
    {
        $company = NavigationItem::factory()->footer()->create(['label' => 'Company', 'key' => 'company', 'url' => '/about-us', 'page_id' => null]);
        NavigationItem::factory()->footer()->childOf($company)->create(['label' => 'Company Profile']);

        $component = $this->editor(NavigationItem::LOCATION_FOOTER)
            ->assertSeeHtml('data-preview-panel="footer"')
            ->assertSee('Company')
            ->assertSee('Company Profile');

        $groups = $component->viewData('footerGroups');

        $this->assertArrayHasKey('Company', $groups);
        $this->assertSame(['Company Profile'], $groups['Company']->pluck('label')->all());
    }

    public function test_bulk_disable_and_enable(): void
    {
        $first = NavigationItem::factory()->create(['label' => 'First']);
        $second = NavigationItem::factory()->create(['label' => 'Second']);

        $component = $this->editor()
            ->set('selected', [$first->getKey(), $second->getKey()])
            ->call('bulkDisable')
            ->assertHasNoErrors()
            ->assertSet('selected', []);

        $this->assertFalse($first->fresh()->is_active);
        $this->assertFalse($second->fresh()->is_active);

        $component
            ->set('selected', [$first->getKey(), $second->getKey()])
            ->call('bulkEnable')
            ->assertHasNoErrors();

        $this->assertTrue($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_bulk_delete_moves_children_up_by_default(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Parent', 'sort_order' => 10]);
        $firstChild = NavigationItem::factory()->childOf($parent)->create(['label' => 'First child', 'sort_order' => 10]);
        $secondChild = NavigationItem::factory()->childOf($parent)->create(['label' => 'Second child', 'sort_order' => 20]);
        NavigationItem::factory()->create(['label' => 'Other root', 'sort_order' => 20]);

        $this->editor()
            ->set('selected', [$parent->getKey()])
            ->call('requestBulkDelete')
            ->assertSet('bulkDeletingChildrenCount', 2)
            ->call('confirmBulkDelete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('navigation_items', ['id' => $parent->getKey()]);
        $this->assertNull($firstChild->fresh()->parent_id);
        $this->assertNull($secondChild->fresh()->parent_id);
    }

    public function test_bulk_delete_can_remove_whole_branches(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Parent']);
        $child = NavigationItem::factory()->childOf($parent)->create(['label' => 'Child']);

        $this->editor()
            ->set('selected', [$parent->getKey()])
            ->call('requestBulkDelete')
            ->set('bulkDeleteMode', 'delete')
            ->call('confirmBulkDelete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('navigation_items', ['id' => $parent->getKey()]);
        $this->assertSoftDeleted('navigation_items', ['id' => $child->getKey()]);
    }

    public function test_bulk_delete_of_a_parent_and_child_together_promotes_the_grandchild(): void
    {
        $root = NavigationItem::factory()->create(['label' => 'Root']);
        $child = NavigationItem::factory()->childOf($root)->create(['label' => 'Child']);
        $grandchild = NavigationItem::factory()->childOf($child)->create(['label' => 'Grandchild']);

        $this->editor()
            ->set('selected', [$root->getKey(), $child->getKey()])
            ->call('requestBulkDelete')
            ->call('confirmBulkDelete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('navigation_items', ['id' => $root->getKey()]);
        $this->assertSoftDeleted('navigation_items', ['id' => $child->getKey()]);
        $this->assertNull($grandchild->fresh()->parent_id);
        $this->assertNotSoftDeleted('navigation_items', ['id' => $grandchild->getKey()]);
    }

    public function test_manage_navigation_has_a_view_on_site_link(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get('/admin/navigation')
            ->assertOk()
            ->assertSee('See it on the website');
    }
}
