import { useForm } from '@inertiajs/react';
import LeaveFormPreviewDialog, {
    leaveReasons,
    type LeaveDraft,
} from '@/components/leave-form-preview-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type RecordDate = {
    id: number;
    date: string;
    portion: 'whole' | 'am' | 'pm';
    day_type?: string;
    credit_value?: string | number;
    status: 'pending' | 'approved' | 'rejected' | 'cancelled';
    reason: string | null;
    cancellation_reason: string | null;
    paid_units: number;
};

export type LeaveRecord = Omit<LeaveDraft, 'reasonDetails'> & {
    dates: RecordDate[];
    filedOnBehalf: boolean;
    lateFiled: boolean;
    canRecommend: boolean;
    canFinalize: boolean;
    approvalBlockedReason?: string | null;
    canCancel: boolean;
};

const dayLabel = ({ date, portion, day_type, credit_value }: RecordDate) => {
    if (day_type && credit_value != null) {
        const schedule = day_type.startsWith('four_day_week')
            ? '4-day week'
            : 'Regular';
        const half = portion === 'whole' ? '' : ' ' + portion.toUpperCase();
        return `${date} · ${schedule}${half} (${Number(credit_value)})`;
    }
    return (
        date + (portion === 'whole' ? '' : ' (' + portion.toUpperCase() + ')')
    );
};

export function LeaveRecordTags({ record }: { record: LeaveRecord }) {
    return (
        <span className="flex flex-wrap gap-1">
            {record.filedOnBehalf && (
                <span className="rounded-full bg-muted px-2 py-1 text-xs">
                    Filed on behalf
                </span>
            )}
            {record.lateFiled && (
                <span className="rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-950">
                    Late filed
                </span>
            )}
        </span>
    );
}

export default function LeaveRecordDetails({
    record,
    id,
    status,
}: {
    record: LeaveRecord;
    id: number;
    status: string;
}) {
    const pending = record.dates.filter((day) => day.status === 'pending');
    const active = record.dates.filter(
        (day) => day.status === 'approved' || day.status === 'pending',
    );
    const base = '/hris/leave-applications/' + id;
    const recommend = useForm({ recommendation: 'approval', remarks: '' });
    const finalize = useForm({
        decision: '',
        reason: '',
        dates: pending.map((day) => ({ id: day.id, status: '', reason: '' })),
    });
    const cancel = useForm({ date_id: '', reason: '' });
    const approving = record.creditOnly
        ? finalize.data.decision === 'approved'
        : pending.length > 0 &&
          finalize.data.dates.every(({ status }) => status === 'approved');
    const reason = leaveReasons
        .flatMap(({ options }) => options)
        .find(
            ({ label }) =>
                record.reason === label ||
                record.reason.startsWith(label + ' - '),
        )?.label;
    const draft = {
        ...record,
        reason: reason ?? 'Other reason',
        reasonDetails: reason
            ? record.reason.slice(reason.length + 3)
            : record.reason,
    };

    return (
        <LeaveFormPreviewDialog
            draft={draft}
            submitted={{
                status,
                actions: (
                    <div className="space-y-4">
                        <LeaveRecordTags record={record} />
                        {record.approvalBlockedReason && (
                            <div
                                role="status"
                                className="rounded-lg border bg-muted/40 p-3 text-sm"
                            >
                                <p className="font-semibold">
                                    Approval unavailable
                                </p>
                                <p>{record.approvalBlockedReason}</p>
                            </div>
                        )}
                        {record.dates.length > 0 && (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-b">
                                            <th className="p-2">Leave date</th>
                                            <th className="p-2">Decision</th>
                                            <th className="p-2">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {record.dates.map((day) => (
                                            <tr
                                                className="border-b"
                                                key={day.id}
                                            >
                                                <td className="p-2">
                                                    {dayLabel(day)}
                                                </td>
                                                <td className="p-2 capitalize">
                                                    {day.status}
                                                </td>
                                                <td className="p-2">
                                                    {day.cancellation_reason ??
                                                        day.reason ??
                                                        (day.status ===
                                                        'approved'
                                                            ? day.paid_units /
                                                                  1000 +
                                                              ' days with pay'
                                                            : '—')}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        {record.canRecommend && (
                            <details className="rounded-lg border p-3">
                                <summary className="cursor-pointer text-sm font-medium">
                                    7.B Recommendation (optional)
                                </summary>
                                <form
                                    className="mt-3 space-y-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        recommend.post(base + '/recommend', {
                                            preserveScroll: true,
                                        });
                                    }}
                                >
                                    <label className="grid gap-1 text-sm">
                                        Recommendation
                                        <select
                                            className="rounded-lg border bg-background p-2"
                                            aria-label="Recommendation"
                                            value={
                                                recommend.data.recommendation
                                            }
                                            onChange={(event) =>
                                                recommend.setData(
                                                    'recommendation',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="approval">
                                                For approval
                                            </option>
                                            <option value="disapproval">
                                                For disapproval
                                            </option>
                                        </select>
                                    </label>
                                    <label className="grid gap-1 text-sm">
                                        Recommendation remarks
                                        <textarea
                                            className="rounded-lg border bg-background p-2"
                                            value={recommend.data.remarks}
                                            maxLength={1000}
                                            required={
                                                recommend.data
                                                    .recommendation ===
                                                'disapproval'
                                            }
                                            onChange={(event) =>
                                                recommend.setData(
                                                    'remarks',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </label>
                                    <FormErrors errors={recommend.errors} />
                                    <Button
                                        size="sm"
                                        disabled={recommend.processing}
                                    >
                                        Save recommendation
                                    </Button>
                                </form>
                            </details>
                        )}
                        {record.canFinalize && (
                            <form
                                className="space-y-3"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    finalize.post(base + '/review', {
                                        preserveScroll: true,
                                    });
                                }}
                            >
                                <h3 className="text-sm font-semibold">
                                    7.C and 7.D Final decision
                                </h3>
                                {record.creditOnly ? (
                                    <Decision
                                        label="Application decision"
                                        value={finalize.data.decision}
                                        reason={finalize.data.reason}
                                        setValue={(value) =>
                                            finalize.setData('decision', value)
                                        }
                                        setReason={(value) =>
                                            finalize.setData('reason', value)
                                        }
                                    />
                                ) : (
                                    pending.map((day, index) => (
                                        <Decision
                                            key={day.id}
                                            label={dayLabel(day)}
                                            value={
                                                finalize.data.dates[index]
                                                    ?.status ?? ''
                                            }
                                            reason={
                                                finalize.data.dates[index]
                                                    ?.reason ?? ''
                                            }
                                            setValue={(status) =>
                                                finalize.setData(
                                                    'dates',
                                                    finalize.data.dates.map(
                                                        (row) =>
                                                            row.id === day.id
                                                                ? {
                                                                      ...row,
                                                                      status,
                                                                  }
                                                                : row,
                                                    ),
                                                )
                                            }
                                            setReason={(reason) =>
                                                finalize.setData(
                                                    'dates',
                                                    finalize.data.dates.map(
                                                        (row) =>
                                                            row.id === day.id
                                                                ? {
                                                                      ...row,
                                                                      reason,
                                                                  }
                                                                : row,
                                                    ),
                                                )
                                            }
                                        />
                                    ))
                                )}
                                <FormErrors errors={finalize.errors} />
                                <Button
                                    size="sm"
                                    disabled={finalize.processing}
                                >
                                    {approving
                                        ? 'Approve leave'
                                        : 'Finalize decisions'}
                                </Button>
                            </form>
                        )}
                        {record.canCancel && (
                            <details className="rounded-lg border p-3">
                                <summary className="cursor-pointer text-sm font-medium">
                                    Cancel leave
                                </summary>
                                <form
                                    className="mt-3 space-y-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        cancel.post(base + '/cancel', {
                                            preserveScroll: true,
                                            onSuccess: () => cancel.reset(),
                                        });
                                    }}
                                >
                                    <label className="grid gap-1 text-sm">
                                        Cancel
                                        <select
                                            className="rounded-lg border bg-background p-2"
                                            aria-label="Cancel"
                                            value={cancel.data.date_id}
                                            onChange={(event) =>
                                                cancel.setData(
                                                    'date_id',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Whole application
                                            </option>
                                            {active.map((day) => (
                                                <option
                                                    key={day.id}
                                                    value={day.id}
                                                >
                                                    {dayLabel(day)}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                    <label className="grid gap-1 text-sm">
                                        Cancellation reason
                                        <textarea
                                            className="rounded-lg border bg-background p-2"
                                            required
                                            maxLength={1000}
                                            value={cancel.data.reason}
                                            onChange={(event) =>
                                                cancel.setData(
                                                    'reason',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </label>
                                    <FormErrors errors={cancel.errors} />
                                    <Button
                                        size="sm"
                                        variant="destructive"
                                        disabled={cancel.processing}
                                    >
                                        Confirm cancellation
                                    </Button>
                                </form>
                            </details>
                        )}
                    </div>
                ),
            }}
        />
    );
}

export function Decision({
    label,
    value,
    reason,
    setValue,
    setReason,
}: {
    label: string;
    value: string;
    reason: string;
    setValue: (value: string) => void;
    setReason: (value: string) => void;
}) {
    return (
        <div className="grid gap-2 sm:grid-cols-2">
            <label className="grid gap-1 text-sm">
                {label}
                <select
                    required
                    className="rounded-lg border bg-background p-2"
                    aria-label={label}
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                >
                    <option value="">Choose decision</option>
                    <option value="approved">Approve</option>
                    <option value="rejected">Reject</option>
                </select>
            </label>
            {value === 'rejected' && (
                <label className="grid gap-1 text-sm">
                    Rejection reason
                    <Input
                        required
                        maxLength={1000}
                        value={reason}
                        onChange={(event) => setReason(event.target.value)}
                    />
                </label>
            )}
        </div>
    );
}

export function FormErrors({ errors }: { errors: Record<string, string> }) {
    if (Object.keys(errors).length === 0) return null;

    return (
        <ul role="alert" className="text-sm text-destructive">
            {Object.entries(errors).map(([key, message]) => (
                <li key={key}>{message}</li>
            ))}
        </ul>
    );
}
