<?php

namespace Tests\Feature\Company;

use App\Enums\PublicationStatus;
use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Models\LeadershipGroup;
use App\Models\Person;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

/**
 * Phase 2 (One status) of the Leadership admin rebuild (audit §5):
 * the Person Edit page shows the same one-status card as Pages, the
 * submit-review policy checks PEOPLE_SUBMIT_REVIEW, a scheduled
 * record can have its schedule cancelled from the Edit page, and the
 * create flow sends Filament's default "Created" toast.
 */
class PersonPhase2OneStatusTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_draft_card_for_editor_without_publish_permission_names_a_publisher_and_offers_submit(): void
    {
        $this->userWithRole(Roles::ADMINISTRATOR, ['name' => 'Rahim Publisher']);
        $editor = $this->userWithRole(Roles::EDITOR);
        $person = Person::factory()->board()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $editor), ENT_QUOTES);

        $this->assertStringContainsString('Only you can see this record.', $html);
        $this->assertStringContainsString('Only Rahim Publisher can publish this record — ask them, or press Submit for review.', $html);
        $this->assertStringContainsString('Submit for review', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*Publish\s*</', $html);
        $this->assertStringNotContainsString('Saved state', $html);
    }

    public function test_draft_card_for_publisher_offers_publish_not_submit(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Only you can see this record.', $html);
        $this->assertMatchesRegularExpression('/>\s*Publish\s*</', $html);
        $this->assertStringNotContainsString('Submit for review', $html);
        $this->assertStringNotContainsString('Saved state', $html);
    }

    public function test_published_card_has_no_button_and_take_down_link(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->published()->create();

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Live since', $html);
        $this->assertStringContainsString('Visitors see this version.', $html);
        $this->assertStringContainsString('Take this record down', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*Publish\s*</', $html);
        $this->assertStringNotContainsString('Saved state', $html);
    }

    public function test_scheduled_card_offers_publish_now_and_cancel_schedule(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        $html = html_entity_decode($this->editPersonHtml($person, $admin), ENT_QUOTES);

        $this->assertStringContainsString('Scheduled to go live on', $html);
        $this->assertStringContainsString('Visitors cannot see it yet.', $html);
        $this->assertMatchesRegularExpression('/>\s*Publish now\s*</', $html);
        $this->assertStringContainsString('Cancel schedule', $html);
    }

    public function test_cancel_schedule_action_returns_a_scheduled_record_to_draft(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);
        $person = Person::factory()->board()->create([
            'publication_status' => PublicationStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])
            ->call('mountAction', 'cancel_schedule')
            ->callMountedAction()
            ->assertHasNoErrors();

        $fresh = $person->fresh();

        $this->assertSame(PublicationStatus::Draft, $fresh->publication_status);
        $this->assertFalse($fresh->isScheduled());
        // The Person saving hook clears published_at for a Draft, so the
        // old scheduled time does not linger on the record.
        $this->assertNull($fresh->published_at);
    }

    public function test_submit_review_requires_submit_permission_not_update(): void
    {
        $person = Person::factory()->create();

        $updater = $this->userWithRole(Roles::VIEWER);
        $updater->givePermissionTo(Permissions::PEOPLE_UPDATE);

        $this->assertFalse(Gate::forUser($updater)->allows('submitReview', $person));

        $updater->givePermissionTo(Permissions::PEOPLE_SUBMIT_REVIEW);

        $this->assertTrue(Gate::forUser($updater)->allows('submitReview', $person));
    }

    public function test_editor_role_still_may_submit_review_after_the_policy_fix(): void
    {
        $editor = $this->userWithRole(Roles::EDITOR);
        $person = Person::factory()->create();

        $this->assertTrue(Gate::forUser($editor)->allows('submitReview', $person));
    }

    public function test_create_sends_the_default_created_notification(): void
    {
        $manager = $this->userWithRole(Roles::CONTENT_MANAGER);

        $this->actingAs($manager);

        Livewire::test(CreatePerson::class)
            ->fillForm([
                'name' => 'Ayesha Rahman',
                'position_title' => 'Chairman',
                'memberships' => [
                    ['leadership_group_id' => LeadershipGroup::board()->getKey(), 'designation' => null, 'display_order' => 0, 'is_primary' => true],
                ],
                'bio' => 'A verified professional biography.',
                'display_order' => 3,
                'publication_status' => PublicationStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Created');

        $this->assertTrue(Person::query()->where('name', 'Ayesha Rahman')->exists());
    }

    private function editPersonHtml(Person $person, mixed $actor): string
    {
        $this->actingAs($actor);

        return Livewire::test(EditPerson::class, ['record' => $person->getRouteKey()])->html();
    }
}
