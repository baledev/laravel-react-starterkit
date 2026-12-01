import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import { createFormatter } from '@/lib/format';
import type { Formatter } from '@/lib/format';

export function useFormatter(): Formatter {
    const { locale, timezone } = usePage().props;

    return useMemo(() => createFormatter(locale, timezone), [locale, timezone]);
}
