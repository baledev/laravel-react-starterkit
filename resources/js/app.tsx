import { createInertiaApp } from '@inertiajs/react';
import { I18nextProvider } from 'react-i18next';
import { AppToaster } from '@/components/app-toaster';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import i18n from '@/i18n';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import LocaleLayout from '@/layouts/locale-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel Starterkit';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            // Errors also happen to guests and outside the middleware that shares the user.
            case name === 'error':
                return null;
            case name.startsWith('auth/'):
                return [LocaleLayout, AuthLayout];
            case name.startsWith('settings/'):
                return [LocaleLayout, AppLayout, SettingsLayout];
            default:
                return [LocaleLayout, AppLayout];
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <I18nextProvider i18n={i18n}>
                <TooltipProvider>
                    {app}
                    <AppToaster />
                </TooltipProvider>
            </I18nextProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
