import { useForm } from '@inertiajs/react';
import { Decision, FormErrors } from '@/components/leave-record-details';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type TravelDate = {
    id: number;
    date: string;
    portion: string;
    status: string;
    reason: string | null;
    cancellation_reason: string | null;
};

export type TravelRecord = {
    id: number;
    reference: string;
    employee: string;
    location: string;
    purpose: string;
    status: string;
    dateLabel: string;
    days: number;
    dates: TravelDate[];
    filedOnBehalf: boolean;
    filedBy: string | null;
    recommendation: string | null;
    recommendationRemarks: string | null;
    canRecommend: boolean;
    canReview: boolean;
    canCancel: boolean;
    reviewNotice: string | null;
};

const label = (day: TravelDate) =>
    day.date +
    (day.portion === 'whole' ? '' : ' (' + day.portion.toUpperCase() + ')');
const status = (value: string) =>
    value === 'hr_validated' ? 'Recommended' : value.replaceAll('_', ' ');

export default function TravelRecordDetails({
    record,
}: {
    record: TravelRecord;
}) {
    const pending = record.dates.filter((date) => date.status === 'pending');
    const recommendation = useForm({ recommendation: 'approval', remarks: '' });
    const review = useForm({
        dates: pending.map(({ id }) => ({ id, status: '', reason: '' })),
    });
    const cancellation = useForm({ date_id: '', reason: '' });
    const base = '/hris/travel-requests/' + record.id;

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button size="sm" variant="secondary">
                    Record details
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogTitle>Travel request {record.reference}</DialogTitle>
                <DialogDescription className="capitalize">
                    {status(record.status)}
                </DialogDescription>
                {record.filedOnBehalf && (
                    <p className="w-fit rounded-full bg-muted px-3 py-1 text-sm">
                        Filed on behalf
                        {record.filedBy ? ' · Filed by ' + record.filedBy : ''}
                    </p>
                )}
                <dl className="grid grid-cols-[auto_1fr] gap-x-3 gap-y-2 text-sm">
                    <dt>Employee</dt>
                    <dd className="font-medium">{record.employee}</dd>
                    <dt>Location</dt>
                    <dd className="wrap-anywhere">{record.location}</dd>
                    <dt>Purpose</dt>
                    <dd className="wrap-anywhere whitespace-pre-wrap">
                        {record.purpose}
                    </dd>
                    <dt>Days</dt>
                    <dd>{record.days}</dd>
                    {record.recommendation && (
                        <>
                            <dt>Recommendation</dt>
                            <dd>
                                For {record.recommendation}
                                {record.recommendationRemarks && (
                                    <p>{record.recommendationRemarks}</p>
                                )}
                            </dd>
                        </>
                    )}
                </dl>
                {record.reviewNotice && (
                    <p
                        role="status"
                        className="rounded-lg border bg-muted/40 p-3 text-sm"
                    >
                        {record.reviewNotice}
                    </p>
                )}
                {record.dates.length ? (
                    <table className="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
                        <thead>
                            <tr className="border-b">
                                <th scope="col">Travel date</th>
                                <th scope="col">Decision</th>
                                <th scope="col">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            {record.dates.map((day) => (
                                <tr key={day.id} className="border-b">
                                    <td>{label(day)}</td>
                                    <td className="capitalize">
                                        {status(day.status)}
                                    </td>
                                    <td>
                                        {day.cancellation_reason ||
                                            day.reason ||
                                            '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                ) : (
                    <p className="text-sm">{record.dateLabel}</p>
                )}
                {record.canRecommend && (
                    <form
                        className="grid gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            recommendation.post(base + '/recommend', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <label className="grid gap-1 text-sm">
                            Recommendation (optional)
                            <select
                                aria-label="Recommendation"
                                className="rounded-lg border bg-background p-2"
                                value={recommendation.data.recommendation}
                                onChange={(event) =>
                                    recommendation.setData(
                                        'recommendation',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="approval">For approval</option>
                                <option value="disapproval">
                                    For disapproval
                                </option>
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm">
                            Recommendation remarks
                            <Input
                                maxLength={1000}
                                value={recommendation.data.remarks}
                                required={
                                    recommendation.data.recommendation ===
                                    'disapproval'
                                }
                                onChange={(event) =>
                                    recommendation.setData(
                                        'remarks',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                        <FormErrors errors={recommendation.errors} />
                        <Button
                            className="w-fit"
                            size="sm"
                            disabled={recommendation.processing}
                        >
                            Save recommendation
                        </Button>
                    </form>
                )}
                {record.canReview && (
                    <form
                        className="grid gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            review.post(base + '/review', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <h3 className="text-sm font-semibold">
                            Decide each travel date
                        </h3>
                        {pending.map((day, index) => (
                            <Decision
                                key={day.id}
                                label={label(day)}
                                value={review.data.dates[index]?.status ?? ''}
                                reason={review.data.dates[index]?.reason ?? ''}
                                setValue={(status) =>
                                    review.setData(
                                        'dates',
                                        review.data.dates.map((date) =>
                                            date.id === day.id
                                                ? { ...date, status }
                                                : date,
                                        ),
                                    )
                                }
                                setReason={(reason) =>
                                    review.setData(
                                        'dates',
                                        review.data.dates.map((date) =>
                                            date.id === day.id
                                                ? { ...date, reason }
                                                : date,
                                        ),
                                    )
                                }
                            />
                        ))}
                        <FormErrors errors={review.errors} />
                        <Button
                            className="w-fit"
                            size="sm"
                            disabled={review.processing}
                        >
                            {review.data.dates.length > 0 &&
                            review.data.dates.every(
                                (day) => day.status === 'approved',
                            )
                                ? 'Approve travel'
                                : 'Save travel decisions'}
                        </Button>
                    </form>
                )}
                {record.canCancel && (
                    <details className="rounded-lg border p-3">
                        <summary className="cursor-pointer text-sm font-medium">
                            Cancel travel
                        </summary>
                        <form
                            className="mt-3 grid gap-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                cancellation.post(base + '/cancel', {
                                    preserveScroll: true,
                                    onSuccess: () => cancellation.reset(),
                                });
                            }}
                        >
                            <label className="grid gap-1 text-sm">
                                Cancel dates
                                <select
                                    aria-label="Cancel dates"
                                    className="rounded-lg border bg-background p-2"
                                    value={cancellation.data.date_id}
                                    onChange={(event) =>
                                        cancellation.setData(
                                            'date_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">All approved dates</option>
                                    {record.dates
                                        .filter(
                                            (day) => day.status === 'approved',
                                        )
                                        .map((day) => (
                                            <option key={day.id} value={day.id}>
                                                {label(day)}
                                            </option>
                                        ))}
                                </select>
                            </label>
                            <label className="grid gap-1 text-sm">
                                Cancellation reason
                                <Input
                                    required
                                    maxLength={1000}
                                    value={cancellation.data.reason}
                                    onChange={(event) =>
                                        cancellation.setData(
                                            'reason',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <FormErrors errors={cancellation.errors} />
                            <Button
                                className="w-fit"
                                size="sm"
                                variant="destructive"
                                disabled={cancellation.processing}
                            >
                                Confirm cancellation
                            </Button>
                        </form>
                    </details>
                )}
            </DialogContent>
        </Dialog>
    );
}
