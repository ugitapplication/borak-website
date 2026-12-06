<?php

namespace Tests\Feature\Publishing;

use App\Enums\GovernanceContentPage;
use App\Enums\PageStatus;
use App\Enums\PublicationEventType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Committees\Pages\EditCommittee;
use App\Filament\Resources\GovernanceContents\Pages\EditGovernanceContent;
use App\Filament\Resources\InvestorDocuments\Pages\EditInvestorDocument;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\LeadershipGroup;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationService;
use App\Support\Revisions\PendingChanges;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * The "Changed" state, end to end, for all six publishable types.
 *
 * Saving a published record must succeed and hold the edits as a
 * pending revision: the record goes Changed, the live row (and the
 * public site) keeps the old content, and a Changed event is recorded.
 * "Publish changes" then applies the pending edits, keeps the original
 * publication date, and records a ChangesPublished event. An edit that
 * no approver has approved stays invisible publicly: the public site
 * shows the old content, and publishing the changes is blocked for a
 * user who can publish but cannot approve.
 */
class ChangedStateTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_saving_a_published_page_holds_the_edit_as_pending_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $page = Page::factory()->published()->create([
            'title' => 'Live Page Title',
            'slug' => 'changed-state-page',
            'content' => '<p>Live body copy.</p>',
            'content_type' => Page::CONTENT_TYPE_HTML,
            'template' => 'default',
        ]);
        $publishedAt = $page->published_at;

        $this->actingAs($manager);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Edited Page Title',
                'slug' => 'changed-state-page',
                'content_type' => Page::CONTENT_TYPE_HTML,
                'content' => '<p>Edited body copy.</p>',
                'status' => PageStatus::Published->value,
                'template' => 'default',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();

        $this->assertSame(PageStatus::Changed, $page->status);
        $this->assertSame('Live Page Title', $page->title);
        $this->assertSame('<p>Live body copy.</p>', $page->content);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $page->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue(PendingChanges::hasPendingChanges($page));
        $this->assertSame('Edited Page Title', PendingChanges::effectiveSnapshot($page)['title'] ?? null);
        $this->assertSame('<p>Edited body copy.</p>', PendingChanges::effectiveSnapshot($page)['content'] ?? null);
        $this->assertSame(PublicationEventType::Changed, $page->publicationEvents()->latest('id')->firstOrFail()->event);

        // The unapproved edit stays invisible publicly.
        $this->get('/changed-state-page')
            ->assertOk()
            ->assertSee('Live body copy.')
            ->assertDontSee('Edited body copy.');

        app(PublicationService::class)->publishChanges($page, $manager);

        $page->refresh();

        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertSame('Edited Page Title', $page->title);
        $this->assertSame('<p>Edited body copy.</p>', $page->content);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $page->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(PublicationEventType::ChangesPublished, $page->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get('/changed-state-page')
            ->assertOk()
            ->assertSee('Edited body copy.')
            ->assertDontSee('Live body copy.');
    }

    public function test_saving_a_published_project_holds_the_edit_as_pending_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $category = ProjectCategory::factory()->create();
        $project = Project::factory()->published()->create([
            'category_id' => $category->getKey(),
            'name' => 'Live Project Name',
            'slug' => 'changed-state-project',
            'short_description' => 'Live short description.',
        ]);
        $publishedAt = $project->published_at;

        $this->actingAs($manager);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm([
                'name' => 'Edited Project Name',
                'short_description' => 'Edited short description.',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $project->refresh();

        $this->assertSame(PublicationStatus::Changed, $project->publication_status);
        $this->assertSame('Live Project Name', $project->name);
        $this->assertSame('Live short description.', $project->short_description);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $project->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue(PendingChanges::hasPendingChanges($project));
        $this->assertSame(
            'Edited Project Name',
            PendingChanges::effectiveSnapshot($project)['fields']['name'] ?? null,
        );
        $this->assertSame(
            'Edited short description.',
            PendingChanges::effectiveSnapshot($project)['fields']['short_description'] ?? null,
        );
        $this->assertSame(PublicationEventType::Changed, $project->publicationEvents()->latest('id')->firstOrFail()->event);

        // The unapproved edit stays invisible publicly.
        $this->get('/projects/changed-state-project')
            ->assertOk()
            ->assertSee('Live Project Name')
            ->assertDontSee('Edited Project Name');

        app(PublicationService::class)->publishChanges($project, $manager);

        $project->refresh();

        $this->assertSame(PublicationStatus::Published, $project->publication_status);
        $this->assertSame('Edited Project Name', $project->name);
        $this->assertSame('Edited short description.', $project->short_description);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $project->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(PublicationEventType::ChangesPublished, $project->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get('/projects/changed-state-project')
            ->assertOk()
            ->assertSee('Edited Project Name')
            ->assertDontSee('Live Project Name');
    }

    public function test_saving_a_published_person_holds_the_edit_as_pending_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $person = Person::factory()->published()->board()->create([
            'name' => 'Live Person Name',
            'position_title' => 'Director',
        ]);
        $publishedAt = $person->published_at;

        $this->actingAs($manager);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->fillForm([
                'name' => 'Edited Person Name',
                'position_title' => 'Managing Director',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $person->refresh();

        $this->assertSame(PublicationStatus::Changed, $person->publication_status);
        $this->assertSame('Live Person Name', $person->name);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $person->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue(PendingChanges::hasPendingChanges($person));
        $this->assertSame(
            'Edited Person Name',
            PendingChanges::effectiveSnapshot($person)['fields']['name'] ?? null,
        );
        $this->assertSame(PublicationEventType::Changed, $person->publicationEvents()->latest('id')->firstOrFail()->event);

        // The unapproved edit stays invisible publicly.
        $this->get(route('company.leadership'))
            ->assertOk()
            ->assertSee('Live Person Name')
            ->assertDontSee('Edited Person Name');

        app(PublicationService::class)->publishChanges($person, $manager);

        $person->refresh();

        $this->assertSame(PublicationStatus::Published, $person->publication_status);
        $this->assertSame('Edited Person Name', $person->name);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $person->published_at->format('Y-m-d H:i:s'));
        $this->assertSame(PublicationEventType::ChangesPublished, $person->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get(route('company.leadership'))
            ->assertOk()
            ->assertSee('Edited Person Name')
            ->assertDontSee('Live Person Name');
    }

    public function test_saving_a_published_committee_holds_the_edit_as_pending_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $chair = Person::factory()->published()->board()->create(['name' => 'Chair Person']);
        $committee = Committee::factory()->published()->create([
            'name' => 'Live Committee Name',
            'slug' => 'changed-state-committee',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);
        $committee->members()->attach($chair->getKey(), ['role' => 'Chairperson', 'display_order' => 0]);
        $publishedAt = $committee->published_at;

        $this->actingAs($manager);

        Livewire::test(EditCommittee::class, ['record' => $committee->getRouteKey()])
            ->fillForm([
                'name' => 'Edited Committee Name',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $committee->refresh();

        $this->assertSame(PublicationStatus::Changed, $committee->publication_status);
        $this->assertSame('Live Committee Name', $committee->name);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $committee->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue(PendingChanges::hasPendingChanges($committee));
        $this->assertSame(
            'Edited Committee Name',
            PendingChanges::effectiveSnapshot($committee)['fields']['name'] ?? null,
        );
        $this->assertFalse($committee->isApproved());
        $this->assertSame(PublicationEventType::Changed, $committee->publicationEvents()->latest('id')->firstOrFail()->event);

        // The unapproved edit stays invisible publicly, and a user who
        // can publish but cannot approve cannot make it live.
        $this->get(route('governance.committees.show', ['slug' => 'changed-state-committee']))
            ->assertOk()
            ->assertSee('Live Committee Name')
            ->assertDontSee('Edited Committee Name');

        $publisher = User::factory()->create();
        $publisher->givePermissionTo([Permissions::COMMITTEES_PUBLISH]);

        try {
            app(PublicationService::class)->publishChanges($committee, $publisher);
            $this->fail('Publishing unapproved committee edits without approval permission should have been blocked.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertSame(PublicationStatus::Changed, $committee->fresh()->publication_status);

        app(PublicationService::class)->publishChanges($committee, $manager);

        $committee->refresh();

        $this->assertSame(PublicationStatus::Published, $committee->publication_status);
        $this->assertSame('Edited Committee Name', $committee->name);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $committee->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue($committee->isApproved());
        $this->assertSame(PublicationEventType::ChangesPublished, $committee->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get(route('governance.committees.show', ['slug' => 'changed-state-committee']))
            ->assertOk()
            ->assertSee('Edited Committee Name')
            ->assertDontSee('Live Committee Name');
    }

    public function test_saving_a_published_investor_document_holds_the_edit_as_pending_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $document = InvestorDocument::factory()->published()->create([
            'title' => 'Live Document Title',
            'year' => 2024,
        ]);
        $publishedAt = $document->published_at;

        $this->actingAs($manager);

        Livewire::test(EditInvestorDocument::class, ['record' => $document->getRouteKey()])
            ->fillForm([
                'title' => 'Edited Document Title',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $document->refresh();

        $this->assertSame(PublicationStatus::Changed, $document->publication_status);
        $this->assertSame('Live Document Title', $document->title);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $document->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue(PendingChanges::hasPendingChanges($document));
        $this->assertSame(
            'Edited Document Title',
            PendingChanges::effectiveSnapshot($document)['fields']['title'] ?? null,
        );
        $this->assertFalse($document->isApproved());
        $this->assertSame(PublicationEventType::Changed, $document->publicationEvents()->latest('id')->firstOrFail()->event);

        // The unapproved edit stays invisible publicly: the document
        // listing still shows the live title, never the pending one.
        $this->assertTrue(
            InvestorDocument::query()->published()->whereKey($document->getKey())->where('title', 'Live Document Title')->exists(),
        );
        $this->assertFalse(
            InvestorDocument::query()->published()->where('title', 'Edited Document Title')->exists(),
        );
        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Live Document Title')
            ->assertDontSee('Edited Document Title');

        // A user who can publish but cannot approve cannot make it live.
        $publisher = User::factory()->create();
        $publisher->givePermissionTo([Permissions::INVESTOR_DOCUMENTS_PUBLISH]);

        try {
            app(PublicationService::class)->publishChanges($document, $publisher);
            $this->fail('Publishing unapproved document edits without approval permission should have been blocked.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertSame(PublicationStatus::Changed, $document->fresh()->publication_status);

        app(PublicationService::class)->publishChanges($document, $manager);

        $document->refresh();

        $this->assertSame(PublicationStatus::Published, $document->publication_status);
        $this->assertSame('Edited Document Title', $document->title);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $document->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue($document->isApproved());
        $this->assertSame(PublicationEventType::ChangesPublished, $document->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get(route('investors.financials'))
            ->assertOk()
            ->assertSee('Edited Document Title')
            ->assertDontSee('Live Document Title');
    }

    public function test_saving_a_published_governance_page_holds_the_edit_as_pending_changes(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);
        $content = GovernanceContent::factory()->published()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'statement' => '<p>Live governance statement.</p>',
        ]);
        $publishedAt = $content->published_at;

        $this->assertTrue($content->isApproved());

        $this->actingAs($manager);

        Livewire::test(EditGovernanceContent::class, ['record' => $content->getKey()])
            ->fillForm([
                'statement' => '<p>Edited governance statement.</p>',
                'publication_status' => PublicationStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $content->refresh();

        $this->assertSame(PublicationStatus::Changed, $content->publication_status);
        $this->assertStringContainsString('Live governance statement.', $content->statement);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $content->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue(PendingChanges::hasPendingChanges($content));
        $this->assertSame(
            '<p>Edited governance statement.</p>',
            PendingChanges::effectiveSnapshot($content)['fields']['statement'] ?? null,
        );
        $this->assertFalse($content->isApproved());
        $this->assertNull($content->approved_by);
        $this->assertNull($content->approved_at);
        $this->assertSame(PublicationEventType::Changed, $content->publicationEvents()->latest('id')->firstOrFail()->event);

        // The unapproved edit stays invisible publicly, and a user who
        // can publish but cannot approve cannot make it live.
        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertSee('Live governance statement.')
            ->assertDontSee('Edited governance statement.');

        $publisher = User::factory()->create();
        $publisher->givePermissionTo([Permissions::GOVERNANCE_CONTENTS_PUBLISH]);

        try {
            app(PublicationService::class)->publishChanges($content, $publisher);
            $this->fail('Publishing unapproved governance edits without approval permission should have been blocked.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertSame(PublicationStatus::Changed, $content->fresh()->publication_status);

        app(PublicationService::class)->publishChanges($content, $manager);

        $content->refresh();

        $this->assertSame(PublicationStatus::Published, $content->publication_status);
        $this->assertStringContainsString('Edited governance statement.', $content->statement);
        $this->assertSame($publishedAt->format('Y-m-d H:i:s'), $content->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue($content->isApproved());
        $this->assertSame(PublicationEventType::ChangesPublished, $content->publicationEvents()->latest('id')->firstOrFail()->event);

        $this->get(route('governance.code-of-conduct'))
            ->assertOk()
            ->assertSee('Edited governance statement.')
            ->assertDontSee('Live governance statement.');
    }
}
