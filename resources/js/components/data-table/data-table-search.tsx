import { IconSearch } from '@tabler/icons-react';
import { useEffect, useEffectEvent, useState } from 'react';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { useTranslation } from 'react-i18next';

const debounceMilliseconds = 300;

/** A debounced search box. */
export function DataTableSearch({
    value,
    onChange,
    placeholder,
}: {
    value: string;
    onChange: (value: string) => void;
    placeholder: string;
}) {
    const { t } = useTranslation();
    const [draft, setDraft] = useState(value);
    const [previousValue, setPreviousValue] = useState(value);

    // Follow changes made elsewhere, such as the reset button, without
    // overwriting what is still being typed.
    if (value !== previousValue) {
        setPreviousValue(value);

        if (value !== draft.trim()) {
            setDraft(value);
        }
    }

    const commit = useEffectEvent(() => {
        if (draft.trim() !== value) {
            onChange(draft.trim());
        }
    });

    useEffect(() => {
        const timeout = setTimeout(() => commit(), debounceMilliseconds);

        return () => clearTimeout(timeout);
    }, [draft]);

    return (
        <InputGroup className="h-7 w-full sm:w-64">
            <InputGroupAddon>
                <IconSearch />
            </InputGroupAddon>
            <InputGroupInput
                type="search"
                value={draft}
                maxLength={100}
                placeholder={t(placeholder)}
                aria-label={t(placeholder)}
                onChange={(event) => setDraft(event.target.value)}
            />
        </InputGroup>
    );
}
