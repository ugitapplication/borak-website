<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

final class Roles
{
    public const SUPER_ADMIN = 'super_admin';

    public const ADMINISTRATOR = 'administrator';

    public const CONTENT_MANAGER = 'content_manager';

    public const EDITOR = 'editor';

    public const VIEWER = 'viewer';

    /**
     * @return array<string, string>
     */
    public static function system(): array
    {
        return [
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMINISTRATOR => 'Administrator',
            self::CONTENT_MANAGER => 'Content Manager',
            self::EDITOR => 'Editor',
            self::VIEWER => 'Viewer',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function systemNames(): array
    {
        return array_keys(self::system());
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function defaultPermissions(): array
    {
        return [
            self::SUPER_ADMIN => Permissions::names(),
            self::ADMINISTRATOR => [
                Permissions::USERS_VIEW,
                Permissions::USERS_CREATE,
                Permissions::USERS_UPDATE,
                Permissions::USERS_DELETE,
                Permissions::USERS_ACTIVATE,
                Permissions::USERS_DEACTIVATE,
                Permissions::ROLES_VIEW,
                Permissions::PAGES_VIEW,
                Permissions::PAGES_CREATE,
                Permissions::PAGES_UPDATE,
                Permissions::PAGES_DELETE,
                Permissions::PAGES_PUBLISH,
                Permissions::PAGES_SUBMIT_REVIEW,
                Permissions::PAGES_APPROVE,
                Permissions::PAGES_REJECT_REVIEW,
                Permissions::PAGES_USE_CUSTOM_HTML,
                Permissions::REVISIONS_RESTORE,
                Permissions::MEDIA_VIEW,
                Permissions::MEDIA_UPLOAD,
                Permissions::MEDIA_UPDATE,
                Permissions::MEDIA_DELETE,
                Permissions::NAVIGATION_VIEW,
                Permissions::NAVIGATION_CREATE,
                Permissions::NAVIGATION_UPDATE,
                Permissions::NAVIGATION_DELETE,
                Permissions::PROJECTS_VIEW,
                Permissions::PROJECTS_CREATE,
                Permissions::PROJECTS_UPDATE,
                Permissions::PROJECTS_DELETE,
                Permissions::PROJECTS_PUBLISH,
                Permissions::PROJECTS_SUBMIT_REVIEW,
                Permissions::PROJECTS_APPROVE,
                Permissions::PROJECTS_REJECT_REVIEW,
                Permissions::PROJECT_CATEGORIES_VIEW,
                Permissions::PROJECT_CATEGORIES_CREATE,
                Permissions::PROJECT_CATEGORIES_UPDATE,
                Permissions::PROJECT_CATEGORIES_DELETE,
                Permissions::LEADERSHIP_GROUPS_VIEW,
                Permissions::LEADERSHIP_GROUPS_CREATE,
                Permissions::LEADERSHIP_GROUPS_UPDATE,
                Permissions::LEADERSHIP_GROUPS_DELETE,
                Permissions::COMMITTEE_TYPES_VIEW,
                Permissions::COMMITTEE_TYPES_CREATE,
                Permissions::COMMITTEE_TYPES_UPDATE,
                Permissions::COMMITTEE_TYPES_DELETE,
                Permissions::AMENITIES_VIEW,
                Permissions::AMENITIES_CREATE,
                Permissions::AMENITIES_UPDATE,
                Permissions::AMENITIES_DELETE,
                Permissions::SETTINGS_VIEW,
                Permissions::SETTINGS_UPDATE,
                Permissions::OFFICES_VIEW,
                Permissions::OFFICES_CREATE,
                Permissions::OFFICES_UPDATE,
                Permissions::OFFICES_DELETE,
                Permissions::REDIRECTS_VIEW,
                Permissions::REDIRECTS_CREATE,
                Permissions::REDIRECTS_UPDATE,
                Permissions::REDIRECTS_DELETE,
                Permissions::COMPANY_PROFILE_VIEW,
                Permissions::COMPANY_PROFILE_UPDATE,
                Permissions::COMPANY_PROFILE_PUBLISH,
                Permissions::COMPANY_PROFILE_SUBMIT_REVIEW,
                Permissions::COMPANY_PROFILE_APPROVE,
                Permissions::COMPANY_PROFILE_REJECT_REVIEW,
                Permissions::PEOPLE_VIEW,
                Permissions::PEOPLE_CREATE,
                Permissions::PEOPLE_UPDATE,
                Permissions::PEOPLE_DELETE,
                Permissions::PEOPLE_PUBLISH,
                Permissions::PEOPLE_SUBMIT_REVIEW,
                Permissions::PEOPLE_APPROVE,
                Permissions::PEOPLE_REJECT_REVIEW,
                Permissions::INVESTOR_DOCUMENTS_VIEW,
                Permissions::INVESTOR_DOCUMENTS_CREATE,
                Permissions::INVESTOR_DOCUMENTS_UPDATE,
                Permissions::INVESTOR_DOCUMENTS_DELETE,
                Permissions::INVESTOR_DOCUMENTS_PUBLISH,
                Permissions::INVESTOR_DOCUMENTS_APPROVE,
                Permissions::INVESTOR_DOCUMENTS_REJECT_REVIEW,
                Permissions::INVESTOR_DOCUMENT_TYPES_VIEW,
                Permissions::INVESTOR_DOCUMENT_TYPES_CREATE,
                Permissions::INVESTOR_DOCUMENT_TYPES_UPDATE,
                Permissions::INVESTOR_DOCUMENT_TYPES_DELETE,
                Permissions::COMMITTEES_VIEW,
                Permissions::COMMITTEES_CREATE,
                Permissions::COMMITTEES_UPDATE,
                Permissions::COMMITTEES_DELETE,
                Permissions::COMMITTEES_PUBLISH,
                Permissions::COMMITTEES_APPROVE,
                Permissions::COMMITTEES_REJECT_REVIEW,
                Permissions::GOVERNANCE_CONTENTS_VIEW,
                Permissions::GOVERNANCE_CONTENTS_CREATE,
                Permissions::GOVERNANCE_CONTENTS_UPDATE,
                Permissions::GOVERNANCE_CONTENTS_DELETE,
                Permissions::GOVERNANCE_CONTENTS_PUBLISH,
                Permissions::GOVERNANCE_CONTENTS_APPROVE,
                Permissions::POPUP_NOTICES_VIEW,
                Permissions::POPUP_NOTICES_CREATE,
                Permissions::POPUP_NOTICES_UPDATE,
                Permissions::POPUP_NOTICES_DELETE,
                Permissions::POPUP_NOTICES_PUBLISH,
                Permissions::POPUP_NOTICES_APPROVE,
                Permissions::ENQUIRIES_VIEW,
                Permissions::ENQUIRIES_UPDATE,
                Permissions::ENQUIRIES_DELETE,
                Permissions::JOBS_VIEW,
                Permissions::JOBS_CREATE,
                Permissions::JOBS_UPDATE,
                Permissions::JOBS_DELETE,
                Permissions::JOBS_PUBLISH,
                Permissions::JOB_APPLICATIONS_VIEW,
                Permissions::JOB_APPLICATIONS_UPDATE,
                Permissions::JOB_APPLICATIONS_DELETE,
                Permissions::CAREER_CONTENTS_VIEW,
                Permissions::CAREER_CONTENTS_CREATE,
                Permissions::CAREER_CONTENTS_UPDATE,
                Permissions::CAREER_CONTENTS_DELETE,
            ],
            self::CONTENT_MANAGER => [
                Permissions::PAGES_VIEW,
                Permissions::PAGES_CREATE,
                Permissions::PAGES_UPDATE,
                Permissions::PAGES_DELETE,
                Permissions::PAGES_PUBLISH,
                Permissions::PAGES_SUBMIT_REVIEW,
                Permissions::PAGES_APPROVE,
                Permissions::PAGES_REJECT_REVIEW,
                Permissions::REVISIONS_RESTORE,
                Permissions::MEDIA_VIEW,
                Permissions::MEDIA_UPLOAD,
                Permissions::MEDIA_UPDATE,
                Permissions::MEDIA_DELETE,
                Permissions::NAVIGATION_VIEW,
                Permissions::NAVIGATION_CREATE,
                Permissions::NAVIGATION_UPDATE,
                Permissions::NAVIGATION_DELETE,
                Permissions::PROJECTS_VIEW,
                Permissions::PROJECTS_CREATE,
                Permissions::PROJECTS_UPDATE,
                Permissions::PROJECTS_PUBLISH,
                Permissions::PROJECTS_SUBMIT_REVIEW,
                Permissions::PROJECTS_APPROVE,
                Permissions::PROJECTS_REJECT_REVIEW,
                Permissions::PROJECT_CATEGORIES_VIEW,
                Permissions::LEADERSHIP_GROUPS_VIEW,
                Permissions::COMMITTEE_TYPES_VIEW,
                Permissions::AMENITIES_VIEW,
                Permissions::AMENITIES_CREATE,
                Permissions::AMENITIES_UPDATE,
                Permissions::AMENITIES_DELETE,
                Permissions::SETTINGS_VIEW,
                Permissions::SETTINGS_UPDATE,
                Permissions::OFFICES_VIEW,
                Permissions::OFFICES_CREATE,
                Permissions::OFFICES_UPDATE,
                Permissions::OFFICES_DELETE,
                Permissions::REDIRECTS_VIEW,
                Permissions::REDIRECTS_CREATE,
                Permissions::REDIRECTS_UPDATE,
                Permissions::REDIRECTS_DELETE,
                Permissions::COMPANY_PROFILE_VIEW,
                Permissions::COMPANY_PROFILE_UPDATE,
                Permissions::COMPANY_PROFILE_PUBLISH,
                Permissions::COMPANY_PROFILE_SUBMIT_REVIEW,
                Permissions::COMPANY_PROFILE_APPROVE,
                Permissions::COMPANY_PROFILE_REJECT_REVIEW,
                Permissions::PEOPLE_VIEW,
                Permissions::PEOPLE_CREATE,
                Permissions::PEOPLE_UPDATE,
                Permissions::PEOPLE_PUBLISH,
                Permissions::PEOPLE_SUBMIT_REVIEW,
                Permissions::PEOPLE_APPROVE,
                Permissions::PEOPLE_REJECT_REVIEW,
                Permissions::INVESTOR_DOCUMENTS_VIEW,
                Permissions::INVESTOR_DOCUMENTS_CREATE,
                Permissions::INVESTOR_DOCUMENTS_UPDATE,
                Permissions::INVESTOR_DOCUMENTS_PUBLISH,
                Permissions::INVESTOR_DOCUMENTS_APPROVE,
                Permissions::INVESTOR_DOCUMENTS_REJECT_REVIEW,
                Permissions::INVESTOR_DOCUMENT_TYPES_VIEW,
                Permissions::COMMITTEES_VIEW,
                Permissions::COMMITTEES_CREATE,
                Permissions::COMMITTEES_UPDATE,
                Permissions::COMMITTEES_PUBLISH,
                Permissions::COMMITTEES_APPROVE,
                Permissions::COMMITTEES_REJECT_REVIEW,
                Permissions::GOVERNANCE_CONTENTS_VIEW,
                Permissions::GOVERNANCE_CONTENTS_CREATE,
                Permissions::GOVERNANCE_CONTENTS_UPDATE,
                Permissions::GOVERNANCE_CONTENTS_PUBLISH,
                Permissions::GOVERNANCE_CONTENTS_APPROVE,
                Permissions::POPUP_NOTICES_VIEW,
                Permissions::POPUP_NOTICES_CREATE,
                Permissions::POPUP_NOTICES_UPDATE,
                Permissions::POPUP_NOTICES_PUBLISH,
                Permissions::POPUP_NOTICES_APPROVE,
                Permissions::ENQUIRIES_VIEW,
                Permissions::ENQUIRIES_UPDATE,
                Permissions::JOBS_VIEW,
                Permissions::JOBS_CREATE,
                Permissions::JOBS_UPDATE,
                Permissions::JOBS_PUBLISH,
                Permissions::JOB_APPLICATIONS_VIEW,
                Permissions::JOB_APPLICATIONS_UPDATE,
                Permissions::CAREER_CONTENTS_VIEW,
                Permissions::CAREER_CONTENTS_CREATE,
                Permissions::CAREER_CONTENTS_UPDATE,
            ],
            self::EDITOR => [
                Permissions::PAGES_VIEW,
                Permissions::PAGES_CREATE,
                Permissions::PAGES_UPDATE,
                Permissions::PAGES_SUBMIT_REVIEW,
                Permissions::MEDIA_VIEW,
                Permissions::MEDIA_UPLOAD,
                Permissions::MEDIA_UPDATE,
                Permissions::NAVIGATION_VIEW,
                Permissions::PROJECTS_VIEW,
                Permissions::PROJECTS_CREATE,
                Permissions::PROJECTS_UPDATE,
                Permissions::PROJECTS_SUBMIT_REVIEW,
                Permissions::PROJECT_CATEGORIES_VIEW,
                Permissions::LEADERSHIP_GROUPS_VIEW,
                Permissions::COMMITTEE_TYPES_VIEW,
                Permissions::AMENITIES_VIEW,
                Permissions::SETTINGS_VIEW,
                Permissions::OFFICES_VIEW,
                Permissions::COMPANY_PROFILE_VIEW,
                Permissions::COMPANY_PROFILE_SUBMIT_REVIEW,
                Permissions::PEOPLE_VIEW,
                Permissions::PEOPLE_CREATE,
                Permissions::PEOPLE_UPDATE,
                Permissions::PEOPLE_SUBMIT_REVIEW,
                Permissions::INVESTOR_DOCUMENTS_VIEW,
                Permissions::INVESTOR_DOCUMENTS_CREATE,
                Permissions::INVESTOR_DOCUMENTS_UPDATE,
                Permissions::INVESTOR_DOCUMENT_TYPES_VIEW,
                Permissions::COMMITTEES_VIEW,
                Permissions::COMMITTEES_CREATE,
                Permissions::COMMITTEES_UPDATE,
                Permissions::GOVERNANCE_CONTENTS_VIEW,
                Permissions::GOVERNANCE_CONTENTS_CREATE,
                Permissions::GOVERNANCE_CONTENTS_UPDATE,
                Permissions::POPUP_NOTICES_VIEW,
                Permissions::POPUP_NOTICES_CREATE,
                Permissions::POPUP_NOTICES_UPDATE,
                Permissions::ENQUIRIES_VIEW,
                Permissions::JOBS_VIEW,
                Permissions::JOBS_CREATE,
                Permissions::JOBS_UPDATE,
                Permissions::JOB_APPLICATIONS_VIEW,
                Permissions::CAREER_CONTENTS_VIEW,
                Permissions::CAREER_CONTENTS_CREATE,
                Permissions::CAREER_CONTENTS_UPDATE,
            ],
            self::VIEWER => [
                Permissions::PAGES_VIEW,
                Permissions::MEDIA_VIEW,
                Permissions::NAVIGATION_VIEW,
                Permissions::PROJECTS_VIEW,
                Permissions::PROJECT_CATEGORIES_VIEW,
                Permissions::LEADERSHIP_GROUPS_VIEW,
                Permissions::COMMITTEE_TYPES_VIEW,
                Permissions::AMENITIES_VIEW,
                Permissions::SETTINGS_VIEW,
                Permissions::OFFICES_VIEW,
                Permissions::REDIRECTS_VIEW,
                Permissions::COMPANY_PROFILE_VIEW,
                Permissions::PEOPLE_VIEW,
                Permissions::INVESTOR_DOCUMENTS_VIEW,
                Permissions::INVESTOR_DOCUMENT_TYPES_VIEW,
                Permissions::COMMITTEES_VIEW,
                Permissions::JOBS_VIEW,
                Permissions::JOB_APPLICATIONS_VIEW,
                Permissions::CAREER_CONTENTS_VIEW,
            ],
        ];
    }

    public static function isSystem(string $name): bool
    {
        return array_key_exists($name, self::system());
    }

    /**
     * Role options that the given user is allowed to assign.
     *
     * @return array<string, string>
     */
    public static function assignableOptions(User $actor): array
    {
        $roles = Role::query()
            ->orderBy('name')
            ->pluck('name')
            ->mapWithKeys(static fn (string $name): array => [$name => Str::headline($name)])
            ->all();

        if (! $actor->hasRole(self::SUPER_ADMIN)) {
            unset($roles[self::SUPER_ADMIN]);
        }

        return $roles;
    }
}
