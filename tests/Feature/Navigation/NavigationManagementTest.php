<?php

namespace Tests\Feature\Navigation;

use App\Filament\Resources\Navigation\Pages\CreateNavigationItem;
use App\Filament\Resources\Navigation\Pages\EditNavigationItem;
use App\Filament\Resources\Navigation\Pages\ListNavigationItems;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class NavigationManagementTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_content_manager_can_create_an_internal_header_item(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'About Us',
            'slug' => 'about-us',
        ]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'About Us',
                'link_type' => 'page',
                'page_id' => $page->getKey(),
                'location' => NavigationItem::LOCATION_HEADER,
                'parent_id' => null,
                'target' => NavigationItem::TARGET_SELF,
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('navigation_items', [
            'label' => 'About Us',
            'page_id' => $page->getKey(),
            'url' => null,
            'location' => NavigationItem::LOCATION_HEADER,
            'is_active' => true,
        ]);
    }

    public function test_external_link_clears_the_internal_page(): void
    {
        $page = Page::factory()->published()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'Investor portal',
                'link_type' => 'url',
                'page_id' => $page->getKey(),
                'url' => 'https://example.com/investors',
                'location' => NavigationItem::LOCATION_FOOTER,
                'parent_id' => null,
                'target' => NavigationItem::TARGET_BLANK,
                'sort_order' => 20,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = NavigationItem::query()->firstOrFail();

        $this->assertNull($item->page_id);
        $this->assertSame('https://example.com/investors', $item->url);
        $this->assertSame(NavigationItem::TARGET_BLANK, $item->target);
    }

    public function test_the_model_rejects_an_item_with_both_destinations(): void
    {
        $page = Page::factory()->published()->create();

        $this->expectException(ValidationException::class);

        NavigationItem::create([
            'label' => 'Broken',
            'location' => NavigationItem::LOCATION_HEADER,
            'page_id' => $page->getKey(),
            'url' => 'https://example.com',
            'sort_order' => 10,
            'is_active' => true,
            'target' => NavigationItem::TARGET_SELF,
        ]);
    }

    public function test_the_model_rejects_unsafe_external_url_schemes(): void
    {
        $this->expectException(ValidationException::class);

        NavigationItem::create([
            'label' => 'Unsafe',
            'location' => NavigationItem::LOCATION_HEADER,
            'url' => 'javascript:alert(1)',
            'sort_order' => 10,
            'is_active' => true,
            'target' => NavigationItem::TARGET_SELF,
        ]);
    }

    public function test_parent_must_use_the_same_location(): void
    {
        $footerParent = NavigationItem::factory()->footer()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'Wrong location',
                'link_type' => 'page',
                'page_id' => Page::factory()->published()->create()->getKey(),
                'location' => NavigationItem::LOCATION_HEADER,
                'parent_id' => $footerParent->getKey(),
                'target' => NavigationItem::TARGET_SELF,
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['parent_id']);
    }

    public function test_an_item_cannot_be_its_own_parent(): void
    {
        $item = NavigationItem::factory()->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditNavigationItem::class, ['record' => $item->getRouteKey()])
            ->fillForm([
                'parent_id' => $item->getKey(),
            ])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);

        $this->assertNull($item->fresh()->parent_id);
    }

    public function test_circular_parent_relationships_are_rejected(): void
    {
        $root = NavigationItem::factory()->create(['label' => 'Root']);
        $child = NavigationItem::factory()->childOf($root)->create(['label' => 'Child']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditNavigationItem::class, ['record' => $root->getRouteKey()])
            ->fillForm([
                'parent_id' => $child->getKey(),
            ])
            ->call('save')
            ->assertHasFormErrors(['parent_id']);

        $this->assertNull($root->fresh()->parent_id);
    }

    public function test_menus_are_limited_to_two_submenu_levels(): void
    {
        $root = NavigationItem::factory()->create(['label' => 'Root']);
        $child = NavigationItem::factory()->childOf($root)->create(['label' => 'Child']);
        $grandchild = NavigationItem::factory()->childOf($child)->create(['label' => 'Grandchild']);

        $this->assertSame(2, $grandchild->depth());

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'Too deep',
                'link_type' => 'page',
                'page_id' => Page::factory()->published()->create()->getKey(),
                'location' => $grandchild->location,
                'parent_id' => $grandchild->getKey(),
                'target' => NavigationItem::TARGET_SELF,
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['parent_id']);

        $this->assertDatabaseMissing('navigation_items', ['label' => 'Too deep']);
    }

    public function test_editing_preserves_the_selected_destination(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'About Us',
            'slug' => 'about-us',
        ]);

        $internal = NavigationItem::factory()->forPage($page)->create(['label' => 'Old label']);
        $external = NavigationItem::factory()->external('https://example.com/old')->create(['label' => 'Old external']);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(EditNavigationItem::class, ['record' => $internal->getRouteKey()])
            ->fillForm(['label' => 'New label'])
            ->call('save')
            ->assertHasNoFormErrors();

        $internal->refresh();

        $this->assertSame('New label', $internal->label);
        $this->assertSame($page->getKey(), $internal->page_id);
        $this->assertNull($internal->url);

        Livewire::test(EditNavigationItem::class, ['record' => $external->getRouteKey()])
            ->fillForm(['label' => 'New external'])
            ->call('save')
            ->assertHasNoFormErrors();

        $external->refresh();

        $this->assertSame('New external', $external->label);
        $this->assertNull($external->page_id);
        $this->assertSame('https://example.com/old', $external->url);
    }

    public function test_content_manager_can_reorder_items(): void
    {
        $first = NavigationItem::factory()->create(['label' => 'First', 'sort_order' => 10]);
        $second = NavigationItem::factory()->create(['label' => 'Second', 'sort_order' => 20]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ListNavigationItems::class)
            ->call('reorderTable', [$second->getKey(), $first->getKey()])
            ->assertHasNoErrors();

        $this->assertLessThan($first->fresh()->sort_order, $second->fresh()->sort_order);
    }

    public function test_content_manager_can_disable_an_item(): void
    {
        $item = NavigationItem::factory()->create(['is_active' => true]);

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ListNavigationItems::class)
            ->callTableAction('toggleActive', $item)
            ->assertHasNoTableActionErrors();

        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_parent_with_children_must_be_emptied_before_deletion(): void
    {
        $root = NavigationItem::factory()->create();
        $child = NavigationItem::factory()->childOf($root)->create();

        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(ListNavigationItems::class)
            ->callTableAction('delete', $root);

        $this->assertDatabaseHas('navigation_items', ['id' => $root->getKey()]);
        $this->assertDatabaseHas('navigation_items', ['id' => $child->getKey()]);

        Livewire::test(ListNavigationItems::class)
            ->callTableAction('delete', $child);

        // Deleting soft-deletes: the row stays (restorable from the
        // list) but disappears from every normal query.
        $this->assertSoftDeleted('navigation_items', ['id' => $child->getKey()]);
        $this->assertNull(NavigationItem::query()->find($child->getKey()));
    }

    public function test_user_without_permission_cannot_access_navigation_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->get('/admin/navigation')->assertForbidden();
        $this->get('/admin/navigation/create')->assertForbidden();
    }

    public function test_editor_and_viewer_can_read_but_not_change_navigation(): void
    {
        $item = NavigationItem::factory()->create();

        foreach ([Roles::EDITOR, Roles::VIEWER] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->get('/admin/navigation')
                ->assertOk();

            $this->get('/admin/navigation/create')->assertForbidden();
            $this->get('/admin/navigation/'.$item->getKey().'/edit')->assertForbidden();
        }
    }
}
