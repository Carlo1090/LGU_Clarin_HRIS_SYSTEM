import { Input } from '@/components/ui/input';
import { usePage } from '@inertiajs/react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';

export const attendanceSelectClass =
    'h-9 w-full rounded-md border border-input bg-background px-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

export const attendanceStatusStyles = {
    complete:
        'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    review: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    empty: 'bg-muted text-foreground',
};

export function useAttendanceCopy() {
    const { attendanceCopy, attendanceLocale } = usePage<{
        attendanceCopy: Record<string, string>;
        attendanceLocale: string;
    }>().props;
    return {
        locale: attendanceLocale === 'fil' ? 'fil-PH' : 'en-PH',
        t: (key: string, values: Record<string, string | number> = {}) =>
            attendanceCopy[key].replace(/:(\w+)/g, (part, name: string) =>
                String(values[name] ?? part),
            ),
    };
}

export function AttendanceMonthSelect({
    month,
    months,
    onChange,
}: {
    month: string | null;
    months: string[];
    onChange: (month: string) => void;
}) {
    const { locale, t } = useAttendanceCopy();
    const formatter = new Intl.DateTimeFormat(locale, {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    });
    return (
        <label className="grid gap-1 text-sm font-medium whitespace-nowrap">
            {t('month')}
            <select
                name="month"
                className={attendanceSelectClass}
                value={month ?? ''}
                onChange={(event) => onChange(event.target.value)}
            >
                {month === null && <option value="">{t('all_months')}</option>}
                {[...new Set(month ? [month, ...months] : months)]
                    .sort()
                    .reverse()
                    .map((value) => (
                        <option key={value} value={value}>
                            {formatter.format(
                                new Date(value + '-01T00:00:00Z'),
                            )}
                        </option>
                    ))}
            </select>
        </label>
    );
}

export function AttendanceSearch({
    query,
    label,
    onSearch,
}: {
    query: string;
    label: string;
    onSearch: (query: string) => void;
}) {
    const timeout = useRef<ReturnType<typeof setTimeout>>(undefined);
    const [draft, setDraft] = useState({ query, value: query });
    if (draft.query !== query) {
        setDraft({ query, value: query });
    }
    const search = useEffectEvent(onSearch);
    useEffect(() => {
        if (draft.value.trim() !== query) {
            timeout.current = setTimeout(() => search(draft.value.trim()), 300);
        }
        return () => clearTimeout(timeout.current);
    }, [draft.value, query]);

    return (
        <form
            role="search"
            className="min-w-0 flex-1"
            onSubmit={(event) => {
                event.preventDefault();
                clearTimeout(timeout.current);
                onSearch(draft.value.trim());
            }}
        >
            <label className="grid min-w-0 gap-1 text-sm font-medium">
                {label}
                <Input
                    type="search"
                    name="q"
                    maxLength={120}
                    value={draft.value}
                    onChange={(event) =>
                        setDraft({ query, value: event.target.value })
                    }
                />
            </label>
        </form>
    );
}
