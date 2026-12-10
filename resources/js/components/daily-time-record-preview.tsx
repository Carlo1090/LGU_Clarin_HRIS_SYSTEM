import { useTableSearch } from '@/components/table-search';
import { Link, router } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import AttendancePunchReview from '@/components/attendance-punch-review';
import AttendanceScheduleBanner from '@/components/attendance-schedule-banner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type DailyTimeRecordData = {
    demo?: boolean;
    name: string;
    month?: string;
    period?: 'full' | 'first' | 'second';
    periodLabel: string;
    officialHours?: string;
    punchTimes?: Record<string, string[]>;
    punchProblems?: Record<number, boolean>;
    correctionsUrl?: string | null;
    hasSchedule?: boolean;
    scheduleEmployeeId?: number | null;
    workspace?: {
        employeeNumber: string;
        biometricId: number | null;
        department: string | null;
        reviewDays: Record<string, string>;
        importUrl: string | null;
    };
    records: Partial<
        Record<
            number,
            {
                amIn?: string | null;
                amOut?: string | null;
                pmIn?: string | null;
                pmOut?: string | null;
                slotTimes?: Partial<
                    Record<'amIn' | 'amOut' | 'pmIn' | 'pmOut', string | null>
                >;
                undertimeHours?: number;
                undertimeMinutes?: number;
                remarks?: string | null;
                approvedRemark?: string | null;
                correctionNotes?: Partial<
                    Record<'am_in' | 'am_out' | 'pm_in' | 'pm_out', string>
                >;
            }
        >
    >;
    previewUrl?: string;
    backUrl: string;
};

const timeSlots = [
    ['amIn', 'am_in'],
    ['amOut', 'am_out'],
    ['pmIn', 'pm_in'],
    ['pmOut', 'pm_out'],
] as const;

const columns = [
    'Day',
    'AM In',
    'AM Out',
    'PM In',
    'PM Out',
    'Under',
    'time',
    'Remarks',
];

export default function DailyTimeRecordPreview({
    demo = false,
    name,
    month,
    period,
    periodLabel,
    officialHours,
    records,
    punchTimes = {},
    punchProblems = {},
    correctionsUrl,
    hasSchedule,
    scheduleEmployeeId,
    previewUrl,
    backUrl,
    workspace,
    sidebar,
    selectedDay,
    onSelectDay,
    onUpdate,
    busy = false,
    error,
}: DailyTimeRecordData & {
    onUpdate?: (url: string) => void;
    busy?: boolean;
    error?: string;
    sidebar?: ReactNode;
    selectedDay?: number;
    onSelectDay?: (day: number) => void;
}) {
    const days = Array.from({ length: 31 }, (_, index) => index + 1);
    const monthEnd = month
        ? new Date(
              Number(month.slice(0, 4)),
              Number(month.slice(5)),
              0,
          ).getDate()
        : 31;
    const search = useTableSearch(
        days,
        [
            'Day',
            'AM in',
            'AM out',
            'PM in',
            'PM out',
            'Undertime hours',
            'Undertime minutes',
            'Remarks',
        ],
        (day) => {
            const row = records[day];
            return [
                day,
                row?.amIn,
                row?.amOut,
                row?.pmIn,
                row?.pmOut,
                row?.undertimeHours,
                row?.undertimeMinutes,
                row?.remarks,
            ];
        },
        'Search DTR entries',
    );
    function updatePreview(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const filters = new FormData(event.currentTarget);
        const selectedMonth = filters.get('month');
        const selectedPeriod = filters.get('period');
        if (
            typeof selectedMonth !== 'string' ||
            typeof selectedPeriod !== 'string'
        ) {
            return;
        }
        const url = new URL(event.currentTarget.action);
        url.searchParams.set('month', selectedMonth);
        url.searchParams.set('period', selectedPeriod);

        if (onUpdate) {
            onUpdate(url.toString());
        } else {
            router.get(url.toString());
        }
    }

    return (
        <div className="space-y-5 print:space-y-0">
            <header className="space-y-4 print:hidden">
                <div className="flex flex-wrap items-center justify-end gap-3">
                    {workspace && (
                        <div className="mr-auto">
                            <p className="text-sm text-muted-foreground">
                                Attendance / {periodLabel}
                            </p>
                            <h1 className="text-2xl font-bold">
                                Daily Time Record
                            </h1>
                        </div>
                    )}
                    {!onUpdate && (
                        <Button
                            asChild
                            variant="outline"
                            className={workspace ? undefined : 'mr-auto'}
                        >
                            <Link href={backUrl}>
                                {workspace
                                    ? 'Choose employee'
                                    : 'Back to attendance'}
                            </Link>
                        </Button>
                    )}
                    <Button
                        type="button"
                        disabled={busy || Boolean(error)}
                        onClick={() => window.print()}
                        variant={workspace ? 'outline' : 'default'}
                    >
                        Print DTR (Form 48)
                    </Button>
                </div>
                {previewUrl && (
                    <form
                        action={previewUrl}
                        method="get"
                        key={`${month}-${period}`}
                        onSubmit={updatePreview}
                        className="flex flex-wrap items-end gap-3"
                    >
                        <label className="space-y-1 text-sm font-medium">
                            <span>Month</span>
                            <Input
                                type="month"
                                name="month"
                                defaultValue={month}
                                required
                            />
                        </label>
                        <label className="space-y-1 text-sm font-medium">
                            <span>Period</span>
                            <select
                                name="period"
                                defaultValue={period}
                                className="block h-9 rounded-md border border-input bg-background px-3"
                            >
                                <option value="full">Full month</option>
                                <option value="first">1–15</option>
                                <option value="second">16–End of month</option>
                            </select>
                        </label>
                        <Button type="submit" variant="outline" disabled={busy}>
                            {busy ? 'Updating preview…' : 'Update preview'}
                        </Button>
                        {error && (
                            <p
                                role="alert"
                                className="basis-full text-sm text-destructive"
                            >
                                {error}
                            </p>
                        )}
                    </form>
                )}
                {!demo && !workspace && (
                    <p className="text-sm text-muted-foreground">
                        Manual entries show the recorded arrival and departure.
                        Imported days with four punches fill the four time slots
                        in order. Review days with other punch counts.
                    </p>
                )}
            </header>

            {hasSchedule === false && (
                <AttendanceScheduleBanner
                    employeeId={scheduleEmployeeId}
                    name={name}
                />
            )}
            {!workspace && search.toolbar}
            <div
                className={
                    workspace
                        ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,36rem)_minmax(0,1fr)] print:block'
                        : undefined
                }
            >
                <div className="overflow-x-auto print:overflow-visible">
                    <article className="mx-auto max-w-xl min-w-[26rem] rounded-md border bg-white px-5 py-7 font-[Arial,sans-serif] text-sm leading-tight text-slate-900 sm:px-8 print:max-w-[150mm] print:min-w-0 print:border-0 print:p-0 print:text-[10pt]">
                        <div className="flex justify-between gap-2">
                            {demo && (
                                <p className="font-bold">
                                    Demo Â· Fictional data
                                </p>
                            )}
                            <p className="ml-auto">Civil Service Form No. 48</p>
                        </div>
                        <h1 className="my-4 text-center text-xl font-bold">
                            DAILY TIME RECORD
                        </h1>
                        <dl className="mb-4 space-y-1">
                            <div className="flex gap-2">
                                <dt>Name</dt>
                                <dd className="border-b px-1 font-bold uppercase">
                                    {name}
                                </dd>
                            </div>
                            <div className="flex gap-2">
                                <dt>For the month of</dt>
                                <dd className="border-b px-1 font-bold">
                                    {periodLabel}
                                </dd>
                            </div>
                            <div className="flex gap-2">
                                <dt>
                                    Official hours for arrival and departure
                                </dt>
                                <dd className="min-w-24 border-b px-1">
                                    {officialHours}
                                </dd>
                            </div>
                        </dl>
                        <table
                            aria-label="Daily Time Record"
                            className="w-full table-fixed border-collapse text-center [&_td]:border [&_td]:border-black [&_td]:px-1 [&_th]:border [&_th]:border-black [&_th]:px-1"
                        >
                            <thead>
                                <tr>
                                    {columns.map((column) => (
                                        <th
                                            key={column}
                                            scope="col"
                                            aria-label={
                                                column === 'Under'
                                                    ? 'Undertime hours'
                                                    : column === 'time'
                                                      ? 'Undertime minutes'
                                                      : undefined
                                            }
                                            className={
                                                column === 'Day'
                                                    ? 'w-[7%] py-1 whitespace-nowrap'
                                                    : column === 'Remarks'
                                                      ? 'w-[20%] py-1 whitespace-nowrap'
                                                      : 'py-1 whitespace-nowrap'
                                            }
                                        >
                                            {column}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="tabular-nums">
                                {days.map((day) => {
                                    const record = records[day];
                                    const inPeriod =
                                        day <= monthEnd &&
                                        (period !== 'first' || day <= 15) &&
                                        (period !== 'second' || day >= 16);
                                    const review = punchProblems[day];
                                    const hasCorrections =
                                        Object.keys(
                                            record?.correctionNotes ?? {},
                                        ).length > 0;
                                    const rawPunches = punchTimes[day] ?? [];

                                    return (
                                        <tr
                                            key={day}
                                            className={
                                                workspace ||
                                                search.rows.includes(day)
                                                    ? `h-6 print:h-[5mm] ${review ? 'bg-amber-100 print:bg-white' : ''}`
                                                    : 'hidden print:table-row print:h-[5mm]'
                                            }
                                        >
                                            <th
                                                scope="row"
                                                className="font-normal"
                                            >
                                                {onSelectDay && inPeriod ? (
                                                    <>
                                                        <button
                                                            type="button"
                                                            aria-label={`Inspect day ${day}`}
                                                            aria-pressed={
                                                                day ===
                                                                selectedDay
                                                            }
                                                            onClick={() =>
                                                                onSelectDay(day)
                                                            }
                                                            className="w-full cursor-pointer font-semibold underline underline-offset-2 print:hidden"
                                                        >
                                                            {day}
                                                        </button>
                                                        <span className="hidden print:inline">
                                                            {day}
                                                        </span>
                                                    </>
                                                ) : (
                                                    day
                                                )}
                                            </th>
                                            {review && (
                                                <td
                                                    colSpan={4}
                                                    className={
                                                        hasCorrections
                                                            ? 'text-slate-700 print:hidden'
                                                            : 'text-slate-700'
                                                    }
                                                >
                                                    <AttendancePunchReview
                                                        times={rawPunches}
                                                    />
                                                </td>
                                            )}
                                            {timeSlots.map(
                                                ([slot, correction]) => (
                                                    <td
                                                        key={slot}
                                                        className={
                                                            review
                                                                ? hasCorrections
                                                                    ? 'hidden print:table-cell'
                                                                    : 'hidden'
                                                                : undefined
                                                        }
                                                        title={
                                                            review
                                                                ? undefined
                                                                : (record
                                                                      ?.slotTimes?.[
                                                                      slot
                                                                  ] ??
                                                                  undefined)
                                                        }
                                                    >
                                                        {(!review ||
                                                            record
                                                                ?.correctionNotes?.[
                                                                correction
                                                            ]) &&
                                                            record?.[slot]}
                                                        {!review &&
                                                            record
                                                                ?.correctionNotes?.[
                                                                correction
                                                            ] && (
                                                                <span className="print:hidden">
                                                                    *
                                                                </span>
                                                            )}
                                                    </td>
                                                ),
                                            )}
                                            <td>
                                                {!review &&
                                                    record?.undertimeHours}
                                            </td>
                                            <td>
                                                {!review &&
                                                    record?.undertimeMinutes}
                                            </td>
                                            <td className="break-words">
                                                {record?.remarks && (
                                                    <span
                                                        className={
                                                            demo
                                                                ? undefined
                                                                : 'print:hidden'
                                                        }
                                                    >
                                                        {record.remarks}
                                                    </span>
                                                )}
                                                <span className="hidden print:inline">
                                                    {record?.approvedRemark}
                                                </span>
                                                {review && (
                                                    <div className="hidden print:block">
                                                        Needs review
                                                        {hasCorrections && (
                                                            <div>
                                                                Raw punches:{' '}
                                                                <AttendancePunchReview
                                                                    times={
                                                                        rawPunches
                                                                    }
                                                                />
                                                            </div>
                                                        )}
                                                    </div>
                                                )}
                                                {review && correctionsUrl && (
                                                    <Link
                                                        href={`${correctionsUrl}&date=${month}-${String(day).padStart(2, '0')}`}
                                                        className="block font-semibold underline print:hidden"
                                                        aria-label={`Correct day ${day}`}
                                                    >
                                                        Correct
                                                    </Link>
                                                )}
                                                {Object.values(
                                                    record?.correctionNotes ??
                                                        {},
                                                ).map((note) => (
                                                    <div
                                                        key={note}
                                                        className="print:hidden"
                                                    >
                                                        * {note}
                                                    </div>
                                                ))}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                        <footer className="mt-4 space-y-4 print:break-inside-avoid">
                            <p>
                                I certify on my honor that the above is a true
                                and correct report of the hours of work
                                performed, record of which was made daily at the
                                time of arrival and departure.
                            </p>
                            <div className="mt-8 w-3/4 border-t pt-1">
                                Signature of Employee
                            </div>
                            <p>Verified as to the prescribed office hours:</p>
                            <div className="mt-8 w-3/4 border-t pt-1">
                                Municipal Mayor
                            </div>
                        </footer>
                    </article>
                </div>
                {sidebar}
            </div>
        </div>
    );
}
