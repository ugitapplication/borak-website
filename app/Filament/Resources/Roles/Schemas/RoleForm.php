<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\Permissions;
use App\Support\Roles;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Role')
                    ->description('Role names are used in code and should stay stable.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(125)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (?Role $record): bool => $record !== null && Roles::isSystem($record->name))
                            ->helperText(fn (?Role $record): ?string => $record !== null && Roles::isSystem($record->name)
                                ? 'System role names cannot be changed.'
                                : null),
                    ]),
                Section::make('User permissions')
                    ->description('Controls access to user management actions.')
                    ->schema([
                        CheckboxList::make('user_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::userOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'users.'))
                            ->columns(2),
                    ]),
                Section::make('Role permissions')
                    ->description('Controls access to roles and permission management.')
                    ->schema([
                        CheckboxList::make('role_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::roleOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'roles.'))
                            ->columns(2),
                    ]),
                Section::make('Page permissions')
                    ->description('Controls access to page management and publishing.')
                    ->schema([
                        CheckboxList::make('page_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::pageOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'pages.'))
                            ->columns(2),
                    ]),
                Section::make('Media permissions')
                    ->description('Controls access to the media library.')
                    ->schema([
                        CheckboxList::make('media_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::mediaOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'media.'))
                            ->columns(2),
                    ]),
                Section::make('Navigation permissions')
                    ->description('Controls access to navigation menus.')
                    ->schema([
                        CheckboxList::make('navigation_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::navigationOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'navigation.'))
                            ->columns(2),
                    ]),
                Section::make('Project permissions')
                    ->description('Controls access to projects and publishing.')
                    ->schema([
                        CheckboxList::make('project_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::projectOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'projects.'))
                            ->columns(2),
                    ]),
                Section::make('Project category permissions')
                    ->description('Controls access to project categories.')
                    ->schema([
                        CheckboxList::make('project_category_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::projectCategoryOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'project_categories.'))
                            ->columns(2),
                    ]),
                Section::make('Amenity permissions')
                    ->description('Controls access to amenities.')
                    ->schema([
                        CheckboxList::make('amenity_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::amenityOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'amenities.'))
                            ->columns(2),
                    ]),
                Section::make('Settings permissions')
                    ->description('Controls access to site settings.')
                    ->schema([
                        CheckboxList::make('settings_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::settingsOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'settings.'))
                            ->columns(2),
                    ]),
                Section::make('Office permissions')
                    ->description('Controls access to offices.')
                    ->schema([
                        CheckboxList::make('office_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::officeOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'offices.'))
                            ->columns(2),
                    ]),
                Section::make('Redirect permissions')
                    ->description('Controls access to URL redirects.')
                    ->schema([
                        CheckboxList::make('redirect_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::redirectOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'redirects.'))
                            ->columns(2),
                    ]),
                Section::make('Company profile permissions')
                    ->description('Controls access to the company profile.')
                    ->schema([
                        CheckboxList::make('company_profile_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::companyProfileOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'company_profile.'))
                            ->columns(2),
                    ]),
                Section::make('Leadership permissions')
                    ->description('Controls access to leadership records.')
                    ->schema([
                        CheckboxList::make('people_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::peopleOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'people.'))
                            ->columns(2),
                    ]),
                Section::make('Leadership Groups permissions')
                    ->description('Controls access to leadership groups.')
                    ->schema([
                        CheckboxList::make('leadership_group_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::leadershipGroupOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'leadership_groups.'))
                            ->columns(2),
                    ]),
                Section::make('Investor document permissions')
                    ->description('Controls access to investor documents and publishing.')
                    ->schema([
                        CheckboxList::make('investor_document_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::investorDocumentOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'investor_documents.'))
                            ->columns(2),
                    ]),
                Section::make('Governance Pages permissions')
                    ->description('Controls access to governance pages.')
                    ->schema([
                        CheckboxList::make('governance_content_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::governanceContentOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'governance_contents.'))
                            ->columns(2),
                    ]),
                Section::make('Committee permissions')
                    ->description('Controls access to committees.')
                    ->schema([
                        CheckboxList::make('committee_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::committeeOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'committees.'))
                            ->columns(2),
                    ]),
                Section::make('Committee Types permissions')
                    ->description('Controls access to committee types.')
                    ->schema([
                        CheckboxList::make('committee_type_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::committeeTypeOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'committee_types.'))
                            ->columns(2),
                    ]),
                Section::make('Enquiry permissions')
                    ->description('Controls access to enquiries.')
                    ->schema([
                        CheckboxList::make('enquiry_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::enquiryOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'enquiries.'))
                            ->columns(2),
                    ]),
                Section::make('Revision permissions')
                    ->description('Controls access to restoring historical content revisions.')
                    ->schema([
                        CheckboxList::make('revision_permissions')
                            ->hiddenLabel()
                            ->options(Permissions::revisionOptions())
                            ->formatStateUsing(fn (?Role $record): array => self::permissionState($record, 'revisions.'))
                            ->columns(2),
                    ]),
            ]);
    }

    /**
     * Form field names that carry permission selections, one per group in
     * Permissions::groups(). The create and edit pages merge exactly these
     * fields — every group must be listed here or saving a role silently
     * drops the permissions that group holds.
     *
     * @var array<int, string>
     */
    public const PERMISSION_FIELDS = [
        'user_permissions',
        'role_permissions',
        'page_permissions',
        'media_permissions',
        'navigation_permissions',
        'project_permissions',
        'project_category_permissions',
        'amenity_permissions',
        'settings_permissions',
        'office_permissions',
        'redirect_permissions',
        'company_profile_permissions',
        'people_permissions',
        'leadership_group_permissions',
        'investor_document_permissions',
        'governance_content_permissions',
        'committee_permissions',
        'committee_type_permissions',
        'enquiry_permissions',
        'revision_permissions',
    ];

    /**
     * Merge every permission field into one validated list of permission names.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    public static function normalizePermissions(array $data): array
    {
        $selected = [];

        foreach (self::PERMISSION_FIELDS as $field) {
            if (is_array($data[$field] ?? null)) {
                array_push($selected, ...$data[$field]);
            }
        }

        $selected = array_values(array_unique(array_filter($selected, 'is_string')));

        abort_if(array_diff($selected, Permissions::names()) !== [], 403);

        return $selected;
    }

    /**
     * @return array<int, string>
     */
    private static function permissionState(?Role $record, string $prefix): array
    {
        return $record?->permissions
            ->pluck('name')
            ->filter(fn (string $name): bool => str_starts_with($name, $prefix))
            ->values()
            ->all() ?? [];
    }
}
