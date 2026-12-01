import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from 'react-i18next';

export function DataTablePageSize({
    value,
    options,
    onChange,
}: {
    value: number;
    options: number[];
    onChange: (value: number) => void;
}) {
    const { t } = useTranslation();
    return (
        <div className="flex items-center gap-2">
            <span className="text-sm font-medium">{t('Rows per page')}</span>
            <Select
                value={value}
                onValueChange={(next) => {
                    if (next !== null) {
                        onChange(next);
                    }
                }}
            >
                <SelectTrigger
                    size="sm"
                    className="w-18"
                    aria-label={t('Rows per page')}
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent side="top" alignItemWithTrigger={false}>
                    {options.map((option) => (
                        <SelectItem key={option} value={option}>
                            {option}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
