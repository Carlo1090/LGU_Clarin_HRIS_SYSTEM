import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DailyTimeRecordPreview, {
    type DailyTimeRecordData,
} from '@/components/daily-time-record-preview';
import PersonAvatar from '@/components/person-avatar';
import { Button } from '@/components/ui/button';
import { attendanceStatusLabel } from '@/lib/attendance-status';

export default function DailyTimeRecord(data: DailyTimeRecordData) {
    const { errors } = usePage().props;

    return (
        <main
            className={`workspace-dtr mx-auto p-4 sm:p-8 print:max-w-none print:p-0 ${data.workspace ? 'min-h-screen max-w-6xl bg-muted/50 print:min-h-0 print:bg-white' : 'max-w-3xl'}`}
        >
            <Head title="Daily Time Record" />
            {data.workspace ? (
                <EmployeeDtr
                    key={`${data.previewUrl}-${data.month}-${data.period}`}
                    data={data}
                    error={errors.month || errors.period}
                />
            ) : (
                <DailyTimeRecordPreview
                    {...data}
                    error={errors.month || errors.period}
                />
            )}
        </main>
    );
}

function EmployeeDtr({
    data,
    error,
}: {
    data: DailyTimeRecordData;
    error?: string;
}) {
    const { workspace, punchTimes = {}, records, month, period } = data;
    const reviewDays = Object.entries(workspace?.reviewDays ?? {});
    const { url } = usePage();
    const requestedDay = Number(
        new URLSearchParams(url.split('?')[1]).get('day'),
    );
    const monthEnd = month
        ? new Date(
              Number(month.slice(0, 4)),
              Number(month.slice(5)),
              0,
          ).getDate()
        : 31;
    const dayInPeriod =
        Number.isInteger(requestedDay) &&
        requestedDay >= (period === 'second' ? 16 : 1) &&
        requestedDay <= (period === 'first' ? 15 : monthEnd);
    const [day, setDay] = useState(
        dayInPeriod
            ? requestedDay
            : Number(
                  reviewDays[0]?.[0].slice(-2) ??
                      Object.keys(punchTimes).at(-1) ??
                      (period === 'second' ? 16 : 1),
              ),
    );
    const date = `${month}-${String(day).padStart(2, '0')}`;
    const dateLabel = new Date(`${date}T00:00:00`).toLocaleDateString('en-PH', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
    const punches = punchTimes[day] ?? [];
    const record = records[day];

    return (
        <DailyTimeRecordPreview
            {...data}
            error={error}
            selectedDay={day}
            onSelectDay={setDay}
            sidebar={
                <aside className="space-y-4 text-sm print:hidden">
                    <section className="rounded-md border bg-card p-4">
                        <div className="mb-4 flex items-center gap-3">
                            <PersonAvatar name={data.name} />
                            <h2 className="font-semibold">{data.name}</h2>
                        </div>
                        <dl className="grid grid-cols-2 gap-3">
                            <div>
                                <dt className="text-muted-foreground">
                                    Employee no.
                                </dt>
                                <dd>{workspace?.employeeNumber}</dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">
                                    Bio ID
                                </dt>
                                <dd>{workspace?.biometricId ?? 'Unlinked'}</dd>
                            </div>
                            <div className="col-span-2">
                                <dt className="text-muted-foreground">
                                    Department
                                </dt>
                                <dd>{workspace?.department ?? 'Unassigned'}</dd>
                            </div>
                        </dl>
                    </section>
                    <div className="grid grid-cols-2 gap-3">
                        <div className="rounded-md border bg-card p-3">
                            <strong className="block text-xl">
                                {Object.keys(punchTimes).length}
                            </strong>
                            Days with punches
                        </div>
                        <div className="rounded-md border bg-card p-3">
                            <strong className="block text-xl">
                                {reviewDays.length}
                            </strong>
                            Days to check
                        </div>
                    </div>
                    {reviewDays.length > 0 && (
                        <section className="rounded-md border border-amber-500/40 bg-amber-500/10 p-4">
                            <h2 className="font-semibold">
                                Attendance needs review
                            </h2>
                            <p className="mt-1">
                                Check the raw punches for the highlighted days.
                            </p>
                            <ul className="mt-2 flex flex-wrap gap-2">
                                {reviewDays.map(([date, status]) => (
                                    <li key={date}>
                                        <button
                                            type="button"
                                            className="cursor-pointer underline"
                                            onClick={() =>
                                                setDay(Number(date.slice(-2)))
                                            }
                                        >
                                            Day {Number(date.slice(-2))} ·{' '}
                                            {status === 'leave_with_punches'
                                                ? 'Leave with punches'
                                                : status ===
                                                    'travel_with_punches'
                                                  ? 'Travel with punches'
                                                  : status ===
                                                      'leave_travel_conflict'
                                                    ? 'Overlapping leave and travel approvals'
                                                    : attendanceStatusLabel(
                                                          status,
                                                      )}
                                        </button>
                                    </li>
                                ))}
                            </ul>
                            {workspace?.importUrl && (
                                <Button asChild size="sm" className="mt-3">
                                    <Link href={workspace.importUrl}>
                                        Check import coverage
                                    </Link>
                                </Button>
                            )}
                        </section>
                    )}
                    <section
                        className="rounded-md border bg-card p-4"
                        aria-live="polite"
                    >
                        <h2 className="font-semibold">
                            Punches for {dateLabel}
                        </h2>
                        <p className="mt-1 text-muted-foreground">
                            {punches.length
                                ? 'Imported biometric punches, sorted by time.'
                                : 'No imported biometric punches for this date.'}
                        </p>
                        {punches.length > 0 && (
                            <ul className="mt-2 divide-y">
                                {punches.map((time, index) => (
                                    <li
                                        key={index}
                                        className="py-1 tabular-nums"
                                    >
                                        <span title={time}>
                                            {time.slice(0, 5)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {record?.remarks && (
                            <p className="mt-2">{record.remarks}</p>
                        )}
                        {record?.source && (
                            <p className="text-muted-foreground">
                                {record.source}
                            </p>
                        )}
                        {!!record?.lateMinutes && (
                            <p className="text-muted-foreground">
                                {record.lateMinutes} min late
                            </p>
                        )}
                    </section>
                </aside>
            }
        />
    );
}
