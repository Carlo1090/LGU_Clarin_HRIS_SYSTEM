import DailyTimeRecordDialog from '@/components/daily-time-record-dialog';
import {
    AttendanceMonthInput,
    AttendanceSearch,
    attendanceSelectClass,
    attendanceStatusStyles,
    useAttendanceCopy,
} from '@/components/attendance-workspace-controls';
import { AttendanceWorkspaceTabs } from '@/components/attendance-workspace-header';
import RecordPagination, {
    type RecordPageLink,
} from '@/components/record-pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { useState } from 'react';

type Status = 'complete' | 'review' | 'empty';
type Filters = { q: string; workplace: number | null; status: Status | '' };
type EmployeeAttendance = {
    id: number;
    name: string;
    employee_number: string;
    department: string | null;
    status: Status;
    present_days: number;
    missing_days: number;
    late_minutes: number | null;
    undertime_minutes: number | null;
    requests_pending: number;
};

export type AttendanceDirectoryProps = {
    attendanceDirectory: true;
    title: string;
    attendanceMonth: string;
    canManageAttendance: boolean;
    unlinkedMachineIds: number;
    statusCounts: Record<Status | 'all', number>;
    pendingCount: number;
    workplaces: { id: number; name: string }[];
    filters: Filters;
    records: { data: EmployeeAttendance[]; links: RecordPageLink[] };
};

const path = '/hris/attendance';
const statuses = ['complete', 'review', 'empty'] as const;
const partialProps = [
    'attendanceMonth',
    'filters',
    'records',
    'statusCounts',
    'pendingCount',
    'unlinkedMachineIds',
];

export default function AttendanceDirectory({
    title,
    attendanceMonth,
    canManageAttendance,
    unlinkedMachineIds,
    statusCounts,
    pendingCount,
    workplaces,
    filters,
    records,
}: AttendanceDirectoryProps) {
    const { t } = useAttendanceCopy();
    const {
        url,
        props: { canViewAttendanceCorrections },
    } = usePage();
    const selectedPeriod = new URLSearchParams(url.split('?')[1]).get('period');
    const period =
        selectedPeriod === 'first' || selectedPeriod === 'second'
            ? selectedPeriod
            : undefined;
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const [pendingFilters, setPendingFilters] = useState<
        (Filters & { month: string }) | null
    >(null);

    function filter(change: Partial<Filters & { month: string }>) {
        const next = {
            ...(pendingFilters ?? { ...filters, month: attendanceMonth }),
            ...change,
        };
        router.get(
            path,
            {
                month: next.month,
                q: next.q || undefined,
                workplace: next.workplace || undefined,
                status: next.status || undefined,
                period,
            },
            {
                only: partialProps,
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    setFailed(false);
                    setLoading(true);
                    setPendingFilters(next);
                },
                onError: () => setFailed(true),
                onNetworkError: () => {
                    setFailed(true);
                },
                onHttpException: () => {
                    setFailed(true);
                },
                onFinish: () => {
                    setLoading(false);
                    setPendingFilters(null);
                },
            },
        );
    }

    const minutes = (count: number | null) =>
        count === null ? '—' : count + ' ' + t('minutes');

    return (
        <div className="workspace-page">
            <Head title={title} />
            <header className="flex flex-wrap items-end justify-between gap-3">
                <div className="space-y-1">
                    <p className="text-sm text-muted-foreground">
                        HRIS / {title}
                    </p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('records_description')}
                    </p>
                </div>
                <div className="flex flex-wrap items-end gap-3">
                    <AttendanceMonthInput
                        month={pendingFilters?.month ?? attendanceMonth}
                        onChange={(month) => filter({ month })}
                    />
                    {canManageAttendance && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => router.get(path + '/logs')}
                        >
                            {t('import_logs')}
                        </Button>
                    )}
                </div>
            </header>
            <AttendanceWorkspaceTabs
                active="records"
                month={attendanceMonth}
                canManage={canManageAttendance}
                pendingCount={pendingCount}
            />

            {unlinkedMachineIds > 0 ? (
                <section
                    className={
                        'flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 ' +
                        attendanceStatusStyles.review
                    }
                >
                    <div className="flex gap-3">
                        <CircleAlert
                            aria-hidden="true"
                            className="mt-0.5 size-5 shrink-0"
                        />
                        <div>
                            <p className="font-semibold">
                                {t('unlinked_warning', {
                                    count: unlinkedMachineIds,
                                })}
                            </p>
                            <p className="mt-1 text-sm">{t('unlinked_note')}</p>
                        </div>
                    </div>
                    {canManageAttendance && (
                        <Button
                            type="button"
                            onClick={() =>
                                router.get(path + '/logs', {
                                    month: attendanceMonth,
                                    unassigned: 1,
                                })
                            }
                        >
                            {t('link_ids')}
                        </Button>
                    )}
                </section>
            ) : (
                <p
                    className={
                        'w-fit rounded-md px-3 py-1.5 text-sm ' +
                        attendanceStatusStyles.complete
                    }
                >
                    {t('all_linked')}
                </p>
            )}

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {(['all', ...statuses] as const).map((key) => (
                    <button
                        key={key}
                        type="button"
                        aria-pressed={(filters.status || 'all') === key}
                        onClick={() =>
                            filter({ status: key === 'all' ? '' : key })
                        }
                        className="rounded-xl border-2 bg-card p-3 text-left text-sm font-medium hover:bg-accent/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring aria-pressed:border-primary sm:p-4"
                    >
                        <span className="block">
                            {t(key === 'all' ? 'all_employees' : key)}
                        </span>
                        <span
                            className={
                                'mt-1 block text-2xl font-semibold tabular-nums ' +
                                (key === 'review'
                                    ? 'text-amber-800 dark:text-amber-200'
                                    : '')
                            }
                        >
                            {statusCounts[key]}
                        </span>
                    </button>
                ))}
            </div>

            <section
                className="workspace-panel overflow-hidden"
                aria-label={t('overview')}
            >
                <div className="flex flex-wrap items-end gap-3 p-4">
                    <AttendanceSearch
                        query={filters.q}
                        label={t('employee_search')}
                        onSearch={(q) => filter({ q })}
                    />
                    <label className="grid max-w-full min-w-32 gap-1 text-sm font-medium">
                        {t('workplace')}
                        <select
                            className={attendanceSelectClass}
                            value={filters.workplace ?? ''}
                            onChange={(event) =>
                                filter({
                                    workplace:
                                        Number(event.target.value) || null,
                                })
                            }
                        >
                            <option value="">{t('all')}</option>
                            {workplaces.map(({ id, name }) => (
                                <option key={id} value={id}>
                                    {name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid min-w-32 gap-1 text-sm font-medium">
                        {t('status')}
                        <select
                            className={attendanceSelectClass}
                            value={filters.status}
                            onChange={(event) =>
                                filter({
                                    status: event.target
                                        .value as Filters['status'],
                                })
                            }
                        >
                            <option value="">{t('all')}</option>
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {t(status)}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
                {loading && (
                    <p className="px-4 pb-3 text-sm" role="status">
                        {t('loading')}
                    </p>
                )}
                {failed && (
                    <p
                        className="px-4 pb-3 text-sm text-destructive"
                        role="alert"
                    >
                        {t('load_failed')}
                    </p>
                )}
                <div
                    role="region"
                    aria-label={title}
                    tabIndex={0}
                    className="overflow-x-auto focus-visible:outline-2 focus-visible:outline-ring"
                >
                    <table
                        aria-busy={loading}
                        className="workspace-record-table w-full min-w-[46rem] text-left text-sm"
                    >
                        <thead className="workspace-table-head">
                            <tr>
                                {[
                                    'employee',
                                    'workplace',
                                    'present',
                                    'late',
                                    'undertime',
                                    'missing_punches',
                                    'status',
                                    'action',
                                ].map((key) => (
                                    <th
                                        key={key}
                                        scope="col"
                                        className="py-2 font-semibold whitespace-nowrap"
                                    >
                                        {t(key)}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {records.data.map((employee) => {
                                const dtrQuery = new URLSearchParams({
                                    month: attendanceMonth,
                                    ...(period ? { period } : {}),
                                });
                                return (
                                    <tr key={employee.id}>
                                        <th
                                            scope="row"
                                            className="min-w-32 font-semibold"
                                        >
                                            {employee.name}
                                            <span className="mt-1 block text-xs font-normal text-muted-foreground">
                                                {employee.employee_number}
                                            </span>
                                        </th>
                                        <td>
                                            {employee.department ??
                                                t('unassigned_workplace')}
                                        </td>
                                        <td className="tabular-nums">
                                            {employee.present_days}
                                        </td>
                                        <td className="whitespace-nowrap tabular-nums">
                                            {minutes(employee.late_minutes)}
                                        </td>
                                        <td className="whitespace-nowrap tabular-nums">
                                            {minutes(
                                                employee.undertime_minutes,
                                            )}
                                        </td>
                                        <td className="tabular-nums">
                                            {employee.missing_days}
                                        </td>
                                        <td>
                                            <Badge
                                                variant="outline"
                                                className={
                                                    attendanceStatusStyles[
                                                        employee.status
                                                    ]
                                                }
                                            >
                                                {t(employee.status)}
                                            </Badge>
                                            {canViewAttendanceCorrections &&
                                                employee.requests_pending >
                                                    0 && (
                                                    <Link
                                                        className="mt-1 block text-xs underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-ring"
                                                        href={
                                                            path +
                                                            '/corrections'
                                                        }
                                                        data={{
                                                            month: attendanceMonth,
                                                            employee:
                                                                employee.id,
                                                        }}
                                                    >
                                                        {t('requests_pending', {
                                                            count: employee.requests_pending,
                                                        })}
                                                    </Link>
                                                )}
                                        </td>
                                        <td>
                                            <DailyTimeRecordDialog
                                                url={
                                                    path +
                                                    '/dtr/' +
                                                    employee.id +
                                                    '?' +
                                                    dtrQuery
                                                }
                                                triggerLabel={t('view_dtr')}
                                            />
                                        </td>
                                    </tr>
                                );
                            })}
                            {records.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="py-6 text-center text-muted-foreground"
                                    >
                                        {t('no_employees')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {records.links.length > 3 && (
                    <RecordPagination
                        links={records.links}
                        labels={{
                            nav: t('record_pages'),
                            previous: t('previous'),
                            next: t('next'),
                        }}
                        only={partialProps}
                    />
                )}
            </section>
        </div>
    );
}
