import { useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type RequestDate = { date: string; portion: 'whole' | 'am' | 'pm' };
export type RequestDateQuote = {
    dates: RequestDate[];
    skipped: Record<string, string>;
    days: number;
    inclusive: string;
};

export async function quoteRequest<T extends RequestDateQuote>(
    dates: RequestDate[],
    employeeId: number | undefined,
    range: { from: string; to: string } | undefined,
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
            dates,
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

export default function RequestDatesCard({
    kind,
    applicant,
    quote,
    checking,
    checkDates,
    dateError,
    children,
}: {
    kind: 'leave' | 'travel';
    applicant: boolean;
    quote: RequestDateQuote;
    checking: boolean;
    checkDates: (
        dates: RequestDate[],
        range?: { from: string; to: string },
    ) => Promise<boolean>;
    dateError: string;
    children?: ReactNode;
}) {
    const [editor, setEditor] = useState<'range' | 'single' | null>(null);
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');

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
