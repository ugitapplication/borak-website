<?php

namespace App\Support;

final class Permissions
{
    public const USERS_VIEW = 'users.view';

    public const USERS_CREATE = 'users.create';

    public const USERS_UPDATE = 'users.update';

    public const USERS_DELETE = 'users.delete';

    public const USERS_ACTIVATE = 'users.activate';

    public const USERS_DEACTIVATE = 'users.deactivate';

    public const ROLES_VIEW = 'roles.view';

    public const ROLES_CREATE = 'roles.create';

    public const ROLES_UPDATE = 'roles.update';

    public const ROLES_DELETE = 'roles.delete';

    public const ROLES_MANAGE = 'roles.manage';

    public const PAGES_VIEW = 'pages.view';

    public const PAGES_CREATE = 'pages.create';

    public const PAGES_UPDATE = 'pages.update';

    public const PAGES_DELETE = 'pages.delete';

    public const PAGES_PUBLISH = 'pages.publish';

    public const PAGES_SUBMIT_REVIEW = 'pages.submit_review';

    public const PAGES_APPROVE = 'pages.approve';

    public const PAGES_REJECT_REVIEW = 'pages.reject_review';

    /**
     * Phase 3: gates the `html` block and any raw-HTML / custom-CSS
     * capability in the merged visual editor. Never granted to editors;
     * an author without it cannot save a document containing such blocks.
     */
    public const PAGES_USE_CUSTOM_HTML = 'pages.use_custom_html';

    /**
     * Phase 3: restores a historical content revision from the visual
     * editor API (the Filament history page already restores via the
     * same ContentRevisionRestorer).
     */
    public const REVISIONS_RESTORE = 'revisions.restore';

    public const MEDIA_VIEW = 'media.view';

    public const MEDIA_UPLOAD = 'media.upload';

    public const MEDIA_UPDATE = 'media.update';

    public const MEDIA_DELETE = 'media.delete';

    public const NAVIGATION_VIEW = 'navigation.view';

    public const NAVIGATION_CREATE = 'navigation.create';

    public const NAVIGATION_UPDATE = 'navigation.update';

    public const NAVIGATION_DELETE = 'navigation.delete';

    public const PROJECTS_VIEW = 'projects.view';

    public const PROJECTS_CREATE = 'projects.create';

    public const PROJECTS_UPDATE = 'projects.update';

    public const PROJECTS_DELETE = 'projects.delete';

    public const PROJECTS_PUBLISH = 'projects.publish';

    public const PROJECTS_SUBMIT_REVIEW = 'projects.submit_review';

    public const PROJECTS_APPROVE = 'projects.approve';

    public const PROJECTS_REJECT_REVIEW = 'projects.reject_review';

    public const PROJECT_CATEGORIES_VIEW = 'project_categories.view';

    public const PROJECT_CATEGORIES_CREATE = 'project_categories.create';

    public const PROJECT_CATEGORIES_UPDATE = 'project_categories.update';

    public const PROJECT_CATEGORIES_DELETE = 'project_categories.delete';

    public const AMENITIES_VIEW = 'amenities.view';

    public const AMENITIES_CREATE = 'amenities.create';

    public const AMENITIES_UPDATE = 'amenities.update';

    public const AMENITIES_DELETE = 'amenities.delete';

    public const SETTINGS_VIEW = 'settings.view';

    public const SETTINGS_UPDATE = 'settings.update';

    public const OFFICES_VIEW = 'offices.view';

    public const OFFICES_CREATE = 'offices.create';

    public const OFFICES_UPDATE = 'offices.update';

    public const OFFICES_DELETE = 'offices.delete';

    public const REDIRECTS_VIEW = 'redirects.view';

    public const REDIRECTS_CREATE = 'redirects.create';

    public const REDIRECTS_UPDATE = 'redirects.update';

    public const REDIRECTS_DELETE = 'redirects.delete';

    public const COMPANY_PROFILE_VIEW = 'company_profile.view';

    public const COMPANY_PROFILE_UPDATE = 'company_profile.update';

    public const COMPANY_PROFILE_PUBLISH = 'company_profile.publish';

    public const COMPANY_PROFILE_SUBMIT_REVIEW = 'company_profile.submit_review';

    public const COMPANY_PROFILE_APPROVE = 'company_profile.approve';

    public const COMPANY_PROFILE_REJECT_REVIEW = 'company_profile.reject_review';

    public const INVESTOR_DOCUMENTS_VIEW = 'investor_documents.view';

    public const INVESTOR_DOCUMENTS_CREATE = 'investor_documents.create';

    public const INVESTOR_DOCUMENTS_UPDATE = 'investor_documents.update';

    public const INVESTOR_DOCUMENTS_DELETE = 'investor_documents.delete';

    public const INVESTOR_DOCUMENTS_PUBLISH = 'investor_documents.publish';

    public const INVESTOR_DOCUMENTS_APPROVE = 'investor_documents.approve';

    public const INVESTOR_DOCUMENTS_REJECT_REVIEW = 'investor_documents.reject_review';

    public const INVESTOR_DOCUMENT_TYPES_VIEW = 'investor_document_types.view';

    public const INVESTOR_DOCUMENT_TYPES_CREATE = 'investor_document_types.create';

    public const INVESTOR_DOCUMENT_TYPES_UPDATE = 'investor_document_types.update';

    public const INVESTOR_DOCUMENT_TYPES_DELETE = 'investor_document_types.delete';

    public const COMMITTEES_VIEW = 'committees.view';

    public const COMMITTEES_CREATE = 'committees.create';

    public const COMMITTEES_UPDATE = 'committees.update';

    public const COMMITTEES_DELETE = 'committees.delete';

    public const COMMITTEES_PUBLISH = 'committees.publish';

    public const COMMITTEES_APPROVE = 'committees.approve';

    public const COMMITTEES_REJECT_REVIEW = 'committees.reject_review';

    public const GOVERNANCE_CONTENTS_VIEW = 'governance_contents.view';

    public const GOVERNANCE_CONTENTS_CREATE = 'governance_contents.create';

    public const GOVERNANCE_CONTENTS_UPDATE = 'governance_contents.update';

    public const GOVERNANCE_CONTENTS_DELETE = 'governance_contents.delete';

    public const GOVERNANCE_CONTENTS_PUBLISH = 'governance_contents.publish';

    public const GOVERNANCE_CONTENTS_APPROVE = 'governance_contents.approve';

    public const POPUP_NOTICES_VIEW = 'popup_notices.view';

    public const POPUP_NOTICES_CREATE = 'popup_notices.create';

    public const POPUP_NOTICES_UPDATE = 'popup_notices.update';

    public const POPUP_NOTICES_DELETE = 'popup_notices.delete';

    public const POPUP_NOTICES_PUBLISH = 'popup_notices.publish';

    public const POPUP_NOTICES_APPROVE = 'popup_notices.approve';

    public const COMMITTEE_TYPES_VIEW = 'committee_types.view';

    public const COMMITTEE_TYPES_CREATE = 'committee_types.create';

    public const COMMITTEE_TYPES_UPDATE = 'committee_types.update';

    public const COMMITTEE_TYPES_DELETE = 'committee_types.delete';

    public const PEOPLE_VIEW = 'people.view';

    public const PEOPLE_CREATE = 'people.create';

    public const PEOPLE_UPDATE = 'people.update';

    public const PEOPLE_DELETE = 'people.delete';

    public const PEOPLE_PUBLISH = 'people.publish';

    public const PEOPLE_SUBMIT_REVIEW = 'people.submit_review';

    public const PEOPLE_APPROVE = 'people.approve';

    public const PEOPLE_REJECT_REVIEW = 'people.reject_review';

    public const LEADERSHIP_GROUPS_VIEW = 'leadership_groups.view';

    public const LEADERSHIP_GROUPS_CREATE = 'leadership_groups.create';

    public const LEADERSHIP_GROUPS_UPDATE = 'leadership_groups.update';

    public const LEADERSHIP_GROUPS_DELETE = 'leadership_groups.delete';

    public const ENQUIRIES_VIEW = 'enquiries.view';

    public const ENQUIRIES_CREATE = 'enquiries.create';

    public const ENQUIRIES_UPDATE = 'enquiries.update';

    public const ENQUIRIES_DELETE = 'enquiries.delete';

    public const JOBS_VIEW = 'jobs.view';

    public const JOBS_CREATE = 'jobs.create';

    public const JOBS_UPDATE = 'jobs.update';

    public const JOBS_DELETE = 'jobs.delete';

    /**
     * Two-tier publish (D1): an actor holding this publishes a job
     * directly. Without it, HR can create and edit a job but the job
     * stays unpublished until an approver publishes it.
     */
    public const JOBS_PUBLISH = 'jobs.publish';

    public const JOB_APPLICATIONS_VIEW = 'job_applications.view';

    public const JOB_APPLICATIONS_UPDATE = 'job_applications.update';

    public const JOB_APPLICATIONS_DELETE = 'job_applications.delete';

    public const CAREER_CONTENTS_VIEW = 'career_contents.view';

    public const CAREER_CONTENTS_CREATE = 'career_contents.create';

    public const CAREER_CONTENTS_UPDATE = 'career_contents.update';

    public const CAREER_CONTENTS_DELETE = 'career_contents.delete';

    /**
     * @return array<string, string>
     */
    public static function definitions(): array
    {
        return [
            self::USERS_VIEW => 'View users',
            self::USERS_CREATE => 'Create users',
            self::USERS_UPDATE => 'Update users',
            self::USERS_DELETE => 'Delete users',
            self::USERS_ACTIVATE => 'Activate users',
            self::USERS_DEACTIVATE => 'Deactivate users',
            self::ROLES_VIEW => 'View roles',
            self::ROLES_CREATE => 'Create roles',
            self::ROLES_UPDATE => 'Update roles',
            self::ROLES_DELETE => 'Delete roles',
            self::ROLES_MANAGE => 'Manage role permissions',
            self::PAGES_VIEW => 'View pages',
            self::PAGES_CREATE => 'Create pages',
            self::PAGES_UPDATE => 'Update pages',
            self::PAGES_DELETE => 'Delete pages',
            self::PAGES_PUBLISH => 'Publish and unpublish pages',
            self::PAGES_SUBMIT_REVIEW => 'Submit pages for review',
            self::PAGES_APPROVE => 'Approve pages for publication',
            self::PAGES_REJECT_REVIEW => 'Request changes on pages',
            self::PAGES_USE_CUSTOM_HTML => 'Use raw HTML blocks in the visual editor',
            self::REVISIONS_RESTORE => 'Restore historical content revisions',
            self::MEDIA_VIEW => 'View media',
            self::MEDIA_UPLOAD => 'Upload media',
            self::MEDIA_UPDATE => 'Update media',
            self::MEDIA_DELETE => 'Delete media',
            self::NAVIGATION_VIEW => 'View navigation',
            self::NAVIGATION_CREATE => 'Create navigation items',
            self::NAVIGATION_UPDATE => 'Update and reorder navigation items',
            self::NAVIGATION_DELETE => 'Delete navigation items',
            self::PROJECTS_VIEW => 'View projects',
            self::PROJECTS_CREATE => 'Create projects',
            self::PROJECTS_UPDATE => 'Update projects',
            self::PROJECTS_DELETE => 'Delete projects',
            self::PROJECTS_PUBLISH => 'Publish and unpublish projects',
            self::PROJECTS_SUBMIT_REVIEW => 'Submit projects for review',
            self::PROJECTS_APPROVE => 'Approve projects for publication',
            self::PROJECTS_REJECT_REVIEW => 'Request changes on projects',
            self::PROJECT_CATEGORIES_VIEW => 'View project categories',
            self::PROJECT_CATEGORIES_CREATE => 'Create project categories',
            self::PROJECT_CATEGORIES_UPDATE => 'Update project categories',
            self::PROJECT_CATEGORIES_DELETE => 'Delete project categories',
            self::AMENITIES_VIEW => 'View amenities',
            self::AMENITIES_CREATE => 'Create amenities',
            self::AMENITIES_UPDATE => 'Update amenities',
            self::AMENITIES_DELETE => 'Delete amenities',
            self::SETTINGS_VIEW => 'View site settings',
            self::SETTINGS_UPDATE => 'Update site settings',
            self::OFFICES_VIEW => 'View offices',
            self::OFFICES_CREATE => 'Create offices',
            self::OFFICES_UPDATE => 'Update offices',
            self::OFFICES_DELETE => 'Delete offices',
            self::REDIRECTS_VIEW => 'View redirects',
            self::REDIRECTS_CREATE => 'Create redirects',
            self::REDIRECTS_UPDATE => 'Update redirects',
            self::REDIRECTS_DELETE => 'Delete redirects',
            self::COMPANY_PROFILE_VIEW => 'View the company profile',
            self::COMPANY_PROFILE_UPDATE => 'Update the company profile',
            self::COMPANY_PROFILE_PUBLISH => 'Publish and unpublish the company profile',
            self::COMPANY_PROFILE_SUBMIT_REVIEW => 'Submit the company profile for review',
            self::COMPANY_PROFILE_APPROVE => 'Approve the company profile for publication',
            self::COMPANY_PROFILE_REJECT_REVIEW => 'Request changes on the company profile',
            self::INVESTOR_DOCUMENTS_VIEW => 'View investor documents',
            self::INVESTOR_DOCUMENTS_CREATE => 'Create investor documents',
            self::INVESTOR_DOCUMENTS_UPDATE => 'Update investor documents',
            self::INVESTOR_DOCUMENTS_DELETE => 'Delete investor documents',
            self::INVESTOR_DOCUMENTS_PUBLISH => 'Publish and unpublish investor documents',
            self::INVESTOR_DOCUMENTS_APPROVE => 'Approve investor documents for publication',
            self::INVESTOR_DOCUMENTS_REJECT_REVIEW => 'Request changes on investor documents',
            self::INVESTOR_DOCUMENT_TYPES_VIEW => 'View investor document types',
            self::INVESTOR_DOCUMENT_TYPES_CREATE => 'Create investor document types',
            self::INVESTOR_DOCUMENT_TYPES_UPDATE => 'Update investor document types',
            self::INVESTOR_DOCUMENT_TYPES_DELETE => 'Delete investor document types',
            self::COMMITTEES_VIEW => 'View committees',
            self::COMMITTEES_CREATE => 'Create committees',
            self::COMMITTEES_UPDATE => 'Update committees',
            self::COMMITTEES_DELETE => 'Delete committees',
            self::COMMITTEES_PUBLISH => 'Publish and unpublish committees',
            self::COMMITTEES_APPROVE => 'Approve committees for publication',
            self::COMMITTEES_REJECT_REVIEW => 'Request changes on committees',
            self::GOVERNANCE_CONTENTS_VIEW => 'View governance pages',
            self::GOVERNANCE_CONTENTS_CREATE => 'Create governance pages',
            self::GOVERNANCE_CONTENTS_UPDATE => 'Update governance pages',
            self::GOVERNANCE_CONTENTS_DELETE => 'Delete governance pages',
            self::GOVERNANCE_CONTENTS_PUBLISH => 'Publish and unpublish governance pages',
            self::GOVERNANCE_CONTENTS_APPROVE => 'Approve governance pages for publication',
            self::POPUP_NOTICES_VIEW => 'View popup notices',
            self::POPUP_NOTICES_CREATE => 'Create popup notices',
            self::POPUP_NOTICES_UPDATE => 'Update popup notices',
            self::POPUP_NOTICES_DELETE => 'Delete popup notices',
            self::POPUP_NOTICES_PUBLISH => 'Publish and unpublish popup notices',
            self::POPUP_NOTICES_APPROVE => 'Approve popup notices for publication',
            self::COMMITTEE_TYPES_VIEW => 'View committee types',
            self::COMMITTEE_TYPES_CREATE => 'Create committee types',
            self::COMMITTEE_TYPES_UPDATE => 'Update committee types',
            self::COMMITTEE_TYPES_DELETE => 'Delete committee types',
            self::PEOPLE_VIEW => 'View leadership records',
            self::PEOPLE_CREATE => 'Create leadership records',
            self::PEOPLE_UPDATE => 'Update leadership records',
            self::PEOPLE_DELETE => 'Delete leadership records',
            self::PEOPLE_PUBLISH => 'Publish and unpublish leadership records',
            self::PEOPLE_SUBMIT_REVIEW => 'Submit leadership records for review',
            self::PEOPLE_APPROVE => 'Approve leadership records for publication',
            self::PEOPLE_REJECT_REVIEW => 'Request changes on leadership records',
            self::LEADERSHIP_GROUPS_VIEW => 'View leadership groups',
            self::LEADERSHIP_GROUPS_CREATE => 'Create leadership groups',
            self::LEADERSHIP_GROUPS_UPDATE => 'Update leadership groups',
            self::LEADERSHIP_GROUPS_DELETE => 'Delete leadership groups',
            self::ENQUIRIES_VIEW => 'View enquiries',
            self::ENQUIRIES_CREATE => 'Create enquiries',
            self::ENQUIRIES_UPDATE => 'Update enquiries and mark them handled',
            self::ENQUIRIES_DELETE => 'Delete enquiries',
            self::JOBS_VIEW => 'View jobs',
            self::JOBS_CREATE => 'Create jobs',
            self::JOBS_UPDATE => 'Update jobs',
            self::JOBS_DELETE => 'Delete jobs',
            self::JOBS_PUBLISH => 'Publish and unpublish jobs',
            self::JOB_APPLICATIONS_VIEW => 'View job applications',
            self::JOB_APPLICATIONS_UPDATE => 'Update job applications and mark them reviewed',
            self::JOB_APPLICATIONS_DELETE => 'Delete job applications',
            self::CAREER_CONTENTS_VIEW => 'View Careers copy',
            self::CAREER_CONTENTS_CREATE => 'Create Careers copy',
            self::CAREER_CONTENTS_UPDATE => 'Update Careers copy',
            self::CAREER_CONTENTS_DELETE => 'Delete Careers copy',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function groups(): array
    {
        return [
            'Users' => self::userOptions(),
            'Roles' => self::roleOptions(),
            'Pages' => self::pageOptions(),
            'Media' => self::mediaOptions(),
            'Navigation' => self::navigationOptions(),
            'Projects' => self::projectOptions(),
            'Project Categories' => self::projectCategoryOptions(),
            'Amenities' => self::amenityOptions(),
            'Settings' => self::settingsOptions(),
            'Offices' => self::officeOptions(),
            'Redirects' => self::redirectOptions(),
            'Company Profile' => self::companyProfileOptions(),
            'Leadership' => self::peopleOptions(),
            'Leadership Groups' => self::leadershipGroupOptions(),
            'Investor Documents' => self::investorDocumentOptions(),
            'Governance Pages' => self::governanceContentOptions(),
            'Popup Notices' => self::popupNoticeOptions(),
            'Committees' => self::committeeOptions(),
            'Committee Types' => self::committeeTypeOptions(),
            'Enquiries' => self::enquiryOptions(),
            'Jobs' => self::jobOptions(),
            'Job Applications' => self::jobApplicationOptions(),
            'Careers Content' => self::careerContentOptions(),
            'Revisions' => self::revisionOptions(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function userOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'users.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'roles.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function pageOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'pages.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function revisionOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'revisions.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function mediaOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'media.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function navigationOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'navigation.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function projectOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'projects.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function projectCategoryOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'project_categories.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function amenityOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'amenities.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function settingsOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'settings.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function officeOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'offices.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function redirectOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'redirects.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function companyProfileOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'company_profile.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function investorDocumentOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'investor_documents.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function committeeOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'committees.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function committeeTypeOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'committee_types.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function governanceContentOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'governance_contents.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function popupNoticeOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'popup_notices.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function enquiryOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'enquiries.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function jobOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'jobs.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function jobApplicationOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'job_applications.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function careerContentOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'career_contents.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function peopleOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'people.'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @return array<string, string>
     */
    public static function leadershipGroupOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'leadership_groups.'),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
