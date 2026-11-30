<?php

namespace Tests\Feature\Governance;

use App\Filament\Resources\Committees\CommitteeResource;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommitteeTest extends TestCase
{
    use RefreshDatabase;

    public function test_governance_hub_returns_200_with_an_honest_empty_state(): void
    {
        $this->get(route('governance.index'))
            ->assertOk()
            ->assertSee('Corporate Governance')
            ->assertSee('Committees are not published yet');
    }

    public function test_committees_list_returns_200_and_lists_published_committees_only(): void
    {
        $published = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
        ]);

        Committee::factory()->create([
            'name' => 'Draft Committee Nobody Sees',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
        ]);

        $this->get(route('governance.committees'))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee('Draft Committee Nobody Sees');
    }

    public function test_draft_committee_detail_returns_404(): void
    {
        $committee = Committee::factory()->create(['slug' => 'draft-committee']);

        $this->get(route('governance.committees.show', ['slug' => $committee->slug]))
            ->assertNotFound();
    }

    public function test_committee_detail_shows_the_chair_once_and_only_published_members(): void
    {
        $chair = Person::factory()->published()->create([
            'name' => 'Ayesha Rahman',
            'position_title' => 'Chairman',
        ]);

        $member = Person::factory()->published()->create([
            'name' => 'Tanvir Hossain',
            'position_title' => 'Director',
        ]);

        $unpublishedMember = Person::factory()->draft()->create([
            'name' => 'Unpublished Person',
            'position_title' => 'Director',
        ]);

        $committee = Committee::factory()->published()->create([
            'name' => 'Audit Committee',
            'slug' => 'audit-committee',
            'committee_type_id' => CommitteeType::where('slug', 'audit')->firstOrFail()->getKey(),
            'chair_person_id' => $chair->getKey(),
        ]);

        $committee->members()->attach([
            $chair->getKey() => ['role' => 'chair', 'display_order' => 0],
            $member->getKey() => ['role' => 'member', 'display_order' => 1],
            $unpublishedMember->getKey() => ['role' => 'member', 'display_order' => 2],
        ]);

        $response = $this->get(route('governance.committees.show', ['slug' => 'audit-committee']))
            ->assertOk()
            ->assertSee('Audit Committee')
            ->assertSee('Chair of the committee')
            ->assertSee($member->name)
            ->assertDontSee('Unpublished Person');

        // The chair renders once, in the chair section — not again in the
        // members grid.
        $this->assertSame(1, substr_count((string) $response->getContent(), $chair->name));
    }

    public function test_committee_detail_without_a_published_chair_shows_no_chair_section(): void
    {
        $draftChair = Person::factory()->draft()->create([
            'name' => 'Draft Chairperson',
            'position_title' => 'Chairman',
        ]);

        Committee::factory()->published()->create([
            'name' => 'Risk Committee',
            'slug' => 'risk-committee',
            'committee_type_id' => CommitteeType::where('slug', 'investment-risk')->firstOrFail()->getKey(),
            'chair_person_id' => $draftChair->getKey(),
        ]);

        $this->get(route('governance.committees.show', ['slug' => 'risk-committee']))
            ->assertOk()
            ->assertDontSee('Chair of the committee')
            ->assertDontSee('Draft Chairperson');
    }

    public function test_policies_and_compliance_pages_return_200(): void
    {
        $this->get(route('governance.policies'))
            ->assertOk()
            ->assertSee('Policies are not published yet');

        $this->get(route('governance.compliance'))
            ->assertOk()
            ->assertSee('The Corporate Governance Statement is not published yet');
    }

    public function test_navigation_badge_counts_committees_awaiting_approval(): void
    {
        $this->assertNull(CommitteeResource::getNavigationBadge());

        $approver = User::factory()->create();

        Committee::factory()->create(['slug' => 'badge-committee']);
        Committee::factory()->create(['slug' => 'badge-committee-approved', 'approved_by' => $approver->getKey()]);

        $this->assertSame('1', CommitteeResource::getNavigationBadge());
        $this->assertSame('1 committee awaiting approval', CommitteeResource::getNavigationBadgeTooltip());
    }
}
