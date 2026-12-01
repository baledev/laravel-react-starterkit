<?php

namespace App\Enums;

/**
 * The changes kept in the audit log.
 */
enum AuditEvent: string
{
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case UserDeleted = 'user.deleted';
    case ActivationLinkGenerated = 'user.activation_link_generated';
    case UserActivated = 'user.activated';
    case UserDeactivated = 'user.deactivated';
    case UserRolesChanged = 'user.roles_changed';
    case UserPermissionsChanged = 'user.permissions_changed';
    case PasswordChanged = 'user.password_changed';
    case TwoFactorEnabled = 'user.two_factor_enabled';
    case TwoFactorDisabled = 'user.two_factor_disabled';
    case RecoveryCodesGenerated = 'user.recovery_codes_generated';
    case PasskeyAdded = 'user.passkey_added';
    case PasskeyRemoved = 'user.passkey_removed';
    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';
    case RolePermissionsChanged = 'role.permissions_changed';
    case SettingsUpdated = 'settings.updated';

    public function label(): string
    {
        return match ($this) {
            self::UserCreated => __('Account created'),
            self::UserUpdated => __('Account updated'),
            self::UserDeleted => __('Account deleted'),
            self::ActivationLinkGenerated => __('Activation link generated'),
            self::UserActivated => __('Account activated'),
            self::UserDeactivated => __('Account deactivated'),
            self::UserRolesChanged => __('Account roles changed'),
            self::UserPermissionsChanged => __('Account permissions changed'),
            self::PasswordChanged => __('Password changed'),
            self::TwoFactorEnabled => __('Two-factor authentication enabled'),
            self::TwoFactorDisabled => __('Two-factor authentication disabled'),
            self::RecoveryCodesGenerated => __('Recovery codes regenerated'),
            self::PasskeyAdded => __('Passkey added'),
            self::PasskeyRemoved => __('Passkey removed'),
            self::RoleCreated => __('Role created'),
            self::RoleUpdated => __('Role updated'),
            self::RoleDeleted => __('Role deleted'),
            self::RolePermissionsChanged => __('Role permissions changed'),
            self::SettingsUpdated => __('General settings updated'),
        };
    }
}
