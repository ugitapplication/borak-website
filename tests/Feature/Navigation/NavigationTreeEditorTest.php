<?php

namespace Tests\Feature\Navigation;

use App\Livewire\NavigationTreeEditor;
use App\Models\NavigationItem;
use App\Models\User;
use App\Support\Navigation\NavigationMenu;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationTreeEditorTest extends TestCase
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

    public function test_drag_reorders_items_within_a_level_and_renumbers_in_tens(): void
    {
        $first = NavigationItem::factory()->create(['label' => 'First', 'sort_order' => 10]);
        $second = NavigationItem::factory()->create(['label' => 'Second', 'sort_order' => 20]);
        $third = NavigationItem::factory()->create(['label' => 'Third', 'sort_order' => 30]);

        $this->editor()
            ->call('moveItem', $third->getKey(), null, 0)
            ->assertHasNoErrors();

        $this->assertSame(10, $third->fresh()->sort_order);
        $this->assertSame(20, $first->fresh()->sort_order);
        $this->assertSame(30, $second->fresh()->sort_order);
    }

    public function test_drag_nests_an_item_under_another_item(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Parent', 'sort_order' => 10]);
        NavigationItem::factory()->create(['label' => 'Other root', 'sort_order' => 20]);
        $leaf = NavigationItem::factory()->create(['label' => 'Leaf', 'sort_order' => 30]);

        $this->editor()
            ->call('moveItem', $leaf->getKey(), $parent->getKey(), 0)
            ->assertHasNoErrors();

        $leaf->refresh();

        $this->assertSame($parent->getKey(), $leaf->parent_id);
        $this->assertSame(10, $leaf->sort_order);
    }

    public function test_drag_that_would_exceed_max_depth_is_rejected_with_a_plain_message(): void
    {
        $root = NavigationItem::factory()->create(['label' => 'Root']);
        $child = NavigationItem::factory()->childOf($root)->create(['label' => 'Child']);
        $grandchild = NavigationItem::factory()->childOf($child)->create(['label' => 'Grandchild']);
        $leaf = NavigationItem::factory()->create(['label' => 'Leaf']);

        $this->editor()
            ->call('moveItem', $leaf->getKey(), $grandchild->getKey(), 0)
            ->assertHasNoErrors()
            ->assertSet('notice', 'That spot is too deep. Menus only go two levels down, so the item stays where it was.');

        $this->assertNull($leaf->fresh()->parent_id);
        $this->assertSame(2, $grandchild->fresh()->depth());
    }

    public function test_delete_moves_children_up_to_the_parent_by_default(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Parent', 'sort_order' => 10]);
        $firstChild = NavigationItem::factory()->childOf($parent)->create(['label' => 'First child', 'sort_order' => 10]);
        $secondChild = NavigationItem::factory()->childOf($parent)->create(['label' => 'Second child', 'sort_order' => 20]);
        $otherRoot = NavigationItem::factory()->create(['label' => 'Other root', 'sort_order' => 20]);

        $this->editor()
            ->call('requestDelete', $parent->getKey())
            ->assertSet('deleteMode', 'promote')
            ->assertSet('deletingChildrenCount', 2)
            ->call('confirmDelete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('navigation_items', ['id' => $parent->getKey()]);
        $this->assertNull($firstChild->fresh()->parent_id);
        $this->assertNull($secondChild->fresh()->parent_id);
        $this->assertSame(10, $otherRoot->fresh()->sort_order);
        $this->assertSame(20, $firstChild->fresh()->sort_order);
        $this->assertSame(30, $secondChild->fresh()->sort_order);
    }

    public function test_delete_can_remove_an_item_with_all_its_children(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Parent']);
        $child = NavigationItem::factory()->childOf($parent)->create(['label' => 'Child']);
        $grandchild = NavigationItem::factory()->childOf($child)->create(['label' => 'Grandchild']);

        $this->editor()
            ->call('requestDelete', $parent->getKey())
            ->set('deleteMode', 'delete')
            ->call('confirmDelete')
            ->assertHasNoErrors();

        $this->assertSoftDeleted('navigation_items', ['id' => $parent->getKey()]);
        $this->assertSoftDeleted('navigation_items', ['id' => $child->getKey()]);
        $this->assertSoftDeleted('navigation_items', ['id' => $grandchild->getKey()]);
    }

    public function test_new_item_lands_at_the_end_of_its_level(): void
    {
        NavigationItem::factory()->create(['label' => 'First', 'sort_order' => 10]);
        NavigationItem::factory()->create(['label' => 'Second', 'sort_order' => 20]);

        $this->editor()
            ->call('openAddSubmenu', null)
            ->fillForm([
                'label' => 'New item',
                'link_type' => 'url',
                'url' => '/new-item',
                'location' => NavigationItem::LOCATION_HEADER,
                'parent_id' => null,
                'target' => NavigationItem::TARGET_SELF,
                'is_active' => true,
            ])
            ->call('saveItem')
            ->assertHasNoFormErrors();

        $item = NavigationItem::query()->where('label', 'New item')->firstOrFail();

        $this->assertSame(30, $item->sort_order);
        $this->assertNull($item->parent_id);
    }

    public function test_new_submenu_item_lands_at_the_end_under_its_parent(): void
    {
        $parent = NavigationItem::factory()->create(['label' => 'Parent']);
        NavigationItem::factory()->childOf($parent)->create(['label' => 'Existing child', 'sort_order' => 10]);

        $this->editor()
            ->call('openAddSubmenu', $parent->getKey())
            ->fillForm([
                'label' => 'New child',
                'link_type' => 'url',
                'url' => '/new-child',
                'location' => NavigationItem::LOCATION_HEADER,
                'parent_id' => $parent->getKey(),
                'target' => NavigationItem::TARGET_SELF,
                'is_active' => true,
            ])
            ->call('saveItem')
            ->assertHasNoFormErrors();

        $item = NavigationItem::query()->where('label', 'New child')->firstOrFail();

        $this->assertSame($parent->getKey(), $item->parent_id);
        $this->assertSame(20, $item->sort_order);
    }

    public function test_inline_active_toggle_hides_and_shows_an_item(): void
    {
        $item = NavigationItem::factory()->create(['label' => 'Toggle me', 'is_active' => true]);

        $this->editor()
            ->call('toggleActive', $item->getKey())
            ->assertHasNoErrors();

        $this->assertFalse($item->fresh()->is_active);

        $this->editor()
            ->call('toggleActive', $item->getKey())
            ->assertHasNoErrors();

        $this->assertTrue($item->fresh()->is_active);
    }

    public function test_inline_rename_updates_the_label(): void
    {
        $item = NavigationItem::factory()->create(['label' => 'Old label']);

        $this->editor()
            ->call('openRename', $item->getKey())
            ->set('renamingLabel', 'New label')
            ->call('saveRename')
            ->assertHasNoErrors();

        $this->assertSame('New label', $item->fresh()->label);
    }

    public function test_tree_search_narrows_to_matches_and_their_parents(): void
    {
        $investors = NavigationItem::factory()->create(['label' => 'Investors']);
        NavigationItem::factory()->childOf($investors)->create(['label' => 'Financial Results']);
        NavigationItem::factory()->create(['label' => 'About Us']);

        $this->editor()
            ->set('search', 'Financial')
            ->assertSee('Financial Results')
            ->assertSee('Investors')
            ->assertDontSee('About Us');
    }

    public function test_header_and_footer_trees_are_separate(): void
    {
        NavigationItem::factory()->create(['label' => 'Header only']);
        NavigationItem::factory()->footer()->create(['label' => 'Footer only']);

        $this->editor(NavigationItem::LOCATION_HEADER)
            ->assertSee('Header only')
            ->assertDontSee('Footer only');

        $this->editor(NavigationItem::LOCATION_FOOTER)
            ->assertSee('Footer only')
            ->assertDontSee('Header only');
    }

    public function test_public_menu_builds_from_the_admin_context(): void
    {
        $root = NavigationItem::factory()->create(['label' => 'Investors']);
        NavigationItem::factory()->childOf($root)->create(['label' => 'Financial Results']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $menu = app(NavigationMenu::class)->forLocation(NavigationItem::LOCATION_HEADER);

        $this->assertSame('Investors', $menu->first()->label);
        $this->assertSame('Financial Results', $menu->first()->children->first()->label);
    }

    public function test_manage_navigation_is_the_navigation_index(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        $this->get('/admin/navigation')
            ->assertOk()
            ->assertSee('Header menu')
            ->assertSee('Footer menu');
    }

    public function test_user_without_permission_cannot_open_the_tree_editor(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/navigation')->assertForbidden();
    }
}
