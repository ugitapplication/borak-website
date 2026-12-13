<?php

namespace Tests\Feature\Admin;

use App\Enums\GovernanceContentPage;
use App\Filament\Pages\ManageCompanyProfile;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Amenities\AmenityResource;
use App\Filament\Resources\CareerContents\CareerContentResource;
use App\Filament\Resources\Committees\CommitteeResource;
use App\Filament\Resources\Committees\Pages\CreateCommittee;
use App\Filament\Resources\Committees\Pages\ListCommittees;
use App\Filament\Resources\CommitteeTypes\CommitteeTypeResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\GovernanceContents\GovernanceContentResource;
use App\Filament\Resources\GovernanceContents\Pages\ListGovernanceContents;
use App\Filament\Resources\InvestorDocuments\InvestorDocumentResource;
use App\Filament\Resources\InvestorDocuments\Pages\ListInvestorDocuments;
use App\Filament\Resources\InvestorDocumentTypes\InvestorDocumentTypeResource;
use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Resources\Jobs\JobResource;
use App\Filament\Resources\LeadershipGroups\LeadershipGroupResource;
use App\Filament\Resources\Media\MediaResource;
use App\Filament\Resources\Navigation\NavigationItemResource;
use App\Filament\Resources\Offices\OfficeResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\PopupNotices\PopupNoticeResource;
use App\Filament\Resources\ProjectCategories\ProjectCategoryResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Person;
use App\Support\Roles;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_sidebar_groups_are_ordered_with_settings_advanced_collapsed(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($admin)->get('/admin')->assertOk();

        $groups = Filament::getNavigationGroups();

        $labels = array_map(fn ($group): string => (string) $group->getLabel(), $groups);

        $this->assertSame(['Sales', 'Website', 'Investors & Governance', 'Careers', 'Settings & advanced'], $labels);
        $this->assertTrue($groups[4]->isCollapsed());
        $this->assertFalse($groups[0]->isCollapsed());
    }

    public function test_sidebar_labels_groups_and_sorts(): void
    {
        $expected = [
            EnquiryResource::class => ['Enquiries', 'Sales', 1],
            PageResource::class => ['Pages', 'Website', 1],
            ProjectResource::class => ['Projects', 'Website', 2],
            ManageCompanyProfile::class => ['Company profile', 'Website', 3],
            PersonResource::class => ['Leadership', 'Website', 4],
            NavigationItemResource::class => ['Menus', 'Website', 5],
            MediaResource::class => ['Media Library', 'Website', 6],
            PopupNoticeResource::class => ['Popup Notices', 'Website', 7],
            InvestorDocumentResource::class => ['Documents', 'Investors & Governance', 1],
            CommitteeResource::class => ['Committees', 'Investors & Governance', 2],
            GovernanceContentResource::class => ['Code of Conduct & Compliance', 'Investors & Governance', 3],
            JobResource::class => ['Jobs', 'Careers', 1],
            JobApplicationResource::class => ['Applications', 'Careers', 2],
            CareerContentResource::class => ['Careers page text', 'Careers', 3],
            ManageSettings::class => ['Site settings', 'Settings & advanced', 1],
            OfficeResource::class => ['Offices', 'Settings & advanced', 2],
            ProjectCategoryResource::class => ['Project Categories', 'Settings & advanced', 3],
            AmenityResource::class => ['Amenities', 'Settings & advanced', 4],
            LeadershipGroupResource::class => ['Leadership Groups', 'Settings & advanced', 5],
            RedirectResource::class => ['Redirects', 'Settings & advanced', 6],
            UserResource::class => ['Users', 'Settings & advanced', 7],
            RoleResource::class => ['Roles & Permissions', 'Settings & advanced', 8],
        ];

        foreach ($expected as $class => [$label, $group, $sort]) {
            $this->assertSame($label, (string) $class::getNavigationLabel(), $class);
            $this->assertSame($group, (string) $class::getNavigationGroup(), $class);
            $this->assertSame($sort, $class::getNavigationSort(), $class);
        }
    }

    public function test_type_managers_are_not_registered_in_navigation(): void
    {
        $this->assertFalse(InvestorDocumentTypeResource::shouldRegisterNavigation());
        $this->assertFalse(CommitteeTypeResource::shouldRegisterNavigation());
    }

    public function test_rendered_sidebar_matches_the_proposed_shape(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($admin)->get('/admin')->assertOk();

        $labels = [];

        foreach (Filament::getNavigation() as $group) {
            foreach ($group->getItems() as $item) {
                $labels[] = (string) $item->getLabel();
            }
        }

        $this->assertSame([
            'Dashboard',
            'Enquiries',
            'Pages',
            'Projects',
            'Company profile',
            'Leadership',
            'Menus',
            'Media Library',
            'Popup Notices',
            'Documents',
            'Committees',
            'Code of Conduct & Compliance',
            'Jobs',
            'Applications',
            'Careers page text',
            'Site settings',
            'Offices',
            'Project Categories',
            'Amenities',
            'Leadership Groups',
            'Redirects',
            'Users',
            'Roles & Permissions',
        ], $labels);
    }

    public function test_manage_types_buttons_link_to_the_hidden_type_managers(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($admin);

        Livewire::test(ListInvestorDocuments::class)
            ->assertActionVisible('manageTypes')
            ->assertActionHasUrl('manageTypes', InvestorDocumentTypeResource::getUrl('index'));

        Livewire::test(ListCommittees::class)
            ->assertActionVisible('manageTypes')
            ->assertActionHasUrl('manageTypes', CommitteeTypeResource::getUrl('index'));
    }

    public function test_governance_list_has_no_delete_action_and_signposts_documents(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $type = InvestorDocumentType::query()->where('slug', 'code-of-conduct')->firstOrFail();

        $document = InvestorDocument::factory()->create([
            'title' => 'Code of Conduct 2024',
            'type_id' => $type->getKey(),
        ]);

        $conduct = GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::CodeOfConduct,
            'document_id' => $document->getKey(),
        ]);

        $compliance = GovernanceContent::factory()->create([
            'page' => GovernanceContentPage::Compliance,
        ]);

        $this->actingAs($admin);

        $expectedUrl = InvestorDocumentResource::getUrl('index', [
            'filters' => ['type_id' => ['value' => $type->getKey()]],
        ]);

        Livewire::test(ListGovernanceContents::class)
            ->assertSee('Page text visitors read')
            ->assertSee('Downloadable document: managed in Documents')
            ->assertSee('No document attached')
            ->assertSee('View documents')
            ->assertTableActionDoesNotExist('delete')
            ->assertTableActionHasUrl('view_documents', $expectedUrl, $conduct);
    }

    public function test_committee_create_shows_notice_when_no_published_board_members_exist(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->assertSee('No published board members yet')
            ->assertSee('Add them under Leadership')
            ->assertSee('Headings (optional)');
    }

    public function test_committee_create_shows_chair_and_members_when_board_members_exist(): void
    {
        $admin = $this->userWithRole(Roles::SUPER_ADMIN);

        Person::factory()->published()->board()->create(['name' => 'Chair Person']);

        $this->actingAs($admin);

        Livewire::test(CreateCommittee::class)
            ->assertDontSee('No published board members yet')
            ->assertSee('Chair')
            ->assertSee('Members')
            ->assertSee('Headings (optional)');
    }
}
