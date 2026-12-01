import type { UserStatus } from './auth';

/** The number of accounts, in total and by activation status. */
export type UserStats = Record<UserStatus | 'total', number>;

export type RecentSignIn = {
    id: number;
    createdAt: string;
    /** Null when a rejected passkey names no account. */
    email: string | null;
    successful: boolean;
    method: string;
};

export type RecentChange = {
    id: number;
    createdAt: string;
    event: string;
    /** Null when nobody was signed in, such as in the console. */
    actor: string | null;
    subject: string;
};
