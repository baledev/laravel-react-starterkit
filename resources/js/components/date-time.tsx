import { useFormatter } from '@/hooks/use-formatter';

/** A moment in the application's display timezone, for table cells. */
export function DateTime({ value }: { value: string }) {
    const { dateTime } = useFormatter();

    return <time dateTime={value}>{dateTime(value)}</time>;
}
