import type { Can } from './permissions';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    can: Can;
};

export type ActivationLink = {
    name: string;
    url: string;
    expiresAt: string;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

export type UserStatus = 'active' | 'pending' | 'expired' | 'deactivated';

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    status: UserStatus;
};

export type ManagedRole = {
    id: number;
    name: string;
    isAdministrator: boolean;
    permissions: string[];
};

export type ListedRole = {
    id: number;
    name: string;
    /** Labels of the permissions. */
    permissions: string[];
    usersCount: number;
};

export type PermissionOption = {
    value: string;
    label: string;
    description: string;
    /** Always granted, so it cannot be unticked. */
    locked: boolean;
};
