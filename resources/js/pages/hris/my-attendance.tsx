import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    Clock3,
    FileText,
    List,
    TriangleAlert,
} from 'lucide-react';
import { Fragment, useState } from 'react';
import EmployeeAttendanceCalendar from '@/components/employee-attendance-calendar';
import {
    AttendanceDayAction,
    AttendancePunchDetails,
    AttendanceReviewReason,
    AttendanceStatus,
} from '@/components/employee-attendance-day';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import WorkspaceHeader from '@/components/workspace-header';
import { useAttendanceMonth } from '@/hooks/use-attendance-month';
import {
    adjacentMonth,
    attendanceHref,
    filters,
    formatDuration,
    matchesAttendanceStatus,
    parseAttendanceUrl,
    statusLabels,
    type AttendanceCopy,
    type AttendanceDay,
    type AttendanceMonth,
    type AttendanceState,
} from '@/lib/employee-attendance';

type Props = {
    today: string;
    copy: AttendanceCopy;
    locale: string;
    attendanceUrl: string;
    dtrPreviewUrl: string | null;
    correctionsUrl: string | null;
};

export default function MyAttendance(props: Props) {
    const { copy, dtrPreviewUrl, correctionsUrl } = props;
    return (
        <div className="workspace-page">
            <Head title={copy.title} />
            <WorkspaceHeader title={copy.title} description={copy.subtitle} />
            {dtrPreviewUrl && correctionsUrl ? (
                <AttendanceWorkspace
                    {...props}
                    dtrPreviewUrl={dtrPreviewUrl}
                    correctionsUrl={correctionsUrl}
                />
            ) : (
                <p className="workspace-panel p-5 text-sm">{copy.unlinked}</p>
            )}
        </div>
    );
}

function AttendanceWorkspace({
    today,
    copy,
    locale,
    attendanceUrl,
    dtrPreviewUrl,
    correctionsUrl,
}: Props & { dtrPreviewUrl: string; correctionsUrl: string }) {
    const { url } = usePage();
    const selection = parseAttendanceUrl(url, today);
    const { month, view, status } = selection;
    const { data, error, retry } = useAttendanceMonth(attendanceUrl, month);
    const monthLabel = new Intl.DateTimeFormat(locale, {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(`${month}-01T00:00:00Z`));

    function select(change: Partial<AttendanceState>) {
        const href = attendanceHref(attendanceUrl, { ...selection, ...change });
        if (href !== url) {
            router.push({
                url: href,
                preserveScroll: true,
                preserveState: true,
            });
        }
    }

    const summary = data?.summary;
    const metrics = [
        {
            label: copy.daysWithPunches,
            value: summary?.days_with_punches,
            icon: CalendarDays,
        },
        {
            label: copy.hoursLogged,
            value: summary
                ? formatDuration(summary.minutes_worked, copy)
                : undefined,
            icon: Clock3,
        },
        {
            label: copy.needsReview,
            value: summary?.needs_review,
            icon: TriangleAlert,
        },
        {
            label: copy.correctionsPending,
            value: summary?.corrections_pending,
            icon: FileText,
        },
    ];
    const previous = adjacentMonth(month, -1);
    const next = adjacentMonth(month, 1);
    return (
        <>
            <dl className="grid grid-cols-2 gap-2 min-[640px]:grid-cols-4 min-[640px]:gap-3">
                {metrics.map(({ label, value, icon: Icon }) => (
                    <div
                        key={label}
                        className="workspace-panel flex min-w-0 flex-col gap-1 rounded-xl p-3 min-[768px]:p-4"
                    >
                        <dt className="flex items-start gap-2 text-xs font-medium text-muted-foreground min-[640px]:text-sm">
                            <Icon
                                aria-hidden="true"
                                className="mt-0.5 size-4 shrink-0 text-foreground"
                            />
                            {label}
                        </dt>
                        <dd className="text-lg font-semibold tracking-tight tabular-nums min-[1024px]:text-xl">
                            {value ??
                                (error ? (
                                    copy.unavailable
                                ) : (
                                    <Skeleton className="my-1 h-4 w-12" />
                                ))}
                        </dd>
                    </div>
                ))}
            </dl>

            <section
                className="workspace-panel flex flex-wrap items-center gap-2 rounded-xl p-3"
                aria-label={copy.view}
            >
                <div className="flex min-w-0 basis-full items-center justify-between gap-1 min-[640px]:basis-auto">
                    <Button
                        variant="outline"
                        size="icon"
                        className="size-11 shrink-0"
                        type="button"
                        aria-label={copy.previousMonth}
                        disabled={previous === month}
                        onClick={() => select({ month: previous })}
                    >
                        <ChevronLeft aria-hidden="true" />
                    </Button>
                    <span
                        className="min-w-0 px-1 text-center text-sm font-semibold min-[640px]:min-w-32"
                        aria-live="polite"
                    >
                        {monthLabel}
                    </span>
                    <Button
                        variant="outline"
                        size="icon"
                        className="size-11 shrink-0"
                        type="button"
                        aria-label={copy.nextMonth}
                        disabled={next === month}
                        onClick={() => select({ month: next })}
                    >
                        <ChevronRight aria-hidden="true" />
                    </Button>
                </div>

                <select
                    aria-label={copy.status}
                    value={status}
                    onChange={(event) =>
                        select({
                            status:
                                filters.find(
                                    (option) => option === event.target.value,
                                ) ?? 'all',
                        })
                    }
                    className="h-11 w-0 min-w-27 flex-1 rounded-md border border-input bg-background px-2 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none min-[640px]:max-w-44"
                >
                    {filters.map((option) => (
                        <option key={option} value={option}>
                            {option === 'all'
                                ? copy.all
                                : copy[statusLabels[option]]}
                        </option>
                    ))}
                </select>

                <ToggleGroup
                    type="single"
                    value={view}
                    variant="outline"
                    aria-label={copy.view}
                    onValueChange={(value) => {
                        if (value === 'list' || value === 'calendar')
                            select({ view: value });
                    }}
                >
                    <ToggleGroupItem
                        value="list"
                        className="min-h-11 gap-1 px-2 data-[state=on]:bg-accent data-[state=on]:text-accent-foreground"
                    >
                        <List
                            aria-hidden="true"
                            className="hidden size-4 min-[640px]:block"
                        />{' '}
                        {copy.list}
                    </ToggleGroupItem>
                    <ToggleGroupItem
                        value="calendar"
                        className="min-h-11 gap-1 px-2 data-[state=on]:bg-accent data-[state=on]:text-accent-foreground"
                    >
                        <CalendarDays
                            aria-hidden="true"
                            className="hidden size-4 min-[640px]:block"
                        />{' '}
                        {copy.calendar}
                    </ToggleGroupItem>
                </ToggleGroup>

                <Button
                    asChild
                    variant="outline"
                    className="min-h-11 basis-full whitespace-normal min-[640px]:ml-auto min-[640px]:basis-auto"
                >
                    <Link href={`${dtrPreviewUrl}?month=${month}&period=full`}>
                        <FileText aria-hidden="true" />
                        {copy.dtr}
                    </Link>
                </Button>
            </section>

            {error && (
                <div
                    role="status"
                    className="workspace-panel flex flex-wrap items-center justify-between gap-2 rounded-xl p-3"
                >
                    <p className="text-sm font-medium">{copy.error}</p>
                    <Button
                        type="button"
                        variant="outline"
                        className="min-h-11"
                        onClick={retry}
                    >
                        {copy.retry}
                    </Button>
                </div>
            )}

            {!data && !error && (
                <div
                    role="status"
                    className="workspace-panel space-y-3 rounded-xl p-4"
                >
                    <p className="text-sm text-muted-foreground">
                        {copy.loading}
                    </p>
                    <Skeleton className="h-10 w-full" />
                    <Skeleton className="h-10 w-full" />
                    <Skeleton className="h-10 w-full" />
                </div>
            )}

            {data && !data.days.some((day) => day.first_punch) && (
                <p
                    role="status"
                    className="workspace-panel rounded-xl p-4 text-sm"
                >
                    {copy.empty}
                </p>
            )}
            {data && view === 'calendar' && (
                <EmployeeAttendanceCalendar
                    key={`${month}-${status}`}
                    month={data}
                    status={status}
                    today={today}
                    copy={copy}
                    locale={locale}
                    correctionsUrl={correctionsUrl}
                    monthLabel={monthLabel}
                />
            )}
            {data && view === 'list' && (
                <AttendanceList
                    key={month}
                    data={data}
                    status={status}
                    copy={copy}
                    locale={locale}
                    correctionsUrl={correctionsUrl}
                    today={today}
                />
            )}
        </>
    );
}

function AttendanceList({
    data,
    status,
    copy,
    locale,
    correctionsUrl,
    today,
}: {
    data: AttendanceMonth;
    status: AttendanceState['status'];
    copy: AttendanceCopy;
    locale: string;
    correctionsUrl: string;
    today: string;
}) {
    const [expanded, setExpanded] = useState<string[]>([]);
    const days = data.days.filter((day) =>
        matchesAttendanceStatus(day, status),
    );
    const dateFormatter = new Intl.DateTimeFormat(locale, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        timeZone: 'UTC',
    });
    const punctuality = data.meta.punctuality;
    if (days.length === 0) {
        return data.days.length > 0 ? (
            <p role="status" className="workspace-panel rounded-xl p-4 text-sm">
                {copy.noMatches}
            </p>
        ) : null;
    }

    function dateLabel(date: string) {
        return (
            <time dateTime={date}>
                {dateFormatter.format(new Date(`${date}T00:00:00Z`))}
            </time>
        );
    }

    function expander(day: AttendanceDay, detailsId: string) {
        const open = expanded.includes(day.date);
        return (
            <Button
                type="button"
                variant="ghost"
                className="min-h-11 justify-start whitespace-normal"
                aria-expanded={open}
                aria-controls={open ? detailsId : undefined}
                onClick={() =>
                    setExpanded((current) =>
                        current.includes(day.date)
                            ? current.filter((date) => date !== day.date)
                            : [...current, day.date],
                    )
                }
            >
                {open ? (
                    <ChevronUp aria-hidden="true" />
                ) : (
                    <ChevronDown aria-hidden="true" />
                )}
                {open ? copy.hidePunches : copy.showPunches}
            </Button>
        );
    }

    const desktopOnly = 'hidden min-[1024px]:table-cell';
    return (
        <>
            <ul
                className="space-y-2 min-[640px]:hidden"
                aria-label={copy.title}
            >
                {days.map((day) => {
                    const detailId = `punch-card-${day.date}`;
                    return (
                        <li
                            key={day.date}
                            className="workspace-panel space-y-2 rounded-xl p-3"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <p className="font-semibold">
                                    {dateLabel(day.date)}
                                </p>
                                <AttendanceStatus
                                    status={day.status}
                                    copy={copy}
                                />
                            </div>
                            <p className="text-sm font-medium tabular-nums">
                                {formatDuration(day.minutes_worked, copy)}
                            </p>
                            <AttendanceReviewReason day={day} copy={copy} />
                            <div className="flex flex-wrap items-center gap-1">
                                {expander(day, detailId)}
                                <AttendanceDayAction
                                    day={day}
                                    copy={copy}
                                    correctionsUrl={correctionsUrl}
                                    today={today}
                                />
                            </div>
                            {expanded.includes(day.date) && (
                                <div id={detailId}>
                                    <AttendancePunchDetails
                                        day={day}
                                        copy={copy}
                                        punctuality={punctuality}
                                    />
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>

            <div className="workspace-panel hidden overflow-hidden rounded-xl min-[640px]:block">
                <Table aria-label={copy.title} className="tabular-nums">
                    <TableHeader className="workspace-table-head">
                        <TableRow>
                            <TableHead scope="col">{copy.date}</TableHead>
                            <TableHead scope="col" className={desktopOnly}>
                                {copy.firstPunch}
                            </TableHead>
                            <TableHead scope="col" className={desktopOnly}>
                                {copy.lastPunch}
                            </TableHead>
                            <TableHead scope="col">{copy.hours}</TableHead>
                            {punctuality && (
                                <>
                                    <TableHead
                                        scope="col"
                                        className={desktopOnly}
                                    >
                                        {copy.late}
                                    </TableHead>
                                    <TableHead
                                        scope="col"
                                        className={desktopOnly}
                                    >
                                        {copy.undertime}
                                    </TableHead>
                                </>
                            )}
                            <TableHead scope="col">{copy.status}</TableHead>
                            <TableHead scope="col">{copy.action}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {days.map((day) => {
                            const detailId = `punch-row-${day.date}`;
                            return (
                                <Fragment key={day.date}>
                                    <TableRow>
                                        <th
                                            scope="row"
                                            className="p-2 text-left align-middle font-medium whitespace-nowrap"
                                        >
                                            {dateLabel(day.date)}
                                        </th>
                                        <TableCell className={desktopOnly}>
                                            {day.first_punch ??
                                                copy.unavailable}
                                        </TableCell>
                                        <TableCell className={desktopOnly}>
                                            {day.last_punch ?? copy.unavailable}
                                        </TableCell>
                                        <TableCell>
                                            {formatDuration(
                                                day.minutes_worked,
                                                copy,
                                            )}
                                        </TableCell>
                                        {punctuality && (
                                            <>
                                                <TableCell
                                                    className={desktopOnly}
                                                >
                                                    {formatDuration(
                                                        day.late_minutes,
                                                        copy,
                                                    )}
                                                </TableCell>
                                                <TableCell
                                                    className={desktopOnly}
                                                >
                                                    {formatDuration(
                                                        day.undertime_minutes,
                                                        copy,
                                                    )}
                                                </TableCell>
                                            </>
                                        )}
                                        <TableCell className="whitespace-normal">
                                            <AttendanceStatus
                                                status={day.status}
                                                copy={copy}
                                            />
                                            <AttendanceReviewReason
                                                day={day}
                                                copy={copy}
                                            />
                                        </TableCell>
                                        <TableCell className="whitespace-normal">
                                            <div className="flex flex-wrap gap-1">
                                                {expander(day, detailId)}
                                                <AttendanceDayAction
                                                    day={day}
                                                    copy={copy}
                                                    correctionsUrl={
                                                        correctionsUrl
                                                    }
                                                    today={today}
                                                />
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                    {expanded.includes(day.date) && (
                                        <TableRow>
                                            <TableCell
                                                colSpan={punctuality ? 8 : 6}
                                                id={detailId}
                                                className="bg-muted/40 p-3 whitespace-normal"
                                            >
                                                <AttendancePunchDetails
                                                    day={day}
                                                    copy={copy}
                                                    punctuality={punctuality}
                                                />
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </Fragment>
                            );
                        })}
                    </TableBody>
                </Table>
            </div>
        </>
    );
}
