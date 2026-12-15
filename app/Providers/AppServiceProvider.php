<?php

namespace App\Providers;

use App\Models\Amenity;
use App\Models\CareerContent;
use App\Models\Committee;
use App\Models\CommitteeType;
use App\Models\CompanyProfile;
use App\Models\Enquiry;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\LeadershipGroup;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Office;
use App\Models\Page;
use App\Models\Person;
use App\Models\PopupNotice;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Models\User;
use App\Policies\AmenityPolicy;
use App\Policies\CareerContentPolicy;
use App\Policies\CommitteePolicy;
use App\Policies\CommitteeTypePolicy;
use App\Policies\CompanyProfilePolicy;
use App\Policies\EnquiryPolicy;
use App\Policies\InvestorDocumentPolicy;
use App\Policies\InvestorDocumentTypePolicy;
use App\Policies\JobApplicationPolicy;
use App\Policies\JobPolicy;
use App\Policies\LeadershipGroupPolicy;
use App\Policies\MediaPolicy;
use App\Policies\NavigationItemPolicy;
use App\Policies\OfficePolicy;
use App\Policies\PagePolicy;
use App\Policies\PersonPolicy;
use App\Policies\PopupNoticePolicy;
use App\Policies\ProjectCategoryPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\RedirectPolicy;
use App\Policies\RolePolicy;
use App\Policies\SettingsPolicy;
use App\Policies\UserPolicy;
use App\Support\Blocks\BlockRegistry;
use App\Support\Blocks\Types\AboutEditorialBlock;
use App\Support\Blocks\Types\AboutFeatureListBlock;
use App\Support\Blocks\Types\AboutLeaderMessageBlock;
use App\Support\Blocks\Types\AboutTimelineBlock;
use App\Support\Blocks\Types\AmenitiesBlock;
use App\Support\Blocks\Types\ArchitectureBlock;
use App\Support\Blocks\Types\ButtonBlock;
use App\Support\Blocks\Types\ButtonGroupBlock;
use App\Support\Blocks\Types\ColumnBlock;
use App\Support\Blocks\Types\ColumnsBlock;
use App\Support\Blocks\Types\CompanyIntroBlock;
use App\Support\Blocks\Types\CtaBlock;
use App\Support\Blocks\Types\DividerBlock;
use App\Support\Blocks\Types\DoorsBlock;
use App\Support\Blocks\Types\EditorialBlock;
use App\Support\Blocks\Types\EnquiryFormBlock;
use App\Support\Blocks\Types\FaqBlock;
use App\Support\Blocks\Types\FeatureListBlock;
use App\Support\Blocks\Types\GalleryBlock;
use App\Support\Blocks\Types\GroupBlock;
use App\Support\Blocks\Types\HeadingBlock;
use App\Support\Blocks\Types\HeroBlock;
use App\Support\Blocks\Types\HeroEraBlock;
use App\Support\Blocks\Types\IconBlock;
use App\Support\Blocks\Types\ImageBlock;
use App\Support\Blocks\Types\InteriorBlock;
use App\Support\Blocks\Types\IntroEraBlock;
use App\Support\Blocks\Types\LandmarksBlock;
use App\Support\Blocks\Types\LeaderMessageBlock;
use App\Support\Blocks\Types\LeadershipGridBlock;
use App\Support\Blocks\Types\ListBlock;
use App\Support\Blocks\Types\LocationBlock;
use App\Support\Blocks\Types\MapBlock;
use App\Support\Blocks\Types\MasterPlanBlock;
use App\Support\Blocks\Types\MortgageCalculatorBlock;
use App\Support\Blocks\Types\NoticeBlock;
use App\Support\Blocks\Types\ProjectGridBlock;
use App\Support\Blocks\Types\ProjectMapBlock;
use App\Support\Blocks\Types\PropertySearchBlock;
use App\Support\Blocks\Types\QuoteBlock;
use App\Support\Blocks\Types\QuoteEraBlock;
use App\Support\Blocks\Types\ReasonsBlock;
use App\Support\Blocks\Types\RichTextBlock;
use App\Support\Blocks\Types\SectionBlock;
use App\Support\Blocks\Types\SpacerBlock;
use App\Support\Blocks\Types\StatisticsBlock;
use App\Support\Blocks\Types\TimelineBlock;
use App\Support\Blocks\Types\TrustBlock;
use App\Support\Blocks\Types\VideoBlock;
use App\Support\Settings\MailSettings;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Keep this list explicit: block types are part of the persisted
        // schema contract and must never appear conditionally.
        $this->app->singleton(BlockRegistry::class, fn (): BlockRegistry => new BlockRegistry([
            new HeroBlock,
            new HeroEraBlock,
            new ReasonsBlock,
            new TrustBlock,
            new LandmarksBlock,
            new QuoteEraBlock,
            new LocationBlock,
            new MasterPlanBlock,
            new AmenitiesBlock,
            new InteriorBlock,
            new ArchitectureBlock,
            new IntroEraBlock,
            new AboutEditorialBlock,
            new AboutFeatureListBlock,
            new AboutTimelineBlock,
            new AboutLeaderMessageBlock,
            new RichTextBlock,
            new ProjectGridBlock,
            new StatisticsBlock,
            new CtaBlock,
            new EnquiryFormBlock,
            new GalleryBlock,
            new EditorialBlock,
            new CompanyIntroBlock,
            new FeatureListBlock,
            new LeadershipGridBlock,
            new LeaderMessageBlock,
            new NoticeBlock,
            new HeadingBlock,
            new ButtonBlock,
            new ButtonGroupBlock,
            new ListBlock,
            new QuoteBlock,
            new DividerBlock,
            new SpacerBlock,
            new IconBlock,
            new ImageBlock,
            new VideoBlock,
            new MapBlock,
            new SectionBlock,
            new ColumnsBlock,
            new ColumnBlock,
            new GroupBlock,
            new PropertySearchBlock,
            new MortgageCalculatorBlock,
            new FaqBlock,
            new TimelineBlock,
            new ProjectMapBlock,
            new DoorsBlock,
        ]));
    }

    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(NavigationItem::class, NavigationItemPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectCategory::class, ProjectCategoryPolicy::class);
        Gate::policy(Amenity::class, AmenityPolicy::class);
        Gate::policy(SiteSetting::class, SettingsPolicy::class);
        Gate::policy(Office::class, OfficePolicy::class);
        Gate::policy(CompanyProfile::class, CompanyProfilePolicy::class);
        Gate::policy(Person::class, PersonPolicy::class);
        Gate::policy(InvestorDocument::class, InvestorDocumentPolicy::class);
        Gate::policy(Committee::class, CommitteePolicy::class);
        Gate::policy(CommitteeType::class, CommitteeTypePolicy::class);
        Gate::policy(PopupNotice::class, PopupNoticePolicy::class);
        Gate::policy(InvestorDocumentType::class, InvestorDocumentTypePolicy::class);
        Gate::policy(LeadershipGroup::class, LeadershipGroupPolicy::class);
        Gate::policy(Enquiry::class, EnquiryPolicy::class);
        Gate::policy(Job::class, JobPolicy::class);
        Gate::policy(JobApplication::class, JobApplicationPolicy::class);
        Gate::policy(CareerContent::class, CareerContentPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(Redirect::class, RedirectPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        // Admin-managed mail settings win over the .env mail config.
        // apply() is safe when the settings table does not exist yet
        // (fresh install, migrations running): mail keeps the .env config.
        app(MailSettings::class)->apply();

        FilamentAsset::register([
            Js::make('borak-media-image', resource_path('js/filament/borak-media-image.js'))->module(),
        ], 'borak/cms');
    }
}
