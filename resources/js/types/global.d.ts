import type { ActivationLink, Auth } from '@/types/auth';
import type { ImportErrorReport } from '@/types/data-table';
import type { FlashToast } from '@/types/ui';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            companyName: string | null;
            logoUrl: string | null;
            auth: Auth;
            sidebarOpen: boolean;
            locale: string;
            locales: { value: string; label: string; shortLabel: string }[];
            unreadNotifications: number;
            timezone: string;
            translations: Record<string, string>;
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: FlashToast;
            activationLink?: ActivationLink;
            importErrors?: ImportErrorReport;
        };
    }
}
