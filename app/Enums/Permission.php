<?php

namespace App\Enums;

/**
 * Every permission of the application. This is the only place they are defined:
 * the seeder, the role pages, the `auth.can` shared props and their TypeScript
 * type are all derived from these cases.
 *
 * After adding a case, run `php artisan permissions:types`, then seed
 * RolePermissionSeeder.
 */
enum Permission: string
{
    case ManageUsers = 'manage-users';
    case ManageRoles = 'manage-roles';
    case ViewAuditLog = 'view-audit-log';
    case ManageSettings = 'manage-settings';

    /**
     * Get the permissions needed to manage access, which the administrator role cannot lose.
     *
     * @return list<self>
     */
    public static function essential(): array
    {
        return [self::ManageUsers, self::ManageRoles];
    }

    /**
     * Get the name of the permission in the `auth.can` shared props.
     */
    public function key(): string
    {
        return lcfirst($this->name);
    }

    public function label(): string
    {
        return match ($this) {
            self::ManageUsers => __('Manage users'),
            self::ManageRoles => __('Manage roles'),
            self::ViewAuditLog => __('View audit log'),
            self::ManageSettings => __('Manage settings'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageUsers => __('Create, edit, deactivate and delete accounts, and choose their role.'),
            self::ManageRoles => __('Create and edit roles, and choose their permissions.'),
            self::ViewAuditLog => __('See the changes to accounts and roles, and who signed in.'),
            self::ManageSettings => __('Change the logo, application name and company details.'),
        };
    }
}
