import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const times = [
    ['am_in', 'AM in'],
    ['am_out', 'AM out'],
    ['pm_in', 'PM in'],
    ['pm_out', 'PM out'],
] as const;

const dateFields = [
    ['effective_from', 'Effective from'],
    ['effective_to', 'Effective to'],
] as const;

type ScheduleForm = {
    am_in: string;
    am_out: string;
    pm_in: string;
    pm_out: string;
    grace_minutes: number;
    crosses_midnight: boolean;
    effective_from: string;
    effective_to: string | null;
    reason: string;
};

type Schedule = ScheduleForm & { id: number };
type Draft = {
    id: number;
    previous: Schedule | null;
    proposed: ScheduleForm | null;
    can_publish: boolean;
    can_discard: boolean;
};
type ImpactDay = {
    employee_id: number;
    work_date: string;
    status: string;
    schedule_source: string | null;
    am_in_at: string | null;
    am_out_at: string | null;
    pm_in_at: string | null;
    pm_out_at: string | null;
    late_minutes_am: number;
    late_minutes_pm: number;
    undertime_minutes: number;
};
type Impact = {
    employees_in_scope: number;
    days_changed: number;
    from: string;
    status_changes: Record<string, number>;
    examples: { before: ImpactDay | null; after: ImpactDay }[];
    preview: string;
};

function scheduleSummary(schedule: ScheduleForm) {
    return `${schedule.effective_from} to ${schedule.effective_to ?? 'ongoing'} | ${times
        .map(([field]) => schedule[field].slice(0, 5))
        .join(
            ' / ',
        )} | ${schedule.grace_minutes} min grace${schedule.crosses_midnight ? ' | overnight' : ''}${schedule.reason ? ` | ${schedule.reason}` : ''}`;
}

function daySummary(day: ImpactDay | null) {
    if (!day) return 'No daily record';

    const slots = [day.am_in_at, day.am_out_at, day.pm_in_at, day.pm_out_at]
        .map((value) => {
            if (!value) return 'Missing';

            return value.startsWith(day.work_date)
                ? value.slice(11, 16)
                : value.slice(0, 16);
        })
        .join(' / ');

    return `${day.status.replaceAll('_', ' ')}${day.schedule_source ? ` (${day.schedule_source})` : ''} | ${slots} | ${day.late_minutes_am + day.late_minutes_pm} min late | ${day.undertime_minutes} min undertime`;
}

const empty: ScheduleForm = {
    am_in: '',
    am_out: '',
    pm_in: '',
    pm_out: '',
    grace_minutes: 0,
    crosses_midnight: false,
    effective_from: '',
    effective_to: null,
    reason: '',
};

export default function WorkScheduleDialog({
    id,
    name,
    override = false,
    triggerLabel,
}: {
    id: number;
    name: string;
    override?: boolean;
    triggerLabel?: string;
}) {
    const [open, setOpen] = useState(false);
    const [history, setHistory] = useState<Schedule[]>([]);
    const [drafts, setDrafts] = useState<Draft[]>([]);
    const [impact, setImpact] = useState<{ id: number; value: Impact } | null>(
        null,
    );
    const [reviewError, setReviewError] = useState('');
    const [reviewing, setReviewing] = useState(false);
    const [loading, setLoading] = useState(false);
    const [loadError, setLoadError] = useState('');
    const [revision, setRevision] = useState(0);
    const [selected, setSelected] = useState<number | null>(null);
    const title = override ? 'Schedule override' : 'Work schedule';
    const url = `/hris/attendance/${override ? 'employee-overrides' : 'department-schedules'}/${id}`;
    const form = useForm<ScheduleForm>({ ...empty });

    useEffect(() => {
        if (!open) return;
        const controller = new AbortController();
        setLoading(true);
        setLoadError('');
        fetch(url, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) throw new Error();
                return response.json();
            })
            .then(({ published, drafts }) => {
                setHistory(published);
                setDrafts(drafts);
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setLoadError('Could not load schedules.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [open, revision, url]);

    function clear() {
        setSelected(null);
        form.setData({ ...empty });
        form.clearErrors();
    }

    function saved() {
        clear();
        setRevision((value) => value + 1);
    }

    async function preview(draft: Draft) {
        setReviewError('');
        setImpact(null);
        setReviewing(true);
        try {
            const response = await fetch(`${url}/drafts/${draft.id}/preview`, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            const data = await response.json();
            if (!response.ok)
                throw new Error(
                    data.message || 'Could not preview this draft.',
                );
            setImpact({ id: draft.id, value: data });
        } catch (error) {
            setReviewError(
                error instanceof Error
                    ? error.message
                    : 'Could not preview this draft.',
            );
        } finally {
            setReviewing(false);
        }
    }

    async function resolveDraft(draft: Draft, token?: string) {
        setReviewError('');
        setReviewing(true);
        try {
            const csrf = document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='));
            const response = await fetch(
                `${url}/drafts/${draft.id}${token ? '/publish' : ''}`,
                {
                    method: token ? 'POST' : 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': decodeURIComponent(
                            csrf?.slice('XSRF-TOKEN='.length) ?? '',
                        ),
                    },
                    body: token
                        ? JSON.stringify({ preview: token })
                        : undefined,
                },
            );
            if (!response.ok) {
                const data = await response.json();
                throw new Error(
                    data.message || 'Could not resolve this draft.',
                );
            }
            setImpact(null);
            saved();
            if (token) router.reload();
        } catch (error) {
            setImpact(null);
            setReviewError(
                error instanceof Error
                    ? error.message
                    : 'Could not resolve this draft.',
            );
        } finally {
            setReviewing(false);
        }
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" size="sm" variant="outline">
                    {triggerLabel ?? (override ? title : 'Edit schedule')}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[85dvh] overflow-y-auto sm:max-w-2xl">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>
                    {name}. Drafts take effect after HRMO Head approval.
                </DialogDescription>
                <form
                    className="grid grid-cols-2 gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const options = {
                            preserveScroll: true,
                            onSuccess: saved,
                        };
                        if (selected === null) form.post(url, options);
                        else form.put(`${url}/${selected}`, options);
                    }}
                >
                    {[...times, ...dateFields].map(([key, label]) => (
                        <label className="grid gap-1 text-sm" key={key}>
                            {label}
                            <Input
                                required={key !== 'effective_to'}
                                type={
                                    key.startsWith('effective_')
                                        ? 'date'
                                        : 'time'
                                }
                                value={form.data[key] ?? ''}
                                onChange={(event) =>
                                    form.setData(key, event.target.value)
                                }
                            />
                            {form.errors[key] && (
                                <span role="alert" className="text-destructive">
                                    {form.errors[key]}
                                </span>
                            )}
                        </label>
                    ))}
                    <label className="grid gap-1 text-sm">
                        Grace minutes
                        <Input
                            required
                            type="number"
                            min={0}
                            max={1440}
                            value={form.data.grace_minutes}
                            onChange={(event) =>
                                form.setData(
                                    'grace_minutes',
                                    Number(event.target.value),
                                )
                            }
                        />
                        {form.errors.grace_minutes && (
                            <span role="alert" className="text-destructive">
                                {form.errors.grace_minutes}
                            </span>
                        )}
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.crosses_midnight}
                            onChange={(event) =>
                                form.setData(
                                    'crosses_midnight',
                                    event.target.checked,
                                )
                            }
                        />
                        Crosses midnight
                    </label>
                    {form.errors.crosses_midnight && (
                        <p
                            role="alert"
                            className="col-span-2 text-sm text-destructive"
                        >
                            {form.errors.crosses_midnight}
                        </p>
                    )}
                    {override && (
                        <label className="col-span-2 grid gap-1 text-sm">
                            Reason
                            <Input
                                required
                                maxLength={255}
                                value={form.data.reason}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                            />
                            {form.errors.reason && (
                                <span role="alert" className="text-destructive">
                                    {form.errors.reason}
                                </span>
                            )}
                        </label>
                    )}
                    <div className="col-span-2 flex flex-wrap gap-2">
                        <Button type="submit" disabled={form.processing}>
                            {selected === null
                                ? 'Submit new schedule'
                                : 'Submit schedule changes'}
                        </Button>
                        {selected !== null && (
                            <>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={clear}
                                    disabled={form.processing}
                                >
                                    Cancel edit
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    disabled={form.processing}
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                'Submit removal of this schedule for review?',
                                            )
                                        ) {
                                            form.delete(`${url}/${selected}`, {
                                                preserveScroll: true,
                                                onSuccess: saved,
                                            });
                                        }
                                    }}
                                >
                                    Propose removal
                                </Button>
                            </>
                        )}
                    </div>
                </form>
                <section className="space-y-2 border-t pt-3">
                    <h3 className="text-sm font-semibold">
                        Drafts awaiting review
                    </h3>
                    {reviewError && (
                        <p role="alert" className="text-sm text-destructive">
                            {reviewError}
                        </p>
                    )}
                    {!loading && drafts.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No pending drafts.
                        </p>
                    )}
                    {drafts.map((draft) => (
                        <div
                            key={draft.id}
                            className="space-y-2 rounded-md border p-2 text-sm"
                        >
                            <p className="font-medium">
                                {draft.proposed
                                    ? draft.previous
                                        ? 'Schedule change'
                                        : 'New schedule'
                                    : 'Schedule removal'}
                            </p>
                            {draft.previous && (
                                <p>
                                    Published: {scheduleSummary(draft.previous)}
                                </p>
                            )}
                            {draft.proposed && (
                                <p>
                                    Proposed: {scheduleSummary(draft.proposed)}
                                </p>
                            )}
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={reviewing}
                                    onClick={() => preview(draft)}
                                >
                                    Preview impact
                                </Button>
                                {draft.can_discard && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        disabled={reviewing}
                                        onClick={() => resolveDraft(draft)}
                                    >
                                        Discard draft
                                    </Button>
                                )}
                            </div>
                            {impact?.id === draft.id && (
                                <div className="space-y-2" aria-live="polite">
                                    <p>
                                        {impact.value.days_changed}{' '}
                                        employee-days changed across{' '}
                                        {impact.value.employees_in_scope}{' '}
                                        employees in scope, checked from{' '}
                                        {impact.value.from}.
                                    </p>
                                    {Object.entries(
                                        impact.value.status_changes,
                                    ).map(([change, count]) => (
                                        <p key={change}>
                                            {change.replaceAll('_', ' ')} |{' '}
                                            {count}
                                        </p>
                                    ))}
                                    {impact.value.examples.length > 0 && (
                                        <ul className="space-y-2">
                                            {impact.value.examples.map(
                                                ({ before, after }) => (
                                                    <li
                                                        key={`${after.employee_id}-${after.work_date}`}
                                                    >
                                                        <p>
                                                            Employee #
                                                            {after.employee_id}{' '}
                                                            | {after.work_date}
                                                        </p>
                                                        <p>
                                                            Before:{' '}
                                                            {daySummary(before)}
                                                        </p>
                                                        <p>
                                                            After:{' '}
                                                            {daySummary(after)}
                                                        </p>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    )}
                                    {draft.can_publish && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            disabled={reviewing}
                                            onClick={() =>
                                                resolveDraft(
                                                    draft,
                                                    impact.value.preview,
                                                )
                                            }
                                        >
                                            Approve and publish
                                        </Button>
                                    )}
                                </div>
                            )}
                        </div>
                    ))}
                </section>
                <section className="space-y-2 border-t pt-3">
                    <h3 className="text-sm font-semibold">Schedule history</h3>
                    {loading && (
                        <p role="status" className="text-sm">
                            Loading schedules…
                        </p>
                    )}
                    {loadError && (
                        <p role="alert" className="text-sm text-destructive">
                            {loadError}
                        </p>
                    )}
                    {!loading && !loadError && history.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No schedules yet.
                        </p>
                    )}
                    {!loading &&
                        !loadError &&
                        history.map((schedule) => (
                            <div
                                key={schedule.id}
                                className="flex flex-wrap items-center justify-between gap-2 rounded-md border p-2 text-sm"
                            >
                                <div>
                                    <p>
                                        {schedule.effective_from} to{' '}
                                        {schedule.effective_to ?? 'ongoing'}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {schedule.am_in.slice(0, 5)}–
                                        {schedule.am_out.slice(0, 5)} /{' '}
                                        {schedule.pm_in.slice(0, 5)}–
                                        {schedule.pm_out.slice(0, 5)}
                                        {schedule.crosses_midnight &&
                                            ' · overnight'}
                                    </p>
                                    {schedule.reason && (
                                        <p>{schedule.reason}</p>
                                    )}
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={form.processing}
                                    onClick={() => {
                                        setSelected(schedule.id);
                                        form.clearErrors();
                                        form.setData({
                                            am_in: schedule.am_in.slice(0, 5),
                                            am_out: schedule.am_out.slice(0, 5),
                                            pm_in: schedule.pm_in.slice(0, 5),
                                            pm_out: schedule.pm_out.slice(0, 5),
                                            grace_minutes:
                                                schedule.grace_minutes,
                                            crosses_midnight:
                                                schedule.crosses_midnight,
                                            effective_from:
                                                schedule.effective_from,
                                            effective_to: schedule.effective_to,
                                            reason: schedule.reason ?? '',
                                        });
                                    }}
                                >
                                    Edit
                                </Button>
                            </div>
                        ))}
                </section>
            </DialogContent>
        </Dialog>
    );
}
