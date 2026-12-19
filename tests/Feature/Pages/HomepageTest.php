<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\Project;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_published_home_page_is_served_at_the_site_root(): void
    {
        Page::factory()->published()->create([
            'title' => 'Welcome to BORAK',
            'slug' => 'home',
            'excerpt' => 'A short homepage summary.',
            'content' => '<p>Homepage body copy.</p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Welcome to BORAK</title>', false)
            ->assertSee('Homepage body copy.')
            ->assertSee('A short homepage summary.')
            ->assertSee('page--home', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    }

    public function test_homepage_content_still_passes_through_the_sanitizer(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home',
            'content' => '<p>Safe content.</p><script>alert(1)</script><p><a href="javascript:alert(1)">Bad link</a></p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Safe content.')
            // The layout legitimately ships <script> tags (loader, Vite),
            // so the needle is the malicious payload, not the tag itself.
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('javascript:', false);
    }

    public function test_custom_canonical_url_is_preserved_for_the_homepage(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home',
            'content' => '<p>Homepage.</p>',
            'canonical_url' => 'https://example.com/home-canonical',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://example.com/home-canonical">', false);
    }

    public function test_home_slug_is_not_publicly_served_at_slash_home(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home',
            'content' => '<p>Homepage.</p>',
        ]);

        $this->get('/home')->assertNotFound();
    }

    public function test_a_controlled_fallback_is_shown_when_no_home_page_is_published(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(config('site.name'))
            ->assertDontSee('Homepage content will appear here once it is published.')
            ->assertDontSee('Laravel')
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    }

    public function test_a_draft_home_page_is_not_served_publicly(): void
    {
        Page::factory()->create([
            'slug' => 'home',
            'content' => '<p>Secret homepage.</p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Secret homepage.')
            ->assertDontSee('Homepage content will appear here once it is published.');
    }

    public function test_authorized_user_can_preview_a_draft_home_page(): void
    {
        $page = Page::factory()->create([
            'title' => 'Draft Home',
            'slug' => 'home',
            'content' => '<p>Draft homepage body.</p>',
        ]);

        $this->actingAs($this->userWithRole(Roles::EDITOR))
            ->get(route('admin.pages.preview', $page))
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Draft preview');

        $this->actingAs($this->userWithRole(Roles::EDITOR))
            ->get(route('admin.pages.preview', $page).'?embed=1')
            ->assertOk()
            ->assertSee('Draft homepage body.')
            ->assertSee('page--home', false);
    }

    public function test_homepage_identity_uses_the_configured_slug(): void
    {
        $home = Page::factory()->create(['slug' => 'home']);
        $other = Page::factory()->create(['slug' => 'about-borak']);

        $this->assertTrue($home->isHomepage());
        $this->assertFalse($other->isHomepage());
        $this->assertSame($home->getKey(), Page::query()->homepage()->value('id'));
        $this->assertSame(url('/'), $home->publicUrl());
        $this->assertSame('pages.templates.home', $home->templateView());
    }

    public function test_homepage_cannot_be_deleted_or_force_deleted(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $home = Page::factory()->create(['slug' => 'home']);
        $other = Page::factory()->create(['slug' => 'about-borak']);

        $this->assertFalse(Gate::forUser($manager)->allows('delete', $home));
        $this->assertFalse(Gate::forUser($manager)->allows('forceDelete', $home));
        $this->assertTrue(Gate::forUser($manager)->allows('delete', $other));
    }

    public function test_homepage_delete_action_is_hidden_in_the_page_list(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $home = Page::factory()->create(['slug' => 'home']);
        $other = Page::factory()->create(['slug' => 'about-borak']);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->assertTableActionHidden('delete', $home)
            ->assertTableActionVisible('delete', $other);
    }

    public function test_homepage_slug_is_read_only_and_cannot_be_changed_server_side(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $home = Page::factory()->create([
            'title' => 'Homepage',
            'slug' => 'home',
            'content' => '<p>Homepage body.</p>',
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->assertFormFieldDisabled('slug')
            ->assertFormFieldHidden('template')
            ->fillForm([
                'title' => 'Homepage',
                'slug' => 'relocated-home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Homepage body.</p>',
                'status' => PageStatus::Draft->value,
            ])
            ->call('save')
            ->assertHasFormErrors(['slug']);

        $this->assertSame('home', $home->fresh()->slug);
    }

    public function test_editor_without_publish_permission_cannot_create_a_homepage(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Homepage',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Homepage body.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertDatabaseMissing('pages', ['slug' => 'home']);
    }

    public function test_editor_without_publish_permission_cannot_claim_the_homepage_slug(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $page = Page::factory()->create([
            'title' => 'About',
            'slug' => 'about-borak',
            'content' => '<p>About.</p>',
        ]);

        $this->actingAs($editor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'About',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>About.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasFormErrors(['slug']);

        $this->assertSame('about-borak', $page->fresh()->slug);
    }

    public function test_content_manager_can_create_the_homepage(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Homepage',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Homepage body.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pages', ['slug' => 'home', 'title' => 'Homepage']);
    }

    public function test_create_homepage_entry_point_prefills_the_identity_and_blocks_mode(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::withQueryParams(['homepage' => 1])
            ->test(CreatePage::class)
            ->assertSet('data.slug', 'home')
            ->assertSet('data.content_type', Page::CONTENT_TYPE_BLOCKS)
            ->assertFormFieldHidden('template');
    }

    public function test_editor_cannot_open_the_create_homepage_entry_point(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($editor)
            ->get('/admin/pages/create?homepage=1')
            ->assertForbidden();
    }

    public function test_duplicate_homepage_is_rejected_with_a_friendly_message(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        Page::factory()->create(['slug' => 'home'])->delete();

        $this->actingAs($manager);

        $component = Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Homepage',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Homepage body.</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        // The form-level unique rule catches both live and soft-deleted rows
        // that still occupy the unique slug; the server-side identity guard
        // remains as the race/backstop check. Either way the author receives
        // a validation message, never a raw database error.
        $this->assertStringContainsString(
            'already',
            strtolower((string) $component->errors()->first('data.slug')),
        );
        $this->assertSame(0, Page::query()->where('slug', 'home')->count());
    }

    public function test_pages_list_offers_create_homepage_only_to_publish_capable_users(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $editor = $this->userWithRole(Roles::EDITOR);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->assertActionVisible('homepage');

        $this->actingAs($editor);

        Livewire::test(ListPages::class)
            ->assertActionHidden('homepage');
    }

    public function test_pages_list_links_to_the_existing_homepage(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $home = Page::factory()->create(['slug' => 'home']);

        $this->actingAs($manager);

        Livewire::test(ListPages::class)
            ->assertActionVisible('homepage')
            ->assertActionHasUrl('homepage', route('filament.admin.resources.pages.edit', ['record' => $home]));
    }

    public function test_blocks_homepage_renders_in_fixed_section_order_without_the_article_or_featured_strip(): void
    {
        $this->makeHomepage([
            ['hero', $this->heroConfig('Homepage Hero Heading')],
            ['statistics', ['items' => [['label' => 'Homepage Stat', 'value' => '12', 'description' => null]]]],
            ['cta', $this->ctaConfig('Homepage CTA Marker')],
        ]);

        Project::factory()->published()->create([
            'name' => 'Legacy Featured Home Project',
            'is_featured' => true,
        ]);

        $response = $this->get('/')->assertOk();

        // The hero headline is split across two lines in the markup, so
        // its text is asserted as rendered text while the block order is
        // asserted on the raw response. The fixed sections (hero, then
        // contact CTA) render in registry order; the statistics block is
        // not a fixed section, so it appends after them even though the
        // editor placed it between them.
        $response->assertSeeText('Homepage Hero Heading');
        $response->assertSeeInOrder(['Hero Heading', 'Homepage CTA Marker', 'Homepage Stat']);
        $response->assertSee('page--home', false);
        $response->assertDontSee('page__header', false);
        $response->assertDontSee('page__excerpt', false);
        $response->assertDontSee('Featured projects');
        $response->assertDontSee('Legacy Featured Home Project');

        $this->assertSame(1, substr_count((string) $response->getContent(), '<h1'));
    }

    public function test_blocks_homepage_skips_disabled_unknown_and_invalid_blocks(): void
    {
        $this->makeHomepage([
            ['cta', $this->ctaConfig('Visible Homepage CTA')],
            ['cta', $this->ctaConfig('Disabled Homepage CTA'), false],
            ['does_not_exist', ['heading' => 'Unknown Homepage Block']],
            ['cta', [
                'heading' => 'Invalid Homepage CTA',
                'description' => null,
                'button_label' => 'Go',
                'button_url' => 'javascript:alert(1)',
            ]],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSeeText('Visible Homepage CTA');
        $response->assertDontSeeText('Disabled Homepage CTA');
        $response->assertDontSeeText('Unknown Homepage Block');
        $response->assertDontSeeText('Invalid Homepage CTA');
        $this->assertStringNotContainsString('javascript:alert(1)', (string) $response->getContent());
    }

    public function test_blocks_homepage_with_only_disabled_blocks_shows_a_controlled_message(): void
    {
        $this->makeHomepage([
            ['cta', $this->ctaConfig('Hidden Homepage CTA'), false],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('page--home', false)
            ->assertSee('Homepage content is currently unavailable.')
            ->assertDontSeeText('Hidden Homepage CTA');
    }

    public function test_blocks_homepage_project_grid_only_shows_published_projects(): void
    {
        $published = Project::factory()->published()->create(['name' => 'Published Grid Home']);
        $draft = Project::factory()->create(['name' => 'Draft Grid Home']);

        $this->makeHomepage([
            ['project_grid', [
                'project_ids' => [$published->getKey(), $draft->getKey()],
                'columns' => 3,
                'limit' => 6,
                'show_excerpt' => false,
            ]],
            ['cta', $this->ctaConfig('Surviving Home CTA')],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSeeText('Published Grid Home');
        $response->assertDontSeeText('Draft Grid Home');
        $response->assertSeeText('Surviving Home CTA');
    }

    public function test_blocks_homepage_with_no_renderable_projects_keeps_the_rest_of_the_page_intact(): void
    {
        $draft = Project::factory()->create(['name' => 'Draft Only Grid Home']);

        $this->makeHomepage([
            ['project_grid', [
                'project_ids' => [$draft->getKey()],
                'columns' => 3,
                'limit' => 6,
                'show_excerpt' => false,
            ]],
            ['cta', $this->ctaConfig('Still Rendered Home CTA')],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Still Rendered Home CTA')
            ->assertDontSeeText('Draft Only Grid Home');
    }

    public function test_blocks_homepage_fails_closed_when_hero_media_is_not_public(): void
    {
        $privateMedia = Media::factory()->create();

        $this->makeHomepage([
            ['hero', array_merge($this->heroConfig('Private Hero Heading'), [
                'background_media_id' => $privateMedia->getKey(),
            ])],
            ['cta', $this->ctaConfig('After Hero CTA')],
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertDontSeeText('Private Hero Heading');
        $response->assertSeeText('After Hero CTA');
        $this->assertStringNotContainsString('/media/'.$privateMedia->getKey().'/file', (string) $response->getContent());
    }

    public function test_html_homepage_keeps_the_legacy_article_and_featured_strip(): void
    {
        Page::factory()->published()->create([
            'title' => 'Legacy Home',
            'slug' => 'home',
            'excerpt' => 'Legacy home excerpt.',
            'content' => '<p>Legacy home body.</p>',
        ]);

        Project::factory()->published()->create([
            'name' => 'Legacy Home Featured Project',
            'is_featured' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('page__header', false)
            ->assertSeeText('Legacy home excerpt.')
            ->assertSeeText('Legacy home body.')
            ->assertSee('Featured projects')
            ->assertSeeText('Legacy Home Featured Project');
    }

    public function test_a_published_blocks_homepage_cannot_disable_every_block(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->makeHomepage([
            ['cta', $this->ctaConfig('Visible Home CTA')],
        ]);

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => Page::query()->homepage()->value('id')])
            ->fillForm([
                'title' => 'Homepage',
                'slug' => 'home',
                'content_type' => Page::CONTENT_TYPE_BLOCKS,
                'status' => PageStatus::Published->value,
                'blocks' => [
                    [
                        'type' => 'cta',
                        'data' => [
                            '_key' => (string) Str::uuid(),
                            '_label' => null,
                            '_enabled' => false,
                            'heading' => 'Hidden Home CTA',
                            'description' => null,
                            'button_label' => 'Go',
                            'button_url' => '/contact',
                        ],
                    ],
                ],
            ])
            ->call('save')
            ->assertHasFormErrors(['blocks']);

        $this->assertSame(
            1,
            PageBlock::query()->where('page_id', Page::query()->homepage()->value('id'))->where('is_enabled', true)->count(),
        );
    }

    /**
     * @param  array<int, array{0: string, 1: array<string, mixed>, 2?: bool}>  $blockConfigs
     */
    private function makeHomepage(array $blockConfigs): Page
    {
        $page = Page::factory()->published()->create([
            'title' => 'Homepage',
            'slug' => 'home',
            'excerpt' => 'Homepage excerpt.',
            'content_type' => Page::CONTENT_TYPE_BLOCKS,
            'content' => null,
        ]);

        foreach (array_values($blockConfigs) as $index => $blockConfig) {
            [$type, $config] = $blockConfig;

            PageBlock::query()->create([
                'page_id' => $page->getKey(),
                'block_type' => $type,
                'sort_order' => $index,
                'schema_version' => 1,
                'config' => $config,
                'is_enabled' => $blockConfig[2] ?? true,
            ]);
        }

        return $page->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function heroConfig(string $heading): array
    {
        return [
            'eyebrow' => null,
            'heading' => $heading,
            'description' => null,
            'background_media_id' => null,
            'cta_label' => null,
            'cta_url' => null,
            'align' => 'left',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ctaConfig(string $heading): array
    {
        return [
            'heading' => $heading,
            'description' => null,
            'button_label' => 'Go',
            'button_url' => '/contact',
        ];
    }
}
