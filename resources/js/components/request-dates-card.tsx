import { useEffect, useRef, useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type RequestDate = {
    date: string;
    portion: 'whole' | 'am' | 'pm';
    day_type?: string;
    credit_value?: number;
    counted?: { from: string; position: number };
};
type CountedRange = {
    from: string;
    working_day_count: number;
    preview_count?: boolean;
    range_day_type?: string;
};
type DateGroup = {
    id: string;
    dates: string[];
    expanded: boolean;
    showAll: boolean;
    edited: boolean;
};

export type RequestRange =
    | {
          from: string;
          to: string;
          range_day_type?: string;
          range_portion?: RequestDate['portion'];
      }
    | CountedRange;
export type RequestDateQuote = {
    dates: RequestDate[];
    skipped: Record<string, string>;
    days: number;
    inclusive: string;
    endsOn?: string | null;
    dayTypes?: {
        code: string;
        label: string;
        credit_value: string | number;
        portion: RequestDate['portion'];
    }[];
};

export async function quoteRequest<T>(
    dates: RequestDate[],
    employeeId: number | undefined,
    range: RequestRange | undefined,
    signal: AbortSignal,
    kind: 'leave' | 'travel' = 'leave',
    previousDates?: RequestDate[],
): Promise<T> {
    const previous = new Map(previousDates?.map((row) => [row.date, row]));
    const changedDates = dates.filter((row) => {
        const before = previous.get(row.date);
        return (
            before &&
            (row.portion !== before.portion || row.day_type !== before.day_type)
        );
    });
    const token = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='));
    const response = await fetch('/hris/leave-applications/quote', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': token
                ? decodeURIComponent(token.slice('XSRF-TOKEN='.length))
                : '',
        },
        body: JSON.stringify({
            employee_id: employeeId,
            dates: dates.map(({ date, portion, day_type, counted }) => ({
                date,
                portion,
                day_type,
                counted,
            })),
            ...range,
            changed_dates: changedDates.map(({ date }) => date),
            request_type: kind,
        }),
        signal,
    });
    if (!response.ok) {
        const error = await response.json().catch(() => null);
        throw new Error(error?.message ?? 'Dates could not be checked. Retry.');
    }
    return response.json();
}

const fieldClass =
    'w-full rounded-xl border border-input bg-background px-3 py-2';

function DayTypeSelect({
    options,
    value,
    label,
    disabled,
    onChange,
}: {
    options: NonNullable<RequestDateQuote['dayTypes']>;
    value: string;
    label: string;
    disabled: boolean;
    onChange: (code: string) => void;
}) {
    return (
        <Select value={value} disabled={disabled} onValueChange={onChange}>
            <SelectTrigger
                aria-label={label}
                className="w-full min-w-0 bg-background text-foreground"
            >
                <SelectValue placeholder="Day type" />
            </SelectTrigger>
            <SelectContent className="bg-background text-foreground">
                {options.map(({ code, label, credit_value }) => (
                    <SelectItem
                        key={code}
                        value={code}
                        className="focus:bg-lime-300 focus:text-black"
                    >
                        {label} ({Number(credit_value)}{' '}
                        {Number(credit_value) === 1 ? 'credit' : 'credits'})
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

function formatRequestDate(date: string, weekday = true): string {
    return new Intl.DateTimeFormat('en-US', {
        ...(weekday ? { weekday: 'short' as const } : {}),
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(date + 'T00:00:00Z'));
}

function RequestDateRow({
    day,
    kind,
    quote,
    checking,
    onUpdate,
    onRemove,
}: {
    day: RequestDate;
    kind: 'leave' | 'travel';
    quote: RequestDateQuote;
    checking: boolean;
    onUpdate: (dates: RequestDate[], editedDate: string) => void;
    onRemove: (day: RequestDate) => void;
}) {
    const formattedDate = formatRequestDate(day.date);

    return (
        <div className="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-center gap-2 text-sm">
            <time dateTime={day.date}>{formattedDate}</time>
            {kind === 'leave' && quote.dayTypes ? (
                <DayTypeSelect
                    options={quote.dayTypes}
                    value={day.day_type ?? 'regular'}
                    label={formattedDate + ' day type'}
                    disabled={checking}
                    onChange={(day_type) =>
                        onUpdate(
                            quote.dates.map((row) =>
                                row.date === day.date
                                    ? { ...row, day_type }
                                    : row,
                            ),
                            day.date,
                        )
                    }
                />
            ) : (
                <select
                    className={fieldClass}
                    aria-label={formattedDate + ' portion'}
                    value={day.portion}
                    disabled={checking}
                    onChange={(event) => {
                        const portion = event.target
                            .value as RequestDate['portion'];
                        onUpdate(
                            quote.dates.map((row) =>
                                row.date === day.date
                                    ? { ...row, portion }
                                    : row,
                            ),
                            day.date,
                        );
                    }}
                >
                    <option value="whole">Whole day</option>
                    <option value="am">AM</option>
                    <option value="pm">PM</option>
                </select>
            )}
            <Button
                type="button"
                variant="ghost"
                size="sm"
                disabled={checking}
                aria-label={'Remove ' + formattedDate}
                onClick={() => onRemove(day)}
            >
                Remove
            </Button>
        </div>
    );
}

function CountedDatesPanel({
    kind,
    employeeId,
    quote,
    checking,
    checkDates,
    onGroupCreated,
    dateError,
    close,
}: {
    kind: 'leave' | 'travel';
    employeeId?: number;
    quote: RequestDateQuote;
    checking: boolean;
    checkDates: (
        dates: RequestDate[],
        range: CountedRange,
    ) => Promise<RequestDate[] | false>;
    onGroupCreated: (dates: RequestDate[]) => void;
    dateError: string;
    close: () => void;
}) {
    const [from, setFrom] = useState('');
    const [input, setInput] = useState('');
    const [dayType, setDayType] = useState('regular');
    const [preview, setPreview] = useState<{
        request: string;
        end?: string | null;
        error?: string;
    }>();
    const startField = useRef<HTMLInputElement>(null);
    const { dates } = quote;
    const validCount =
        /^\d+$/.test(input) &&
        Number.isSafeInteger(Number(input)) &&
        Number(input) >= 1;
    const rangeDayType = kind === 'leave' ? dayType : undefined;
    const previewRequest = JSON.stringify([from, input, employeeId, kind]);
    const currentPreview =
        preview?.request === previewRequest ? preview : undefined;

    useEffect(() => startField.current?.focus(), []);

    useEffect(() => {
        if (!from || !validCount) return;
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            quoteRequest<Pick<RequestDateQuote, 'endsOn'>>(
                [],
                employeeId,
                {
                    from,
                    working_day_count: Number(input),
                    preview_count: true,
                },
                controller.signal,
                kind,
            )
                .then((result) => {
                    if (!controller.signal.aborted)
                        setPreview({
                            request: previewRequest,
                            end: result.endsOn,
                        });
                })
                .catch((error: Error) => {
                    if (!controller.signal.aborted)
                        setPreview({
                            request: previewRequest,
                            error: error.message,
                        });
                });
        }, 200);
        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [employeeId, from, input, kind, previewRequest, validCount]);

    function add() {
        if (checking || !from || !validCount) return;
        void checkDates(dates, {
            from,
            working_day_count: Number(input),
            range_day_type: rangeDayType,
        }).then((updatedDates) => {
            if (updatedDates !== false && startField.current) {
                onGroupCreated(updatedDates);
                close();
            }
        });
    }

    return (
        <div
            className="grid gap-3 rounded-lg bg-muted/60 p-3 sm:grid-cols-2"
            onKeyDown={(event) => {
                if (
                    event.key === 'Enter' &&
                    event.target instanceof HTMLInputElement
                ) {
                    event.preventDefault();
                    add();
                }
            }}
        >
            <label className="grid min-w-0 gap-1 text-sm">
                Start date
                <Input
                    ref={startField}
                    type="date"
                    value={from}
                    disabled={checking}
                    onChange={(event) => setFrom(event.target.value)}
                />
            </label>
            <label className="grid min-w-0 gap-1 text-sm">
                Number of working days
                <Input
                    inputMode="numeric"
                    value={input}
                    aria-invalid={input !== '' && !validCount}
                    disabled={checking}
                    onChange={(event) => setInput(event.target.value)}
                />
            </label>
            {kind === 'leave' && quote.dayTypes && (
                <div className="grid min-w-0 gap-1 text-sm">
                    <span>Day type</span>
                    <DayTypeSelect
                        options={quote.dayTypes.filter(
                            ({ portion }) => portion === 'whole',
                        )}
                        value={dayType}
                        label="Day type for counted dates"
                        disabled={checking}
                        onChange={setDayType}
                    />
                </div>
            )}
            <div className="grid gap-1 text-sm">
                <span>Ends on</span>
                <output aria-label="Ends on" className="font-medium">
                    {currentPreview?.end ??
                        (from && validCount && !currentPreview
                            ? 'Checking...'
                            : '—')}
                </output>
            </div>
            {input !== '' && !validCount && (
                <p
                    role="alert"
                    className="text-sm text-destructive sm:col-span-2"
                >
                    Enter a whole number of working days, at least 1.
                </p>
            )}
            {currentPreview?.error && currentPreview.error !== dateError && (
                <p
                    role="alert"
                    className="text-sm text-destructive sm:col-span-2"
                >
                    {currentPreview.error}
                </p>
            )}
            <div className="flex flex-wrap gap-2 sm:col-span-2">
                <Button
                    type="button"
                    size="sm"
                    disabled={checking || !from || !validCount}
                    onClick={add}
                >
                    Add
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    disabled={checking}
                    onClick={close}
                >
                    Cancel
                </Button>
            </div>
        </div>
    );
}

export default function RequestDatesCard({
    kind,
    employeeId,
    applicant,
    quote,
    checking,
    checkDates,
    dateError,
    children,
}: {
    kind: 'leave' | 'travel';
    employeeId?: number;
    applicant: boolean;
    quote: RequestDateQuote;
    checking: boolean;
    checkDates: (
        dates: RequestDate[],
        range?: RequestRange,
    ) => Promise<RequestDate[] | false>;
    dateError: string;
    children?: ReactNode;
}) {
    const [editor, setEditor] = useState<'range' | 'single' | 'count' | null>(
        null,
    );
    const countButton = useRef<HTMLButtonElement>(null);
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');
    const [rangeType, setRangeType] = useState('regular');
    const [rangePortion, setRangePortion] =
        useState<RequestDate['portion']>('whole');
    const [groups, setGroups] = useState<DateGroup[]>([]);
    const nextGroupId = useRef(0);

    useEffect(() => {
        if (quote.dates.length === 0) setGroups([]);
    }, [quote.dates.length]);

    function addGroup(updatedDates: RequestDate[]) {
        const existingDates = new Set(quote.dates.map(({ date }) => date));
        const addedDates = updatedDates
            .filter(({ date }) => !existingDates.has(date))
            .map(({ date }) => date);
        if (addedDates.length === 0) return;
        nextGroupId.current += 1;
        setGroups((current) => [
            ...current,
            {
                id: `${kind}-date-group-${nextGroupId.current}`,
                dates: addedDates,
                expanded: false,
                showAll: false,
                edited: false,
            },
        ]);
    }

    async function updateDates(
        dates: RequestDate[],
        editedDate?: string,
        editedGroupId?: string,
    ) {
        const updatedDates = await checkDates(dates);
        if (updatedDates === false) return false;
        const currentDates = new Set(updatedDates.map(({ date }) => date));
        setGroups((current) =>
            current.flatMap((group) => {
                const remainingDates = group.dates.filter((date) =>
                    currentDates.has(date),
                );
                if (remainingDates.length === 0) return [];
                return [
                    {
                        ...group,
                        dates: remainingDates,
                        edited:
                            group.edited ||
                            group.id === editedGroupId ||
                            (editedDate !== undefined &&
                                group.dates.includes(editedDate)),
                    },
                ];
            }),
        );
        return true;
    }

    const activeGroups = groups
        .map((group) => ({
            group,
            dates: quote.dates.filter(({ date }) => group.dates.includes(date)),
        }))
        .filter(({ dates }) => dates.length > 0);
    const groupedDates = new Set(
        activeGroups.flatMap(({ dates }) => dates.map(({ date }) => date)),
    );
    const entries = [
        ...activeGroups.map(({ group, dates }) => ({
            kind: 'group' as const,
            group,
            dates,
            firstDate: dates[0].date,
            workingDays: dates.reduce(
                (sum, day) => sum + (day.portion === 'whole' ? 1 : 0.5),
                0,
            ),
        })),
        ...quote.dates
            .filter(({ date }) => !groupedDates.has(date))
            .map((day) => ({
                kind: 'single' as const,
                day,
                firstDate: day.date,
            })),
    ].sort((a, b) => a.firstDate.localeCompare(b.firstDate));

    function groupTypeLabel(dates: RequestDate[]): string {
        const types = [...new Set(dates.map(({ day_type }) => day_type))];
        if (types.length > 1) return 'Mixed';
        const code = types[0];
        return (
            quote.dayTypes?.find((type) => type.code === code)?.label ??
            (code === 'regular' ? 'Regular' : (code ?? 'Regular'))
        );
    }

    function creditTotal(dates: RequestDate[]): string {
        const total = dates.reduce((sum, day) => {
            const type = quote.dayTypes?.find(
                ({ code }) => code === day.day_type,
            );
            return sum + Number(day.credit_value ?? type?.credit_value ?? 0);
        }, 0);
        return String(Number(total.toFixed(3)));
    }

    return (
        <fieldset
            className="space-y-3 rounded-lg border p-4"
            disabled={!applicant}
            id={kind + '-dates'}
            tabIndex={-1}
        >
            <legend className="px-1 text-sm font-semibold">
                {kind === 'travel' ? 'Travel dates' : 'Leave dates'}
            </legend>
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        setEditor('range');
                        setFrom('');
                        setTo('');
                        setRangeType('regular');
                        setRangePortion('whole');
                    }}
                >
                    Add date range
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        setEditor('single');
                        setFrom('');
                        setTo('');
                        setRangeType('regular');
                        setRangePortion('whole');
                    }}
                >
                    Add single day
                </Button>
                <Button
                    ref={countButton}
                    type="button"
                    size="sm"
                    variant="outline"
                    aria-expanded={editor === 'count'}
                    onClick={() => setEditor('count')}
                >
                    Add by number of days
                </Button>
            </div>
            {editor === 'count' && (
                <CountedDatesPanel
                    kind={kind}
                    employeeId={employeeId}
                    quote={quote}
                    checking={checking}
                    checkDates={checkDates}
                    onGroupCreated={addGroup}
                    dateError={dateError}
                    close={() => {
                        setEditor(null);
                        countButton.current?.focus();
                    }}
                />
            )}
            {(editor === 'range' || editor === 'single') && (
                <div className="flex flex-wrap items-end gap-2 rounded-lg bg-muted/60 p-3">
                    <label className="grid gap-1 text-sm">
                        {editor === 'range' ? 'From' : 'Date'}
                        <Input
                            type="date"
                            value={from}
                            onChange={(event) => setFrom(event.target.value)}
                        />
                    </label>
                    {editor === 'range' && (
                        <label className="grid gap-1 text-sm">
                            To
                            <Input
                                type="date"
                                min={from}
                                value={to}
                                onChange={(event) => setTo(event.target.value)}
                            />
                        </label>
                    )}
                    {kind === 'leave' && quote.dayTypes && (
                        <div className="w-full sm:w-56">
                            <DayTypeSelect
                                options={quote.dayTypes}
                                value={rangeType}
                                label="Day type for added dates"
                                disabled={checking}
                                onChange={setRangeType}
                            />
                        </div>
                    )}
                    {kind === 'travel' && (
                        <label className="grid gap-1 text-sm">
                            Portion for added dates
                            <select
                                className={fieldClass}
                                value={rangePortion}
                                onChange={(event) =>
                                    setRangePortion(
                                        event.target
                                            .value as RequestDate['portion'],
                                    )
                                }
                            >
                                <option value="whole">Whole day</option>
                                <option value="am">AM</option>
                                <option value="pm">PM</option>
                            </select>
                        </label>
                    )}
                    <Button
                        type="button"
                        size="sm"
                        disabled={
                            checking ||
                            !from ||
                            (editor === 'range' && (!to || to < from))
                        }
                        onClick={() =>
                            void checkDates(quote.dates, {
                                from,
                                to: editor === 'range' ? to : from,
                                range_day_type:
                                    kind === 'leave' ? rangeType : undefined,
                                range_portion:
                                    kind === 'travel'
                                        ? rangePortion
                                        : undefined,
                            }).then((updatedDates) => {
                                if (updatedDates !== false) {
                                    if (editor === 'range')
                                        addGroup(updatedDates);
                                    setEditor(null);
                                }
                            })
                        }
                    >
                        Add dates
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        onClick={() => setEditor(null)}
                    >
                        Close
                    </Button>
                </div>
            )}
            {Object.keys(quote.skipped).length > 0 && (
                <details open className="rounded-lg border p-3 text-sm">
                    <summary>
                        Skipped dates ({Object.keys(quote.skipped).length})
                    </summary>
                    <ul className="mt-2 max-h-40 space-y-1 overflow-auto">
                        {Object.entries(quote.skipped).map(([date, why]) => (
                            <li key={date}>
                                {date} · {why}
                            </li>
                        ))}
                    </ul>
                </details>
            )}
            {entries.map((entry) =>
                entry.kind === 'single' ? (
                    <RequestDateRow
                        key={entry.day.date}
                        day={entry.day}
                        kind={kind}
                        quote={quote}
                        checking={checking}
                        onUpdate={(dates, editedDate) => {
                            void updateDates(dates, editedDate);
                        }}
                        onRemove={(day) => {
                            void updateDates(
                                quote.dates.filter(
                                    ({ date }) => date !== day.date,
                                ),
                                day.date,
                            );
                        }}
                    />
                ) : (
                    <section
                        key={entry.group.id}
                        className="space-y-3 rounded-lg border bg-muted/20 p-3"
                    >
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div className="min-w-0 text-sm">
                                <p className="font-medium">
                                    {formatRequestDate(
                                        entry.dates[0].date,
                                        false,
                                    )}
                                    {entry.dates.length > 1 &&
                                        ` - ${formatRequestDate(
                                            entry.dates[entry.dates.length - 1]
                                                .date,
                                            false,
                                        )}`}
                                    {' · '}
                                    {entry.workingDays} working{' '}
                                    {entry.workingDays === 1 ? 'day' : 'days'}
                                    {kind === 'leave' && (
                                        <>
                                            {' · '}
                                            {groupTypeLabel(entry.dates)}
                                            {' · '}
                                            {creditTotal(entry.dates)} credits
                                        </>
                                    )}
                                    {entry.group.edited && (
                                        <span className="ml-2 inline-flex rounded-full border border-amber-500/40 px-2 py-0.5 text-xs font-normal text-amber-700 dark:text-amber-300">
                                            edited
                                        </span>
                                    )}
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {kind === 'leave' && quote.dayTypes && (
                                    <label className="flex items-center gap-2 text-xs">
                                        <span className="whitespace-nowrap">
                                            Set all to
                                        </span>
                                        <Select
                                            value=""
                                            disabled={checking}
                                            onValueChange={(day_type) => {
                                                if (
                                                    entry.dates.every(
                                                        (day) =>
                                                            day.day_type ===
                                                            day_type,
                                                    )
                                                )
                                                    return;
                                                void updateDates(
                                                    quote.dates.map((day) =>
                                                        entry.group.dates.includes(
                                                            day.date,
                                                        )
                                                            ? {
                                                                  ...day,
                                                                  day_type,
                                                              }
                                                            : day,
                                                    ),
                                                    undefined,
                                                    entry.group.id,
                                                );
                                            }}
                                        >
                                            <SelectTrigger
                                                aria-label="Set all dates in group to"
                                                className="h-8 w-40 bg-background text-foreground"
                                            >
                                                <SelectValue placeholder="Choose day type" />
                                            </SelectTrigger>
                                            <SelectContent className="bg-background text-foreground">
                                                {quote.dayTypes.map(
                                                    ({
                                                        code,
                                                        label,
                                                        credit_value,
                                                    }) => (
                                                        <SelectItem
                                                            key={code}
                                                            value={code}
                                                        >
                                                            {label} (
                                                            {Number(
                                                                credit_value,
                                                            )}{' '}
                                                            {Number(
                                                                credit_value,
                                                            ) === 1
                                                                ? 'credit'
                                                                : 'credits'}
                                                            )
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </label>
                                )}
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    aria-expanded={entry.group.expanded}
                                    aria-controls={entry.group.id}
                                    onClick={() =>
                                        setGroups((current) =>
                                            current.map((group) =>
                                                group.id === entry.group.id
                                                    ? {
                                                          ...group,
                                                          expanded:
                                                              !group.expanded,
                                                      }
                                                    : group,
                                            ),
                                        )
                                    }
                                >
                                    {entry.group.expanded
                                        ? 'Collapse'
                                        : 'Expand'}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    disabled={checking}
                                    onClick={() => {
                                        if (
                                            !window.confirm(
                                                `Remove all ${entry.dates.length} dates in this group?`,
                                            )
                                        )
                                            return;
                                        void updateDates(
                                            quote.dates.filter(
                                                ({ date }) =>
                                                    !entry.group.dates.includes(
                                                        date,
                                                    ),
                                            ),
                                            undefined,
                                            entry.group.id,
                                        ).then((saved) => {
                                            if (saved)
                                                setGroups((current) =>
                                                    current.filter(
                                                        (group) =>
                                                            group.id !==
                                                            entry.group.id,
                                                    ),
                                                );
                                        });
                                    }}
                                >
                                    Remove group
                                </Button>
                            </div>
                        </div>
                        <div
                            id={entry.group.id}
                            role="list"
                            tabIndex={-1}
                            hidden={!entry.group.expanded}
                            className={
                                entry.group.showAll && entry.dates.length > 10
                                    ? 'max-h-96 space-y-2 overflow-y-auto pr-1'
                                    : 'space-y-2'
                            }
                        >
                            {(entry.group.showAll
                                ? entry.dates
                                : entry.dates.slice(-3)
                            ).map((day) => (
                                <div key={day.date} role="listitem">
                                    <RequestDateRow
                                        day={day}
                                        kind={kind}
                                        quote={quote}
                                        checking={checking}
                                        onUpdate={(dates, editedDate) => {
                                            void updateDates(dates, editedDate);
                                        }}
                                        onRemove={(row) => {
                                            void updateDates(
                                                quote.dates.filter(
                                                    ({ date }) =>
                                                        date !== row.date,
                                                ),
                                                row.date,
                                            );
                                        }}
                                    />
                                </div>
                            ))}
                        </div>
                        {entry.group.expanded &&
                            entry.dates.length > 3 &&
                            (entry.group.showAll ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() =>
                                        setGroups((current) =>
                                            current.map((group) =>
                                                group.id === entry.group.id
                                                    ? {
                                                          ...group,
                                                          showAll: false,
                                                      }
                                                    : group,
                                            ),
                                        )
                                    }
                                >
                                    Show last 3
                                </Button>
                            ) : (
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <span>
                                        {entry.dates.length - 3} earlier dates
                                        hidden
                                    </span>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            setGroups((current) =>
                                                current.map((group) =>
                                                    group.id === entry.group.id
                                                        ? {
                                                              ...group,
                                                              showAll: true,
                                                          }
                                                        : group,
                                                ),
                                            )
                                        }
                                    >
                                        Show all
                                    </Button>
                                </div>
                            ))}
                    </section>
                ),
            )}
            <div className="grid gap-1 text-sm">
                <span>Working days requested</span>
                <output
                    aria-label="Working days requested"
                    className="font-semibold"
                >
                    {quote.days}
                </output>
                <p>
                    <span className="text-muted-foreground">
                        Inclusive dates
                    </span>{' '}
                    {quote.inclusive || '—'}
                </p>
                {kind === 'leave' && (
                    <p>
                        <span className="text-muted-foreground">
                            Credits requested
                        </span>{' '}
                        <output aria-label="Credits requested">
                            {creditTotal(quote.dates)} credits
                        </output>
                    </p>
                )}
                {quote.dates.length === 0 && !dateError && (
                    <p className="text-muted-foreground">
                        {applicant
                            ? `Add at least one ${kind} date before submitting.`
                            : `Select an employee to add ${kind} dates.`}
                    </p>
                )}
            </div>
            {children}
            {dateError && (
                <p role="alert" className="text-sm text-destructive">
                    {dateError}
                </p>
            )}
        </fieldset>
    );
}
