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
): Promise<T> {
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

function CountedDatesPanel({
    kind,
    employeeId,
    quote,
    checking,
    checkDates,
    dateError,
    close,
}: {
    kind: 'leave' | 'travel';
    employeeId?: number;
    quote: RequestDateQuote;
    checking: boolean;
    checkDates: (dates: RequestDate[], range: CountedRange) => Promise<boolean>;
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
        }).then((saved) => {
            if (saved && startField.current) close();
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
    ) => Promise<boolean>;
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
                            }).then((saved) => {
                                if (saved) setEditor(null);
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
            {quote.dates.map((day) => (
                <div
                    key={day.date}
                    className="grid grid-cols-[1fr_1fr_auto] items-center gap-2 text-sm"
                >
                    <time dateTime={day.date}>{day.date}</time>
                    {kind === 'leave' && quote.dayTypes ? (
                        <DayTypeSelect
                            options={quote.dayTypes}
                            value={day.day_type ?? 'regular'}
                            label={day.date + ' day type'}
                            disabled={checking}
                            onChange={(day_type) =>
                                void checkDates(
                                    quote.dates.map((row) =>
                                        row.date === day.date
                                            ? { ...row, day_type }
                                            : row,
                                    ),
                                )
                            }
                        />
                    ) : (
                        <select
                            className={fieldClass}
                            aria-label={day.date + ' portion'}
                            value={day.portion}
                            disabled={checking}
                            onChange={(event) => {
                                const portion = event.target
                                    .value as RequestDate['portion'];
                                void checkDates(
                                    quote.dates.map((row) =>
                                        row.date === day.date
                                            ? { ...row, portion }
                                            : row,
                                    ),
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
                        aria-label={'Remove ' + day.date}
                        onClick={() =>
                            void checkDates(
                                quote.dates.filter(
                                    ({ date }) => date !== day.date,
                                ),
                            )
                        }
                    >
                        Remove
                    </Button>
                </div>
            ))}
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
