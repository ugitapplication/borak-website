<?php

namespace Tests\Feature\Revisions;

use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Support\Reviews\ReviewIntegrity;
use App\Support\Reviews\ReviewService;
use App\Support\Revisions\ContentRevisionRecorder;
use App\Support\Revisions\ContentRevisionRestorer;
use App\Support\Revisions\RevisionComparer;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class RevisionHistoryTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccessControl();
    }

    public function test_creating_a_page_records_initial_numbered_revision(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $this->actingAs($actor);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'About',
                'slug' => 'about',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Hello world</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where('slug', 'about')->firstOrFail();
        $revisions = $page->revisions()->orderBy('revision_number')->get();

        $this->assertCount(1, $revisions);
        $this->assertSame(1, $revisions->first()->revision_number);
        $this->assertSame($actor->id, $revisions->first()->author_id);
        $this->assertSame(ContentRevision::ORIGIN_CREATE, $revisions->first()->origin);
        $this->assertNotEmpty($revisions->first()->fingerprint);
        $this->assertSame('page', $revisions->first()->snapshot['kind'] ?? null);
        $this->assertSame('<p>Hello world</p>', $revisions->first()->snapshot['content'] ?? null);
    }

    public function test_unchanged_save_does_not_create_a_new_revision(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'Draft',
            'slug' => 'draft',
            'content' => '<p>Body</p>',
            'template' => 'default',
            'updated_by' => $actor->id,
        ]);

        // Seed baseline revision as the app would.
        app(ContentRevisionRecorder::class)->record($page, $actor, 'Baseline', ContentRevision::ORIGIN_CREATE);

        $this->actingAs($actor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Draft',
                'slug' => 'draft',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(1, $page->fresh()->revisions()->count());
    }

    public function test_meaningful_page_edit_creates_incremental_revision(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'Draft',
            'slug' => 'draft',
            'content' => '<p>One</p>',
        ]);

        app(ContentRevisionRecorder::class)->record($page, $actor, 'Initial', ContentRevision::ORIGIN_CREATE);

        $this->actingAs($actor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Draft Updated',
                'slug' => 'draft',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Two</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $revisions = $page->fresh()->revisions()->orderBy('revision_number')->get();

        $this->assertCount(2, $revisions);
        $this->assertSame([1, 2], $revisions->pluck('revision_number')->all());
        $this->assertSame('Draft Updated', $revisions->last()->snapshot['title']);
        $this->assertSame('<p>Two</p>', $revisions->last()->snapshot['content']);
        $this->assertSame(ContentRevision::ORIGIN_SAVE, $revisions->last()->origin);
    }

    public function test_rich_editor_content_is_stored_dehydrated_as_html(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'Rich',
            'slug' => 'rich',
            'content' => '<p>Seed</p>',
        ]);

        $this->actingAs($actor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Rich',
                'slug' => 'rich',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p><strong>Bold</strong> text</p>',
                'status' => PageStatus::Draft->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $revision = $page->fresh()->revisions()->latest('revision_number')->firstOrFail();

        $this->assertIsString($revision->snapshot['content']);
        $this->assertStringContainsString('<strong>Bold</strong>', $revision->snapshot['content']);
        $this->assertIsNotArray($revision->snapshot['content']);
    }

    public function test_project_save_records_revision_with_core_fields(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();
        $this->actingAs($actor);

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Harbor',
                'slug' => 'harbor',
                'category_id' => $category->id,
                'short_description' => 'A place by the sea.',
                'publication_status' => PublicationStatus::Draft->value,
                'project_status' => ProjectStatus::Upcoming->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('slug', 'harbor')->firstOrFail();
        $revision = $project->revisions()->firstOrFail();

        $this->assertSame('project', $revision->snapshot['kind']);
        $this->assertSame('Harbor', $revision->snapshot['fields']['name']);
        $this->assertSame('A place by the sea.', $revision->snapshot['fields']['short_description']);
        $this->assertArrayHasKey('seo', $revision->snapshot);
        $this->assertArrayHasKey('media', $revision->snapshot);
    }

    public function test_comparison_detects_field_changes(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'One',
            'slug' => 'one',
            'content' => '<p>A</p>',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $r1 = $recorder->record($page, $actor, 'v1', ContentRevision::ORIGIN_CREATE);
        $page->forceFill(['title' => 'Two', 'content' => '<p>B</p>'])->save();
        $r2 = $recorder->record($page, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        $diff = app(RevisionComparer::class)->compare($r1, $r2);
        $labels = collect($diff['fields'])->pluck('label')->all();

        $this->assertContains('Title', $labels);
        $this->assertContains('Content', $labels);
    }

    public function test_restore_creates_a_new_revision_and_restores_content(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create([
            'title' => 'Original',
            'slug' => 'original',
            'content' => '<p>Original body</p>',
            'meta_title' => 'Meta 1',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $r1 = $recorder->record($page, $actor, 'v1', ContentRevision::ORIGIN_CREATE);

        $page->forceFill(['title' => 'Changed', 'content' => '<p>Changed body</p>', 'meta_title' => 'Meta 2'])->save();
        $recorder->record($page, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        $this->assertSame(2, $page->fresh()->revisions()->count());

        app(ContentRevisionRestorer::class)->restore($r1, $actor);

        $page->refresh();
        $this->assertSame('Original', $page->title);
        $this->assertSame('<p>Original body</p>', $page->content);
        $this->assertSame('Meta 1', $page->meta_title);

        $latest = $page->revisions()->latest('revision_number')->firstOrFail();
        $this->assertSame(3, $latest->revision_number);
        $this->assertSame(ContentRevision::ORIGIN_RESTORE, $latest->origin);
        $this->assertSame($r1->fingerprint, $latest->fingerprint);
    }

    public function test_revisions_are_immutable_records(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Immut', 'slug' => 'immut', 'content' => '<p>x</p>']);
        $revision = app(ContentRevisionRecorder::class)->record($page, $actor, 'v1', ContentRevision::ORIGIN_CREATE);

        $this->assertNull($revision->getUpdatedAtColumn());
        $this->assertSame(1, $page->revisions()->count());

        // Application never updates/deletes revision rows; model exposes no
        // updated_at and restore/edits only append.
        $page->forceFill(['title' => 'Immut 2'])->save();
        app(ContentRevisionRecorder::class)->record($page, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        $this->assertSame('Immut', $revision->fresh()->snapshot['title']);
        $this->assertSame(2, $page->revisions()->count());
    }

    public function test_restore_into_published_page_with_unapproved_content_is_blocked(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Unpub', 'slug' => 'unpub-restore', 'content' => '<p>A</p>', 'template' => 'default']);
        $r1 = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        // r1 submitted but never approved.
        // Change to B (rev2), approve rev2.
        $page->forceFill(['content' => '<p>B</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // Publish page, then try restoring unapproved r1 -> blocked.
        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Unpub',
                'slug' => 'unpub-restore',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>B</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $beforeRevisions = $page->revisions()->count();
        $contentBefore = $page->content;

        // Restorer must roll back the whole restore and leave the
        // published content unchanged.
        try {
            app(ContentRevisionRestorer::class)->restore($r1, $author);
            $this->fail('Restoring unapproved content into a published page should be rejected.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        $this->assertSame($contentBefore, $page->fresh()->content);
        $this->assertSame($beforeRevisions, $page->revisions()->count());
        $this->assertSame(PageStatus::Published, $page->fresh()->status);
    }

    public function test_restore_of_exact_approved_content_into_published_page_succeeds(): void
    {
        $author = $this->userWithRole(Roles::EDITOR);
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->create(['title' => 'Rest', 'slug' => 'rest-pub', 'content' => '<p>Body</p>', 'template' => 'default']);
        $r1 = app(ContentRevisionRecorder::class)->record($page, $author, 'v1', ContentRevision::ORIGIN_CREATE);
        app(ReviewService::class)->submit($page, $author);
        app(ReviewService::class)->approve($page, $manager);

        // Publish approved content.
        $this->actingAs($manager);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Rest',
                'slug' => 'rest-pub',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Body</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // Change content (unapproved).
        $page->forceFill(['content' => '<p>Changed</p>'])->save();
        app(ContentRevisionRecorder::class)->record($page, $author, 'v2', ContentRevision::ORIGIN_SAVE);

        // Restore exact approved revision r1 -> allowed even though page stays published.
        app(ContentRevisionRestorer::class)->restore($r1, $author);
        $page->refresh();

        $this->assertSame('<p>Body</p>', $page->content);
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertTrue(app(ReviewIntegrity::class)->currentMatchesApproval($page->fresh()));
    }

    public function test_restoring_a_homepage_revision_preserves_publication_state(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $home = Page::factory()->published()->create([
            'title' => 'Home Restore',
            'slug' => 'home',
            'content' => '<p>Home A</p>',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $r1 = $recorder->record($home, $actor, 'v1', ContentRevision::ORIGIN_CREATE);

        $home->forceFill(['content' => '<p>Home B</p>'])->save();
        $recorder->record($home, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        app(ContentRevisionRestorer::class)->restore($r1, $actor);

        $home->refresh();
        $this->assertSame('<p>Home A</p>', $home->content);
        $this->assertSame(PageStatus::Published, $home->status);
        $this->assertSame('home', $home->slug);
        $this->assertSame(
            ContentRevision::ORIGIN_RESTORE,
            $home->revisions()->latest('revision_number')->firstOrFail()->origin,
        );
    }

    public function test_restoring_an_older_slug_never_moves_the_homepage_identity(): void
    {
        $actor = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create([
            'title' => 'Legacy Landing',
            'slug' => 'legacy-landing',
            'content' => '<p>Legacy A</p>',
        ]);

        $recorder = app(ContentRevisionRecorder::class);
        $r1 = $recorder->record($page, $actor, 'v1', ContentRevision::ORIGIN_CREATE);

        $page->forceFill(['slug' => 'home', 'content' => '<p>Legacy B</p>'])->save();
        $recorder->record($page, $actor, 'v2', ContentRevision::ORIGIN_SAVE);

        app(ContentRevisionRestorer::class)->restore($r1, $actor);

        $page->refresh();
        $this->assertSame('home', $page->slug);
        $this->assertSame('<p>Legacy A</p>', $page->content);
        $this->assertSame(PageStatus::Published, $page->status);
    }
}
