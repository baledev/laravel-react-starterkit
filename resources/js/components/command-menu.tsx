import { router, usePage } from '@inertiajs/react';
import {
    IconLogout,
    IconPalette,
    IconSettings,
    IconShieldLock,
    IconSun,
    IconUser,
} from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';
import {
    Command,
    CommandDialog,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { Kbd } from '@/components/ui/kbd';
import { useAppearance } from '@/hooks/use-appearance';
import { useNavigationGroups } from '@/hooks/use-navigation-groups';
import { logout } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editGeneral } from '@/routes/general';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

type Entry = { title: string; icon?: NavItem['icon']; run: () => void };

export function CommandMenu({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const groups = useNavigationGroups();
    const { resolvedAppearance, updateAppearance } = useAppearance();

    const settingsItems: NavItem[] = [
        ...(auth.can.manageSettings
            ? [{ title: 'General', href: editGeneral(), icon: IconSettings }]
            : []),
        { title: 'Profile', href: editProfile(), icon: IconUser },
        { title: 'Security', href: editSecurity(), icon: IconShieldLock },
        { title: 'Appearance', href: editAppearance(), icon: IconPalette },
    ];

    const toEntry = (item: NavItem): Entry => ({
        title: item.title,
        icon: item.icon,
        run: () => router.visit(item.href),
    });

    const sections: { label: string; entries: Entry[] }[] = [
        ...groups.map((group) => ({
            label: group.label,
            entries: group.items.map(toEntry),
        })),
        { label: 'Settings', entries: settingsItems.map(toEntry) },
        {
            label: 'Actions',
            entries: [
                {
                    title: 'Switch theme',
                    icon: IconSun,
                    run: () =>
                        updateAppearance(
                            resolvedAppearance === 'dark' ? 'light' : 'dark',
                        ),
                },
                {
                    title: 'Log out',
                    icon: IconLogout,
                    run: () => {
                        router.flushAll();
                        router.post(logout().url);
                    },
                },
            ],
        },
    ];

    return (
        <CommandDialog
            className="top-1/2 -translate-y-1/2"
            open={open}
            onOpenChange={onOpenChange}
            showCloseButton={false}
        >
            <Command>
                <CommandInput
                    className="h-12"
                    placeholder={t('Type a command or search...')}
                />
                <CommandList className="h-[320px] max-h-[320px]">
                    <CommandEmpty>{t('No results found.')}</CommandEmpty>
                    {sections
                        .filter((section) => section.entries.length > 0)
                        .map((section) => (
                            <CommandGroup
                                key={section.label}
                                heading={t(section.label)}
                            >
                                {section.entries.map((entry) => (
                                    <CommandItem
                                        key={entry.title}
                                        value={`${t(section.label)} ${t(entry.title)}`}
                                        onSelect={() => {
                                            onOpenChange(false);
                                            entry.run();
                                        }}
                                    >
                                        {entry.icon && (
                                            <entry.icon className="mr-2 h-5 w-5" />
                                        )}
                                        <span>{t(entry.title)}</span>
                                    </CommandItem>
                                ))}
                            </CommandGroup>
                        ))}
                </CommandList>
                <div className="flex h-12 items-center justify-end border-t px-3">
                    <button
                        type="button"
                        className="flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        onClick={() => onOpenChange(false)}
                    >
                        <span>{t('Close')}</span>
                        <Kbd className="ml-1">Esc</Kbd>
                    </button>
                </div>
            </Command>
        </CommandDialog>
    );
}
