import type { UserStatus } from '@/types';

type StatusStyle = {
    label: string;
    variant: 'default' | 'secondary' | 'destructive' | 'outline';
};

/** How each activation status of an account is shown. */
export const userStatuses: Record<UserStatus, StatusStyle> = {
    active: { label: 'Active', variant: 'default' },
    pending: { label: 'Pending', variant: 'secondary' },
    expired: { label: 'Link expired', variant: 'destructive' },
    deactivated: { label: 'Deactivated', variant: 'outline' },
};
