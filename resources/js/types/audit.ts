export type AuditLogEntry = {
    id: number;
    createdAt: string;
    event: string;
    /** Null when nobody was signed in, such as in the console. */
    actor: { name: string; email: string } | null;
    subject: { type: 'user' | 'role'; label: string };
    changes: { field: string; old: string | null; new: string | null }[];
    ipAddress: string | null;
};

export type SignInEntry = {
    id: number;
    createdAt: string;
    /** Null when a rejected passkey names no account. */
    email: string | null;
    successful: boolean;
    method: string;
    ipAddress: string | null;
    userAgent: string | null;
};
