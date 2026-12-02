<?php

namespace Tests\Feature\Access;

use App\Models\Amenity;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\CompanyProfile;
use App\Models\Enquiry;
use App\Models\GovernanceContent;
use App\Models\InvestorDocument;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Office;
use App\Models\Page;
use App\Models\Person;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Models\User;
use App\Policies\AmenityPolicy;
use App\Policies\CommitteePolicy;
use App\Policies\CommitteeTypePolicy;
use App\Policies\CompanyProfilePolicy;
use App\Policies\EnquiryPolicy;
use App\Policies\GovernanceContentPolicy;
use App\Policies\InvestorDocumentPolicy;
use App\Policies\LeadershipGroupPolicy;
use App\Policies\MediaPolicy;
use App\Policies\NavigationItemPolicy;
use App\Policies\OfficePolicy;
use App\Policies\PagePolicy;
use App\Policies\PersonPolicy;
use App\Policies\ProjectCategoryPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\RedirectPolicy;
use App\Policies\RolePolicy;
use App\Policies\SettingsPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PolicyRegistrationTest extends TestCase
{
    public function test_all_policies_are_registered_explicitly(): void
    {
        // Every policy must be registered explicitly in
        // AppServiceProvider. Relying on naming-convention discovery
        // hides a missing registration until the first authorization
        // check — four policies (GovernanceContent, Media, Redirect,
        // User) were missing exactly that way.
        $expected = [
            Role::class => RolePolicy::class,
            Page::class => PagePolicy::class,
            NavigationItem::class => NavigationItemPolicy::class,
            Project::class => ProjectPolicy::class,
            ProjectCategory::class => ProjectCategoryPolicy::class,
            Amenity::class => AmenityPolicy::class,
            SiteSetting::class => SettingsPolicy::class,
            Office::class => OfficePolicy::class,
            CompanyProfile::class => CompanyProfilePolicy::class,
            Person::class => PersonPolicy::class,
            InvestorDocument::class => InvestorDocumentPolicy::class,
            Committee::class => CommitteePolicy::class,
            CommitteeType::class => CommitteeTypePolicy::class,
            LeadershipGroup::class => LeadershipGroupPolicy::class,
            Enquiry::class => EnquiryPolicy::class,
            GovernanceContent::class => GovernanceContentPolicy::class,
            Media::class => MediaPolicy::class,
            Redirect::class => RedirectPolicy::class,
            User::class => UserPolicy::class,
        ];

        $this->assertCount(19, $expected);

        // Gate::policies() returns only explicitly registered policies,
        // so this pins the registration itself, not the framework's
        // naming-convention fallback.
        $registered = Gate::policies();

        foreach ($expected as $model => $policy) {
            $this->assertArrayHasKey($model, $registered, "No policy registered for {$model}");
            $this->assertSame($policy, $registered[$model]);
        }
    }
}
