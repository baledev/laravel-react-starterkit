import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name, companyName } = usePage().props;

    return (
        <>
            <AppLogoIcon className="size-8 shrink-0 rounded-md object-contain" />
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="truncate leading-tight font-semibold">
                    {name}
                </span>
                {companyName && (
                    <span className="truncate text-xs leading-tight text-muted-foreground">
                        {companyName}
                    </span>
                )}
            </div>
        </>
    );
}
