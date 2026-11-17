<?php

namespace Tests\Feature\Navigation;

use App\Filament\Resources\Navigation\Pages\CreateNavigationItem;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class InternalNavigationLinkTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();

        Page::factory()->published()->create(['slug' => 'about-us', 'title' => 'About Us']);
    }

    public function test_a_content_manager_can_create_an_internal_site_path_item(): void
    {
        $this->actingAs($this->userWithRole(Roles::CONTENT_MANAGER));

        Livewire::test(CreateNavigationItem::class)
            ->fillForm([
                'label' => 'Projects',
                'link_type' => 'url',
                'url' => '/projects',
                'location' => NavigationItem::LOCATION_HEADER,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = NavigationItem::query()->where('label', 'Projects')->firstOrFail();

        $this->assertSame('/projects', $item->url);
        $this->assertNull($item->page_id);
        $this->assertTrue($item->isRenderable());
        $this->assertFalse($item->isExternal());
    }

    public function test_internal_site_paths_render_in_the_public_header(): void
    {
        NavigationItem::factory()->external('/projects')->create([
            'label' => 'Projects',
            'sort_order' => 10,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('href="/projects"', $header);
        $this->assertStringContainsString('Projects', $header);
        $this->assertStringNotContainsString('target="_blank"', $header);
    }

    public function test_internal_paths_with_query_strings_render_unchanged(): void
    {
        NavigationItem::factory()->external('/projects?category=residential')->create([
            'label' => 'Residential Projects',
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();

        $this->assertStringContainsString('href="/projects?category=residential"', Str::before($html, '<main'));
    }

    public function test_inactive_internal_items_stay_hidden(): void
    {
        NavigationItem::factory()->external('/projects')->inactive()->create(['label' => 'Hidden Projects']);

        $html = $this->get('/about-us')->assertOk()->getContent();

        $this->assertStringNotContainsString('Hidden Projects', Str::before($html, '<main'));
    }

    public function test_absolute_external_links_keep_working(): void
    {
        NavigationItem::factory()->external('https://example.com/investors')->create([
            'label' => 'Investor Portal',
            'target' => NavigationItem::TARGET_BLANK,
        ]);

        $html = $this->get('/about-us')->assertOk()->getContent();
        $header = Str::before($html, '<main');

        $this->assertStringContainsString('href="https://example.com/investors"', $header);
        $this->assertStringContainsString('target="_blank"', $header);
        $this->assertStringContainsString('rel="noopener noreferrer"', $header);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeUrlProvider(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)'],
            'data scheme' => ['data:text/html,<script>alert(1)</script>'],
            'protocol relative' => ['//evil.example.com/path'],
            'backslash path' => ['/\\evil.example.com'],
            'whitespace' => ['/projects page'],
            'relative without slash' => ['projects'],
            'plain word' => ['not-a-url'],
        ];
    }

    /**
     * @dataProvider unsafeUrlProvider
     */
    #[DataProvider('unsafeUrlProvider')]
    public function test_unsafe_custom_urls_are_rejected(string $url): void
    {
        $this->expectException(ValidationException::class);

        NavigationItem::factory()->external($url)->create(['label' => 'Unsafe']);
    }

    public function test_unsafe_urls_are_not_renderable_even_if_stored_raw(): void
    {
        $item = new NavigationItem([
            'label' => 'Legacy Unsafe',
            'page_id' => null,
            'url' => '//evil.example.com',
            'is_active' => true,
        ]);

        $this->assertFalse($item->isRenderable());
    }

    public function test_root_relative_urls_are_accepted_by_the_model_guard(): void
    {
        $this->assertTrue(NavigationItem::isRootRelativeUrl('/projects'));
        $this->assertTrue(NavigationItem::isRootRelativeUrl('/projects?category=residential'));
        $this->assertTrue(NavigationItem::isRootRelativeUrl('/'));

        $this->assertFalse(NavigationItem::isRootRelativeUrl('projects'));
        $this->assertFalse(NavigationItem::isRootRelativeUrl('//evil.example.com'));
        $this->assertFalse(NavigationItem::isRootRelativeUrl('/ projects'));
        $this->assertFalse(NavigationItem::isRootRelativeUrl('/projects\\path'));
    }
}
