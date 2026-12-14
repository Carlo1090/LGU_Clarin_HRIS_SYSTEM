import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { LeaveApplicant } from '@/components/leave-form-preview-dialog';
import RequestDatesCard, {
    quoteRequest,
    type RequestDate,
    type RequestDateQuote,
} from '@/components/request-dates-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const emptyQuote: RequestDateQuote = {
    dates: [],
    skipped: {},
    days: 0,
    inclusive: '',
};

export default function TravelRequestForm({
    applicant,
    employeeId,
    onBehalf,
    independentReview,
}: {
    applicant: LeaveApplicant | null;
    employeeId?: number;
    onBehalf: boolean;
    independentReview: boolean;
}) {
    const form = useForm({
        employee_id: employeeId,
        location: '',
        purpose: '',
        dates: [] as RequestDate[],
    });
    const [quote, setQuote] = useState(emptyQuote);
    const [dateError, setDateError] = useState('');
    const [checking, setChecking] = useState(false);
    const request = useRef<AbortController | null>(null);
    useEffect(() => () => request.current?.abort(), []);

    async function checkDates(
        dates: RequestDate[],
        range?: { from: string; to: string },
    ) {
        request.current?.abort();
        const controller = new AbortController();
        request.current = controller;
        setChecking(true);
        setDateError('');
        try {
            const result = await quoteRequest<RequestDateQuote>(
                dates,
                employeeId,
                range,
                controller.signal,
                'travel',
            );
            if (controller.signal.aborted) return false;
            setQuote((current) => ({
                ...result,
                skipped: range ? result.skipped : current.skipped,
            }));
            form.setData('dates', result.dates);
            form.clearErrors('dates');
            return true;
        } catch (error) {
            if (!controller.signal.aborted)
                setDateError(
                    error instanceof Error
                        ? error.message
                        : 'Travel dates could not be checked.',
                );
            return false;
        } finally {
            if (!controller.signal.aborted) setChecking(false);
        }
    }

    function reset() {
        form.resetAndClearErrors();
        setDateError('');
        setQuote(emptyQuote);
    }

    return (
        <form
            className="space-y-5"
            onSubmit={(event) => {
                event.preventDefault();
                if (checking || !applicant) return;
                if (!quote.dates.length) {
                    setDateError(
                        'Add at least one travel date before submitting.',
                    );
                    document.getElementById('travel-dates')?.focus();
                    return;
                }
                form.post(
                    onBehalf
                        ? '/hris/travel-requests/on-behalf'
                        : '/hris/portal/my-travel-requests',
                    {
                        preserveScroll: true,
                        onSuccess: reset,
                    },
                );
            }}
        >
            {onBehalf ? (
                <>
                    <span className="inline-block rounded-full bg-muted px-3 py-1 text-sm font-medium">
                        Filed by: You, on behalf of the employee
                    </span>
                    {independentReview && (
                        <p className="text-sm text-muted-foreground">
                            Another reviewer must make the final decision.
                        </p>
                    )}
                </>
            ) : (
                <label className="grid gap-1 text-sm font-medium">
                    Employee
                    <Input
                        readOnly
                        value={
                            applicant
                                ? [
                                      applicant.firstName,
                                      applicant.middleName,
                                      applicant.lastName,
                                      applicant.suffix,
                                  ]
                                      .filter(Boolean)
                                      .join(' ')
                                : ''
                        }
                    />
                </label>
            )}
            <fieldset
                disabled={!applicant}
                className="grid gap-4 rounded-lg border p-4"
            >
                <label className="grid gap-1 text-sm font-medium">
                    Location
                    <Input
                        required
                        maxLength={255}
                        value={form.data.location}
                        onChange={(event) =>
                            form.setData('location', event.target.value)
                        }
                    />
                </label>
                <label className="grid gap-1 text-sm font-medium">
                    Purpose
                    <textarea
                        aria-label="Purpose"
                        required
                        maxLength={2000}
                        className="min-h-20 rounded-lg border bg-background p-2"
                        value={form.data.purpose}
                        onChange={(event) =>
                            form.setData('purpose', event.target.value)
                        }
                    />
                </label>
            </fieldset>
            <RequestDatesCard
                kind="travel"
                applicant={!!applicant}
                quote={quote}
                checking={checking}
                checkDates={checkDates}
                dateError={dateError}
            />
            {Object.keys(form.errors).length > 0 && (
                <ul role="alert" className="space-y-1 text-sm text-destructive">
                    {Object.entries(form.errors).map(([key, message]) => (
                        <li key={key}>{message}</li>
                    ))}
                </ul>
            )}
            <div className="flex flex-wrap gap-2">
                <Button
                    type="submit"
                    disabled={!applicant || checking || form.processing}
                >
                    {onBehalf ? 'Submit travel form' : 'Submit travel request'}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={form.processing || checking}
                    onClick={() => {
                        if (
                            !form.isDirty ||
                            window.confirm('Discard this travel draft?')
                        )
                            reset();
                    }}
                >
                    Cancel
                </Button>
            </div>
        </form>
    );
}
