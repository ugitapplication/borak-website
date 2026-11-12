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

    public const MEDIA_VIEW = 'media.view';

    public const MEDIA_UPLOAD = 'media.upload';

    public const MEDIA_UPDATE = 'media.update';

    public const MEDIA_DELETE = 'media.delete';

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
            self::MEDIA_VIEW => 'View media',
            self::MEDIA_UPLOAD => 'Upload media',
            self::MEDIA_UPDATE => 'Update media',
            self::MEDIA_DELETE => 'Delete media',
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
    public static function mediaOptions(): array
    {
        return array_filter(
            self::definitions(),
            static fn (string $name): bool => str_starts_with($name, 'media.'),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
