import { cn } from 'cn';
import { IconCheck, IconCirclePlus } from '@tabler/icons-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
    CommandSeparator,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Separator } from '@/components/ui/separator';
import type { DataTableFilterOption } from '@/types';
import { useTranslation } from 'react-i18next';

const maximumBadges = 2;

/**
 * A searchable multi-select filter, following the shadcn "tasks" example.
 */
export function DataTableFacetedFilter({
    title,
    options,
    selected,
    onChange,
}: {
    title: string;
    options: DataTableFilterOption[];
    selected: string[];
    onChange: (values: string[]) => void;
}) {
    const { t } = useTranslation();
    const selectedOptions = options.filter((option) =>
        selected.includes(option.value),
    );

    const toggle = (value: string) =>
        onChange(
            selected.includes(value)
                ? selected.filter((current) => current !== value)
                : [...selected, value],
        );

    return (
        <Popover>
            <PopoverTrigger
                render={
                    <Button
                        variant="outline"
                        size="sm"
                        className="border-dashed"
                    />
                }
            >
                <IconCirclePlus />
                {t(title)}
                {selectedOptions.length > 0 && (
                    <>
                        <Separator
                            orientation="vertical"
                            className="mx-1 my-1.5"
                        />
                        <Badge
                            variant="secondary"
                            className="rounded-sm px-1 font-normal lg:hidden"
                        >
                            {selectedOptions.length}
                        </Badge>
                        <span className="hidden gap-1 lg:flex">
                            {selectedOptions.length > maximumBadges ? (
                                <Badge
                                    variant="secondary"
                                    className="rounded-sm px-1 font-normal"
                                >
                                    {t('{{count}} selected', {
                                        count: selectedOptions.length,
                                    })}
                                </Badge>
                            ) : (
                                selectedOptions.map((option) => (
                                    <Badge
                                        key={option.value}
                                        variant="secondary"
                                        className="rounded-sm px-1 font-normal"
                                    >
                                        {t(option.label)}
                                    </Badge>
                                ))
                            )}
                        </span>
                    </>
                )}
            </PopoverTrigger>
            <PopoverContent align="start" className="w-50 p-0">
                <Command
                    label={t('Search {{title}} options', { title: t(title) })}
                >
                    <CommandInput placeholder={t(title)} />
                    <CommandList>
                        <CommandEmpty>{t('No results found.')}</CommandEmpty>
                        <CommandGroup>
                            {options.map((option) => {
                                const isSelected = selected.includes(
                                    option.value,
                                );

                                return (
                                    <CommandItem
                                        key={option.value}
                                        value={option.value}
                                        keywords={[t(option.label)]}
                                        aria-checked={isSelected}
                                        onSelect={() => toggle(option.value)}
                                        // The trailing check of the base
                                        // component is replaced by the box.
                                        className="[&>svg:last-child]:hidden"
                                    >
                                        <span
                                            aria-hidden
                                            className={cn(
                                                'flex size-4 items-center justify-center rounded-[4px] border',
                                                isSelected
                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                    : 'border-input [&_svg]:invisible',
                                            )}
                                        >
                                            <IconCheck className="size-3.5" />
                                        </span>
                                        {option.icon && (
                                            <option.icon className="size-4 text-muted-foreground" />
                                        )}
                                        <span>{t(option.label)}</span>
                                        {option.count !== undefined && (
                                            <span className="ml-auto font-mono text-xs text-muted-foreground">
                                                {option.count}
                                            </span>
                                        )}
                                    </CommandItem>
                                );
                            })}
                        </CommandGroup>
                        {selectedOptions.length > 0 && (
                            <>
                                <CommandSeparator />
                                <CommandGroup>
                                    <CommandItem
                                        onSelect={() => onChange([])}
                                        className="justify-center text-center [&>svg:last-child]:hidden"
                                    >
                                        Clear filters
                                    </CommandItem>
                                </CommandGroup>
                            </>
                        )}
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
