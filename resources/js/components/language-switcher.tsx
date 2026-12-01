import { router, usePage } from '@inertiajs/react';
import { IconLanguage } from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { update } from '@/routes/locale';

export function LanguageSwitcher({ className }: { className?: string }) {
    const { locale, locales } = usePage().props;
    const { t } = useTranslation();
    const current = locales.find((item) => item.value === locale);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={
                    <Button
                        variant="ghost"
                        size="sm"
                        className={className}
                        aria-label={t('Change language')}
                        data-test="language-switcher"
                    />
                }
            >
                <IconLanguage />
                {current?.shortLabel}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuRadioGroup
                    value={locale}
                    onValueChange={(value) =>
                        router.put(
                            update().url,
                            { locale: value },
                            { preserveScroll: true },
                        )
                    }
                >
                    {locales.map((item) => (
                        <DropdownMenuRadioItem
                            key={item.value}
                            value={item.value}
                        >
                            {item.label}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
