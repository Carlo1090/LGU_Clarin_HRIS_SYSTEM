import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import LeaveFormPreviewDialog, {
    leaveReasons,
    leaveTypes as referenceTypes,
    type LeaveApplicant,
} from '@/components/leave-form-preview-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type CreditSource = 'vacation' | 'sick';
export type Balances = Record<CreditSource, number>;
export type LeaveType = {
    id: number;
    name: string;
    description: string | null;
    credit_source: CreditSource | 'none';
};
type LeaveDate = { date: string; portion: 'whole' | 'am' | 'pm' };
type Quote = {
    dates: LeaveDate[];
    skipped: Record<string, string>;
    days: number;
    inclusive: string;
    balances: Balances;
};

const emptyQuote: Quote = {
    dates: [],
    skipped: {},
    days: 0,
    inclusive: '',
    balances: { vacation: 0, sick: 0 },
};
const applicable = [
    ['vacation leave', 'mandatory/forced leave', 'special privilege leave'],
    ['sick leave'],
    ['special leave benefits for women'],
    ['study leave'],
];
const creditOnlyReasons = ['Monetization of Leave Credits', 'Terminal Leave'];
const fieldClass =
    'w-full rounded-xl border border-input bg-background px-3 py-2';
const creditSources = ['vacation', 'sick'] as const;
const days = (units: number) => (units / 100).toFixed(2);

export function LeaveBalanceCards({ balances }: { balances: Balances }) {
    return (
        <div className="grid gap-3 sm:grid-cols-2">
            {creditSources.map((source) => (
                <section key={source} className="workspace-panel p-5">
                    <h2 className="text-sm font-medium capitalize">
                        {source} leave
                    </h2>
                    <p className="mt-1 text-2xl font-semibold">
                        {days(balances[source])}{' '}
                        <span className="text-sm font-normal">
                            days available
                        </span>
                    </p>
                </section>
            ))}
        </div>
    );
}

async function quoteRequest(
    dates: LeaveDate[],
    employeeId: number | undefined,
    range: { from: string; to: string } | undefined,
    signal: AbortSignal,
): Promise<Quote> {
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
        body: JSON.stringify({ employee_id: employeeId, dates, ...range }),
        signal,
    });
    if (!response.ok) {
        const error = await response.json().catch(() => null);
        throw new Error(
            error?.message ?? 'Leave dates could not be checked. Retry.',
        );
    }
    return response.json();
}

export default function LeaveRequestForm({
    applicant,
    types,
    filingDate,
    balances,
    employeeId,
    onBehalf = false,
    independentReview = false,
    demo = false,
}: {
    applicant: LeaveApplicant | null;
    types: LeaveType[];
    filingDate: string;
    balances?: Balances | null;
    employeeId?: number;
    onBehalf?: boolean;
    independentReview?: boolean;
    demo?: boolean;
}) {
    const form = useForm({
        employee_id: employeeId,
        leave_type_id: '',
        reason: '',
        reason_details: '',
        filing_date: filingDate,
        credits_requested: '',
        dates: [] as LeaveDate[],
        allow_unpaid: false,
        commutation: false,
    });
    const [quote, setQuote] = useState<Quote>({
        ...emptyQuote,
        balances: balances ?? emptyQuote.balances,
    });
    const [editor, setEditor] = useState<'range' | 'single' | null>(null);
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');
    const [checking, setChecking] = useState(false);
    const [dateError, setDateError] = useState('');
    const request = useRef<AbortController | null>(null);
    const type = types.find(({ id }) => String(id) === form.data.leave_type_id);
    const creditOnly = creditOnlyReasons.includes(form.data.reason);
    const source = type?.credit_source ?? 'none';
    const requested = creditOnly
        ? Math.round(Number(form.data.credits_requested) * 100)
        : Math.round(quote.days * 100);
    const charged: Balances = { vacation: 0, sick: 0 };
    if (source !== 'none')
        charged[source] = Math.min(
            Math.max(0, quote.balances[source]),
            Math.max(0, requested),
        );
    if (creditOnly && source === 'none') {
        charged.vacation = Math.min(
            Math.max(0, quote.balances.vacation),
            Math.max(0, requested),
        );
        charged.sick = Math.min(
            Math.max(0, quote.balances.sick),
            Math.max(0, requested - charged.vacation),
        );
    }

    useEffect(() => {
        if (!employeeId) return;
        const controller = new AbortController();
        quoteRequest([], employeeId, undefined, controller.signal)
            .then((result) =>
                setQuote((current) => ({
                    ...current,
                    balances: result.balances,
                })),
            )
            .catch((error: Error) => {
                if (!controller.signal.aborted) setDateError(error.message);
            });
        return () => {
            controller.abort();
            request.current?.abort();
        };
    }, [employeeId]);

    async function checkDates(
        dates: LeaveDate[],
        range?: { from: string; to: string },
    ) {
        request.current?.abort();
        const controller = new AbortController();
        request.current = controller;
        setChecking(true);
        setDateError('');
        try {
            const result = await quoteRequest(
                dates,
                employeeId,
                range,
                controller.signal,
            );
            setQuote((current) => ({
                ...result,
                skipped: range ? result.skipped : current.skipped,
            }));
            form.setData('dates', result.dates);
            form.clearErrors('dates');
            if (range) setEditor(null);
        } catch (error) {
            if (!controller.signal.aborted)
                setDateError(
                    error instanceof Error
                        ? error.message
                        : 'Leave dates could not be checked.',
                );
        } finally {
            if (!controller.signal.aborted) setChecking(false);
        }
    }

    const draft = applicant
        ? {
              applicant,
              filingDate: new Intl.DateTimeFormat('en-US', {
                  dateStyle: 'long',
                  timeZone: 'UTC',
              }).format(
                  new Date(
                      (form.data.filing_date || filingDate) + 'T00:00:00Z',
                  ),
              ),
              leaveType: type?.name ?? '',
              inclusiveDates: creditOnly ? '' : quote.inclusive,
              daysRequested: creditOnly
                  ? form.data.credits_requested
                  : String(quote.days),
              reason: form.data.reason,
              reasonDetails: form.data.reason_details,
              commutation: form.data.commutation,
              credits: {
                  vacation: {
                      total: quote.balances.vacation / 100,
                      less: charged.vacation / 100,
                      balance:
                          (quote.balances.vacation - charged.vacation) / 100,
                  },
                  sick: {
                      total: quote.balances.sick / 100,
                      less: charged.sick / 100,
                      balance: (quote.balances.sick - charged.sick) / 100,
                  },
              },
              creditOnly,
              demo,
          }
        : undefined;

    return (
        <form
            className="space-y-5"
            onSubmit={(event) => {
                event.preventDefault();
                if (checking) return;
                if (!creditOnly && quote.dates.length === 0) {
                    setDateError(
                        'Add at least one leave date before submitting.',
                    );
                    document.getElementById('leave-dates')?.focus();
                    return;
                }
                form.post(
                    onBehalf
                        ? '/hris/leave-applications/on-behalf'
                        : '/hris/portal/my-leave-requests',
                    {
                        preserveScroll: true,
                        onSuccess: () => {
                            form.reset();
                            setQuote({
                                ...emptyQuote,
                                balances: quote.balances,
                            });
                            if (!onBehalf) {
                                void quoteRequest(
                                    [],
                                    undefined,
                                    undefined,
                                    new AbortController().signal,
                                )
                                    .then(setQuote)
                                    .catch(() => {});
                            }
                        },
                    },
                );
            }}
        >
            {onBehalf && (
                <>
                    <div className="flex flex-wrap items-center gap-2 text-sm">
                        <span className="rounded-full bg-muted px-3 py-1 font-medium">
                            Filed by: HRMO Head, on behalf of the employee
                        </span>
                        {form.data.filing_date < filingDate && (
                            <span className="rounded-full bg-amber-100 px-3 py-1 text-amber-950">
                                Late filed
                            </span>
                        )}
                    </div>
                    {independentReview && (
                        <p className="rounded-lg border border-amber-400/50 bg-amber-100/60 p-3 text-sm text-amber-950 dark:bg-amber-950 dark:text-amber-100">
                            An HR officer other than the filer must complete
                            7.B. A different HRMO Head must make the final
                            decision.
                        </p>
                    )}
                    <div className="grid gap-3 sm:grid-cols-2">
                        <label className="grid gap-1 text-sm">
                            Date of filing
                            <Input
                                type="date"
                                max={filingDate}
                                required
                                value={form.data.filing_date}
                                onChange={(event) =>
                                    form.setData(
                                        'filing_date',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                    </div>
                </>
            )}

            <fieldset className="rounded-lg border p-4" disabled={!applicant}>
                <legend className="px-1 text-sm font-semibold">
                    6.A Type of leave to be availed of
                </legend>
                <div className="grid gap-3 lg:grid-cols-2">
                    {types.map(({ id, name, description }) => {
                        const reference = referenceTypes.find(
                            ([label]) =>
                                label.toLowerCase() ===
                                name.trim().toLowerCase(),
                        )?.[1];
                        return (
                            <label
                                key={id}
                                className="flex items-start gap-2 text-sm"
                            >
                                <input
                                    type="radio"
                                    required
                                    name="leave_type"
                                    className="mt-0.5 size-4 shrink-0 accent-primary"
                                    checked={type?.id === id}
                                    onChange={() =>
                                        form.setData({
                                            ...form.data,
                                            leave_type_id: String(id),
                                            reason: '',
                                            reason_details: '',
                                        })
                                    }
                                />
                                <span>
                                    {name}
                                    {description && (
                                        <small className="ml-1 text-muted-foreground">
                                            {description}
                                        </small>
                                    )}
                                    {reference &&
                                        !description?.includes(reference) && (
                                            <small className="ml-1 text-muted-foreground">
                                                ({reference})
                                            </small>
                                        )}
                                </span>
                            </label>
                        );
                    })}
                    {types.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No active leave types are available.
                        </p>
                    )}
                </div>
            </fieldset>

            <fieldset className="rounded-lg border p-4" disabled={!type}>
                <legend className="px-1 text-sm font-semibold">
                    6.B Details of leave
                </legend>
                <div className="grid gap-4 lg:grid-cols-2">
                    {leaveReasons.map(({ title, options }, index) => {
                        const enabled = Boolean(
                            type &&
                            (applicable[index]?.includes(
                                type.name.trim().toLowerCase(),
                            ) ??
                                true),
                        );
                        return (
                            <fieldset
                                key={title}
                                disabled={!enabled}
                                className={
                                    enabled
                                        ? 'space-y-2'
                                        : 'space-y-2 opacity-50'
                                }
                            >
                                <legend className="mb-2 text-sm font-medium">
                                    {title}
                                </legend>
                                {options.map(({ label, detail }) => {
                                    const selected = form.data.reason === label;
                                    return (
                                        <div
                                            key={label}
                                            className="grid gap-1 text-sm"
                                        >
                                            <label className="flex items-center gap-2">
                                                <input
                                                    type="radio"
                                                    name="leave_reason"
                                                    className="size-4 accent-primary"
                                                    required={enabled}
                                                    checked={selected}
                                                    onChange={() =>
                                                        form.setData({
                                                            ...form.data,
                                                            reason: label,
                                                            reason_details: '',
                                                        })
                                                    }
                                                />
                                                {label}
                                            </label>
                                            <Input
                                                aria-label={
                                                    label +
                                                    ' ' +
                                                    (detail || 'details')
                                                }
                                                placeholder={
                                                    detail ||
                                                    'Details (optional)'
                                                }
                                                className="ml-6 w-[calc(100%-1.5rem)]"
                                                disabled={!selected}
                                                maxLength={1900}
                                                value={
                                                    selected
                                                        ? form.data
                                                              .reason_details
                                                        : ''
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        'reason_details',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    );
                                })}
                            </fieldset>
                        );
                    })}
                </div>
            </fieldset>

            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <fieldset
                    className="space-y-3 rounded-lg border p-4"
                    disabled={!applicant}
                    id="leave-dates"
                    tabIndex={-1}
                >
                    <legend className="px-1 text-sm font-semibold">
                        {creditOnly ? 'Credits requested' : 'Leave dates'}
                    </legend>
                    {creditOnly ? (
                        <>
                            <label className="grid gap-1 text-sm">
                                Number of credits
                                <Input
                                    type="number"
                                    min="0.01"
                                    max="10000"
                                    step="0.01"
                                    required
                                    value={form.data.credits_requested}
                                    onChange={(event) =>
                                        form.setData(
                                            'credits_requested',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <p className="text-sm text-muted-foreground">
                                HR review is required for this credit request.
                            </p>
                        </>
                    ) : (
                        <>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => {
                                        setEditor('range');
                                        setFrom('');
                                        setTo('');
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
                                    }}
                                >
                                    Add single day
                                </Button>
                            </div>
                            {editor && (
                                <div className="flex flex-wrap items-end gap-2 rounded-lg bg-muted/60 p-3">
                                    <label className="grid gap-1 text-sm">
                                        {editor === 'range' ? 'From' : 'Date'}
                                        <Input
                                            type="date"
                                            value={from}
                                            onChange={(event) =>
                                                setFrom(event.target.value)
                                            }
                                        />
                                    </label>
                                    {editor === 'range' && (
                                        <label className="grid gap-1 text-sm">
                                            To
                                            <Input
                                                type="date"
                                                min={from}
                                                value={to}
                                                onChange={(event) =>
                                                    setTo(event.target.value)
                                                }
                                            />
                                        </label>
                                    )}
                                    <Button
                                        type="button"
                                        size="sm"
                                        disabled={
                                            checking ||
                                            !from ||
                                            (editor === 'range' &&
                                                (!to || to < from))
                                        }
                                        onClick={() =>
                                            void checkDates(quote.dates, {
                                                from,
                                                to:
                                                    editor === 'range'
                                                        ? to
                                                        : from,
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
                                <details
                                    open
                                    className="rounded-lg border p-3 text-sm"
                                >
                                    <summary>
                                        Skipped dates (
                                        {Object.keys(quote.skipped).length})
                                    </summary>
                                    <ul className="mt-2 max-h-40 space-y-1 overflow-auto">
                                        {Object.entries(quote.skipped).map(
                                            ([date, why]) => (
                                                <li key={date}>
                                                    {date} · {why}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                </details>
                            )}
                            {quote.dates.map((day) => (
                                <div
                                    key={day.date}
                                    className="grid grid-cols-[1fr_1fr_auto] items-center gap-2 text-sm"
                                >
                                    <time dateTime={day.date}>{day.date}</time>
                                    <select
                                        className={fieldClass}
                                        aria-label={day.date + ' portion'}
                                        value={day.portion}
                                        disabled={checking}
                                        onChange={(event) => {
                                            const portion = event.target
                                                .value as LeaveDate['portion'];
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
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        disabled={checking}
                                        aria-label={'Remove ' + day.date}
                                        onClick={() =>
                                            void checkDates(
                                                quote.dates.filter(
                                                    ({ date }) =>
                                                        date !== day.date,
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
                                            ? 'Add at least one leave date before submitting.'
                                            : 'Select an employee to add leave dates.'}
                                    </p>
                                )}
                            </div>
                            {source !== 'none' && (
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-0.5 size-4 accent-primary"
                                        checked={form.data.allow_unpaid}
                                        onChange={(event) =>
                                            form.setData(
                                                'allow_unpaid',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    Allow Leave Without Pay for days or portions
                                    beyond my available credits
                                </label>
                            )}
                        </>
                    )}
                    {dateError && (
                        <p role="alert" className="text-sm text-destructive">
                            {dateError}
                        </p>
                    )}
                </fieldset>

                {applicant && (
                    <aside className="rounded-lg border bg-muted/30 p-4">
                        <h3 className="mb-3 text-sm font-semibold">
                            {onBehalf ? 'Employee credits' : 'Your credits'}
                        </h3>
                        {creditSources.map((credit) => (
                            <div
                                key={credit}
                                className="space-y-1 pb-3 text-sm"
                            >
                                <p className="font-medium capitalize">
                                    {credit} leave
                                </p>
                                <dl className="grid grid-cols-[1fr_auto] gap-x-2">
                                    <dt>Balance</dt>
                                    <dd>{days(quote.balances[credit])}</dd>
                                    <dt>This application</dt>
                                    <dd>{days(charged[credit])}</dd>
                                    <dt>Remaining</dt>
                                    <dd>
                                        {days(
                                            quote.balances[credit] -
                                                charged[credit],
                                        )}
                                    </dd>
                                </dl>
                            </div>
                        ))}
                        {!creditOnly &&
                            source !== 'none' &&
                            requested > charged[source] && (
                                <p className="text-sm text-muted-foreground">
                                    {days(requested - charged[source])} days
                                    without pay
                                </p>
                            )}
                    </aside>
                )}
            </div>

            <fieldset
                className="flex flex-wrap gap-4 rounded-lg border p-4"
                disabled={!applicant}
            >
                <legend className="px-1 text-sm font-semibold">
                    6.D Commutation
                </legend>
                {[false, true].map((choice) => (
                    <label
                        className="flex items-center gap-2 text-sm"
                        key={String(choice)}
                    >
                        <input
                            type="radio"
                            name="commutation"
                            className="size-4 accent-primary"
                            checked={form.data.commutation === choice}
                            onChange={() => form.setData('commutation', choice)}
                        />
                        {choice ? 'Requested' : 'Not requested'}
                    </label>
                ))}
            </fieldset>

            {Object.entries(form.errors).length > 0 && (
                <ul role="alert" className="space-y-1 text-sm text-destructive">
                    {Object.entries(form.errors).map(([key, message]) => (
                        <li key={key}>{message}</li>
                    ))}
                </ul>
            )}
            <div className="flex flex-wrap gap-2">
                <LeaveFormPreviewDialog
                    draft={draft}
                    disabled={!applicant || checking}
                />
                <Button
                    type="submit"
                    disabled={
                        !applicant ||
                        checking ||
                        form.processing ||
                        !types.length
                    }
                >
                    {onBehalf ? 'Submit leave form' : 'Submit leave request'}
                </Button>
            </div>
        </form>
    );
}
