export type Formatter = {
    date: (value: string | Date) => string;
    dateTime: (value: string | Date) => string;
    number: (value: number) => string;
};

const intlLocales: Record<string, string> = {
    en: 'en-US',
    id: 'id-ID',
};

/**
 * Format dates in the application's display timezone and numbers in the
 * interface language, instead of whatever the browser happens to use.
 */
export function createFormatter(locale: string, timeZone: string): Formatter {
    const tag = intlLocales[locale] ?? locale;
    const date = new Intl.DateTimeFormat(tag, {
        dateStyle: 'medium',
        timeZone,
    });
    const dateTime = new Intl.DateTimeFormat(tag, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone,
    });
    const number = new Intl.NumberFormat(tag);

    return {
        date: (value) => date.format(new Date(value)),
        dateTime: (value) => dateTime.format(new Date(value)),
        number: (value) => number.format(value),
    };
}
