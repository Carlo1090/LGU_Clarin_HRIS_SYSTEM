import { useTableSearch } from '@/components/table-search';
import { Link, router, useHttp } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import AttendancePunchReview from '@/components/attendance-punch-review';
import AttendanceScheduleBanner from '@/components/attendance-schedule-banner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type DailyTimeRecordData = {
    name: string;
    month?: string;
    period?: 'full' | 'first' | 'second';
    periodLabel: string;
    summary?: {
        present: number;
        leave: number;
        travel: number;
        absent: number;
    };
    importedThrough?: string | null;
    officialHours?: string;
    mayorName?: string;
    mayorSettingsUrl?: string | null;
    punchTimes?: Record<string, string[]>;
    punchProblems?: Record<number, boolean>;
    reviewSlots?: Partial<
        Record<number, Record<(typeof timeSlots)[number][1], string | null>>
    >;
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
                remarkLabels?: string[];
                source?: string | null;
                leavePunchReview?: boolean;
                lateMinutes?: number;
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

const remarkLegend = [
    ['Leave', 'bg-emerald-100 text-emerald-900'],
    ['Travel', 'bg-sky-100 text-sky-900'],
    ['Holiday/Weekend', 'bg-slate-100 text-slate-800'],
    ['Absent', 'bg-red-100 text-red-900'],
    ['Late/Undertime', 'bg-amber-100 text-amber-900'],
] as const;

function RemarkChip({ label }: { label: string }) {
    const kind = label.startsWith('Leave')
        ? 'Leave'
        : label === 'Holiday' || label === 'Weekend'
          ? 'Holiday/Weekend'
          : label === 'Late' || label === 'Undertime'
            ? 'Late/Undertime'
            : label;
    const color = remarkLegend.find(([name]) => name === kind)?.[1];
    return (
        <span
            className={`inline-block rounded px-1.5 py-0.5 text-xs font-medium ${color ?? ''}`}
        >
            {label}
        </span>
    );
}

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

function PrintableDailyTimeRecord({
    name,
    periodLabel,
    officialHours,
    mayorName,
    records,
    punchProblems = {},
    reviewSlots = {},
}: Omit<DailyTimeRecordData, 'backUrl'>) {
    const days = Array.from({ length: 31 }, (_, index) => index + 1);
    const totalUndertime = days.reduce((total, day) => {
        const record = records[day];
        return punchProblems[day]
            ? total
            : total +
                  (record?.undertimeHours ?? 0) * 60 +
                  (record?.undertimeMinutes ?? 0);
    }, 0);

    return (
        <article>
            <p className="text-[7pt]">CIVIL SERVICE FORM No. 48</p>
            <h1 className="my-2 text-center text-[11pt] font-bold">
                DAILY TIME RECORD
            </h1>
            <p className="border-b text-center text-[11pt] font-bold uppercase">
                {name}
            </p>
            <p className="text-center">(Name)</p>
            <p className="my-2">
                For the month of <strong>{periodLabel}</strong>
            </p>
            <div className="mb-2 grid grid-cols-2 items-center gap-2">
                <p>
                    Official hours for arrival
                    <br />
                    and departure
                </p>
                <div>
                    <p>Regular days {officialHours ?? '_______________'}</p>
                    <p>Saturdays _________________</p>
                </div>
            </div>
            <table
                aria-label="Daily Time Record"
                className="w-full table-fixed border-collapse text-center"
            >
                <colgroup>
                    <col className="w-[8%]" />
                    <col span={4} className="w-[13.5%]" />
                    <col span={2} className="w-[10%]" />
                    <col className="w-[18%]" />
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col" rowSpan={2}>
                            Day
                        </th>
                        <th scope="colgroup" colSpan={2}>
                            A.M.
                        </th>
                        <th scope="colgroup" colSpan={2}>
                            P.M.
                        </th>
                        <th scope="colgroup" colSpan={2}>
                            UNDER TIME
                        </th>
                        <th scope="col" rowSpan={2}>
                            Remarks
                        </th>
                    </tr>
                    <tr>
                        {[
                            'Arrival',
                            'Departure',
                            'Arrival',
                            'Departure',
                            'Hours',
                            'Minutes',
                        ].map((label, index) => (
                            <th key={index} scope="col">
                                {label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {days.map((day) => {
                        const record = records[day];
                        const review = punchProblems[day];

                        return (
                            <tr key={day}>
                                <th scope="row" className="font-normal">
                                    {day}
                                </th>
                                {timeSlots.map(([slot, correction]) => (
                                    <td key={slot}>
                                        {!review ||
                                        record?.correctionNotes?.[correction]
                                            ? record?.[slot]
                                            : reviewSlots[day]?.[correction]}
                                    </td>
                                ))}
                                <td>{!review && record?.undertimeHours}</td>
                                <td>{!review && record?.undertimeMinutes}</td>
                                <td className="break-words">
                                    {record?.remarks ?? record?.approvedRemark}
                                    {review && <div>Needs review</div>}
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colSpan={5}>
                            TOTAL
                        </th>
                        <td>
                            {totalUndertime > 0
                                ? Math.floor(totalUndertime / 60)
                                : ''}
                        </td>
                        <td>{totalUndertime > 0 ? totalUndertime % 60 : ''}</td>
                        <td />
                    </tr>
                </tfoot>
            </table>
            <footer className="mt-2 space-y-2">
                <p>
                    I CERTIFY on my honor that the above is a true and correct
                    report of the hours of work performed, record of which was
                    made daily at the time of arrival at and departure from
                    office.
                </p>
                <p className="mx-auto mt-4 w-3/4 border-t-2 border-black pt-1 text-center">
                    Signature of Employee
                </p>
                <p>Verified as to the prescribed office hours:</p>
                <div className="mx-auto mt-4 w-3/4 border-t-2 border-black pt-1 text-center">
                    <p className="font-bold uppercase">{mayorName}</p>
                    <p>Municipal Mayor</p>
                </div>
                <p className="text-center text-[7pt]">
                    (See Instruction on back)
                </p>
            </footer>
        </article>
    );
}

export default function DailyTimeRecordPreview({
    name,
    month,
    period,
    periodLabel,
    summary,
    importedThrough,
    officialHours,
    mayorName = '',
    mayorSettingsUrl,
    records,
    punchTimes = {},
    punchProblems = {},
    reviewSlots = {},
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
    const mayorForm = useHttp<{ mayor_name: string }, { mayorName: string }>({
        mayor_name: mayorName,
    });
    const printedMayorName = mayorForm.response?.mayorName ?? mayorName;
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
                        disabled={
                            busy || mayorForm.processing || Boolean(error)
                        }
                        onClick={() => window.print()}
                        variant={workspace ? 'outline' : 'default'}
                    >
                        Print DTR (Form 48)
                    </Button>
                </div>
                {mayorSettingsUrl && (
                    <details className="rounded-md border p-3">
                        <summary className="cursor-pointer text-sm font-medium">
                            Edit DTR signatory
                        </summary>
                        <form
                            className="mt-3 flex flex-wrap items-end gap-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                void mayorForm
                                    .patch(mayorSettingsUrl, {
                                        onSuccess: ({ mayorName }) =>
                                            mayorForm.setData(
                                                'mayor_name',
                                                mayorName,
                                            ),
                                    })
                                    .catch(() => {
                                        mayorForm.setError(
                                            'mayor_name',
                                            'Could not save the mayor name. Try again.',
                                        );
                                    });
                            }}
                        >
                            <label className="grid gap-1 text-sm">
                                Municipal Mayor name
                                <Input
                                    value={mayorForm.data.mayor_name}
                                    onChange={(event) =>
                                        mayorForm.setData(
                                            'mayor_name',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={120}
                                    required
                                />
                            </label>
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={mayorForm.processing}
                            >
                                Save mayor name
                            </Button>
                            {mayorForm.errors.mayor_name && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {mayorForm.errors.mayor_name}
                                </p>
                            )}
                            {mayorForm.recentlySuccessful && (
                                <p role="status" className="text-sm">
                                    Mayor name saved.
                                </p>
                            )}
                        </form>
                    </details>
                )}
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
                {!workspace && (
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
            {summary && (
                <div className="space-y-3 print:hidden">
                    <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {(
                            [
                                ['Days present', summary.present],
                                ['On leave', summary.leave],
                                ['On travel', summary.travel],
                                ['Absent', summary.absent],
                            ] as const
                        ).map(([label, count]) => (
                            <div
                                key={label}
                                className="rounded-md border bg-card p-3"
                            >
                                <dt className="text-sm text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="text-xl font-semibold">
                                    {count}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {importedThrough && (
                        <p className="text-sm text-muted-foreground">
                            Latest imported date {importedThrough}
                        </p>
                    )}
                    <div
                        aria-label="Remark legend"
                        className="flex flex-wrap gap-2"
                    >
                        {remarkLegend.map(([label]) => (
                            <RemarkChip key={label} label={label} />
                        ))}
                    </div>
                </div>
            )}
            {!workspace && search.toolbar}
            <div
                className={
                    workspace
                        ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,44rem)_minmax(0,1fr)] print:hidden'
                        : 'print:hidden'
                }
            >
                <div className="overflow-x-auto">
                    <article className="mx-auto max-w-xl min-w-[38rem] rounded-md border bg-white px-5 py-7 font-[Arial,sans-serif] text-sm leading-tight text-slate-900 sm:px-8">
                        <p className="text-right">Civil Service Form No. 48</p>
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
                                    {(summary
                                        ? ['Date', ...columns, 'Source']
                                        : columns
                                    ).map((column) => (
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
                                                column === 'Day' ||
                                                column === 'Date'
                                                    ? 'w-[7%] py-1 whitespace-nowrap'
                                                    : column === 'Remarks'
                                                      ? 'w-[18%] py-1 whitespace-nowrap'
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
                                    if (summary && !inPeriod) return null;
                                    const date = month
                                        ? `${month}-${String(day).padStart(2, '0')}`
                                        : null;

                                    return (
                                        <tr
                                            key={day}
                                            className={
                                                workspace ||
                                                search.rows.includes(day)
                                                    ? `h-6 print:h-[5mm] ${review || record?.leavePunchReview ? 'bg-amber-100 print:bg-white' : ''}`
                                                    : 'hidden print:table-row print:h-[5mm]'
                                            }
                                        >
                                            {summary && <td>{date}</td>}
                                            <th
                                                scope="row"
                                                className="font-normal"
                                            >
                                                {date && summary && (
                                                    <span className="block text-xs">
                                                        {new Date(
                                                            date + 'T12:00:00',
                                                        ).toLocaleDateString(
                                                            'en-PH',
                                                            {
                                                                weekday:
                                                                    'short',
                                                            },
                                                        )}
                                                    </span>
                                                )}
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
                                                    className="text-slate-700 print:hidden"
                                                >
                                                    <AttendancePunchReview
                                                        times={
                                                            punchTimes[day] ??
                                                            []
                                                        }
                                                    />
                                                </td>
                                            )}
                                            {!review &&
                                                timeSlots.map(
                                                    ([slot, correction]) => (
                                                        <td
                                                            key={slot}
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
                                                            {record?.[slot]}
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
                                                {record?.remarkLabels
                                                    ? record.remarkLabels.map(
                                                          (label) => (
                                                              <RemarkChip
                                                                  key={label}
                                                                  label={label}
                                                              />
                                                          ),
                                                      )
                                                    : record?.remarks}
                                                {record?.lateMinutes && (
                                                    <div className="text-xs">
                                                        {record.lateMinutes} min
                                                        late
                                                    </div>
                                                )}
                                                {record?.leavePunchReview && (
                                                    <div className="text-xs font-medium">
                                                        Check leave punches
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
                                            {summary && (
                                                <td className="text-xs break-words">
                                                    {record?.source}
                                                </td>
                                            )}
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
                            <div className="mt-8 w-3/4 border-t-2 border-black pt-1">
                                Signature of Employee
                            </div>
                            <p>Verified as to the prescribed office hours:</p>
                            <div className="mt-8 w-3/4 border-t-2 border-black pt-1">
                                <p className="font-bold uppercase">
                                    {printedMayorName}
                                </p>
                                Municipal Mayor
                            </div>
                        </footer>
                    </article>
                </div>
                {sidebar}
            </div>
            <div className="dtr-print-sheet hidden print:grid">
                {[1, 2].map((copy) => (
                    <PrintableDailyTimeRecord
                        key={copy}
                        name={name}
                        periodLabel={periodLabel}
                        officialHours={officialHours}
                        mayorName={printedMayorName}
                        records={records}
                        punchProblems={punchProblems}
                        reviewSlots={reviewSlots}
                    />
                ))}
            </div>
        </div>
    );
}
