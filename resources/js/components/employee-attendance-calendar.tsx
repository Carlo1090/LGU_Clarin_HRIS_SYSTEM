import {
    useId,
    useState,
    useSyncExternalStore,
    type KeyboardEvent,
} from 'react';
import { Circle } from 'lucide-react';
import {
    AttendanceDayAction,
    AttendancePunchDetails,
    AttendanceReviewReason,
    AttendanceStatus,
} from '@/components/employee-attendance-day';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import {
    calendarDayStatus,
    formatDuration,
    matchesAttendanceStatus,
    statusLabels,
    type AttendanceCopy,
    type AttendanceDay,
    type AttendanceMonth,
    type AttendanceState,
} from '@/lib/employee-attendance';
import { cn } from '@/lib/utils';

const compactLabels = {
    complete: 'shortOkay',
    needs_review: 'shortReview',
    correction_pending: 'shortPending',
    correction_approved: 'shortApproved',
    correction_rejected: 'shortRejected',
    correction_returned: 'shortReturned',
    no_record: 'shortNoRecord',
    on_leave: 'onLeave',
    awaiting_import: 'shortAwaiting',
    holiday: 'shortHoliday',
} as const;
const movement: Record<string, number> = {
    ArrowLeft: -1,
    ArrowRight: 1,
    ArrowUp: -7,
    ArrowDown: 7,
};
const phoneQuery = '(width < 40rem)';
function subscribeToPhone(onChange: () => void) {
    const media = window.matchMedia(phoneQuery);
    media.addEventListener('change', onChange);
    return () => media.removeEventListener('change', onChange);
}

export default function EmployeeAttendanceCalendar({
    month,
    status,
    today,
    copy,
    locale,
    correctionsUrl,
    monthLabel,
}: {
    month: AttendanceMonth;
    status: AttendanceState['status'];
    today: string;
    copy: AttendanceCopy;
    locale: string;
    correctionsUrl: string;
    monthLabel: string;
}) {
    const isPhone = useSyncExternalStore(
        subscribeToPhone,
        () => window.matchMedia(phoneQuery).matches,
        () => false,
    );
    const [selected, setSelected] = useState<string | null>(null);
    const [sheetOpen, setSheetOpen] = useState(false);
    const firstOfMonth = new Date(`${month.month}-01T00:00:00Z`);
    const startOffset = firstOfMonth.getUTCDay();
    const daysInMonth = new Date(
        Date.UTC(
            firstOfMonth.getUTCFullYear(),
            firstOfMonth.getUTCMonth() + 1,
            0,
        ),
    ).getUTCDate();
    const [focused, setFocused] = useState(
        today.startsWith(month.month) ? Number(today.slice(-2)) : 1,
    );
    const detailId = useId();
    const dateFormatter = new Intl.DateTimeFormat(locale, {
        dateStyle: 'full',
        timeZone: 'UTC',
    });
    const weekdayFormatter = new Intl.DateTimeFormat(locale, {
        weekday: 'short',
        timeZone: 'UTC',
    });
    const weekdayLong = new Intl.DateTimeFormat(locale, {
        weekday: 'long',
        timeZone: 'UTC',
    });
    const records = new Map(month.days.map((day) => [day.date, day]));
    const selectedRow = selected ? records.get(selected) : undefined;
    const selectedLabel = selected
        ? dateFormatter.format(new Date(`${selected}T00:00:00Z`))
        : null;
    const holiday = selected ? month.meta.holidays[selected] : undefined;

    function label(
        date: string,
        day: AttendanceDay | undefined,
        compact: boolean,
    ): string {
        if (
            status !== 'all' &&
            (!day || !matchesAttendanceStatus(day, status))
        ) {
            return compact ? copy.unavailable : copy.filteredOut;
        }
        const key = calendarDayStatus(date, day, month.meta);
        if (compact) {
            return copy[compactLabels[key]];
        }
        if (key === 'holiday') {
            return month.meta.holidays[date];
        }
        if (key === 'awaiting_import') {
            return copy.awaitingImport;
        }
        return key === 'complete' && day?.minutes_worked != null
            ? formatDuration(day.minutes_worked, copy)
            : copy[statusLabels[key]];
    }

    function move(event: KeyboardEvent<HTMLButtonElement>, day: number) {
        const offset = movement[event.key];
        if (offset === undefined) {
            return;
        }
        event.preventDefault();
        const target = Math.min(daysInMonth, Math.max(1, day + offset));
        event.currentTarget
            .closest('table')
            ?.querySelector<HTMLButtonElement>(`[data-day="${target}"]`)
            ?.focus();
    }

    const detail =
        selected &&
        selectedRow &&
        matchesAttendanceStatus(selectedRow, status) ? (
            <div className="space-y-3">
                <AttendanceStatus status={selectedRow.status} copy={copy} />
                {selectedRow.minutes_worked !== null && (
                    <p className="text-sm font-semibold tabular-nums">
                        {formatDuration(selectedRow.minutes_worked, copy)}
                    </p>
                )}
                <AttendanceReviewReason day={selectedRow} copy={copy} />
                <AttendancePunchDetails
                    day={selectedRow}
                    copy={copy}
                    punctuality={month.meta.punctuality}
                />
                <AttendanceDayAction
                    day={selectedRow}
                    copy={copy}
                    correctionsUrl={correctionsUrl}
                    today={today}
                />
            </div>
        ) : selected ? (
            <p className="text-sm text-muted-foreground">
                {label(selected, selectedRow, false)}
            </p>
        ) : (
            <p className="text-sm text-muted-foreground">{copy.selectDay}</p>
        );

    return (
        <div className="grid gap-4 min-[1024px]:grid-cols-[minmax(0,1fr)_minmax(13rem,0.48fr)]">
            <div className="workspace-panel min-w-0 overflow-hidden">
                <table
                    id={`${detailId}-calendar`}
                    role="grid"
                    aria-label={`${copy.calendar} · ${monthLabel}`}
                    className="w-full table-fixed border-collapse text-center"
                >
                    <thead className="workspace-table-head">
                        <tr>
                            {Array.from({ length: 7 }, (_, day) => {
                                const weekday = new Date(
                                    Date.UTC(2026, 0, 4 + day),
                                );
                                return (
                                    <th
                                        key={day}
                                        scope="col"
                                        aria-label={weekdayLong.format(weekday)}
                                        className="py-2 text-xs font-semibold"
                                    >
                                        {weekdayFormatter.format(weekday)}
                                    </th>
                                );
                            })}
                        </tr>
                    </thead>
                    <tbody>
                        {Array.from(
                            {
                                length: Math.ceil(
                                    (startOffset + daysInMonth) / 7,
                                ),
                            },
                            (_, week) => (
                                <tr key={week}>
                                    {Array.from({ length: 7 }, (_, weekday) => {
                                        const day =
                                            week * 7 +
                                            weekday +
                                            1 -
                                            startOffset;
                                        if (day < 1 || day > daysInMonth) {
                                            return (
                                                <td
                                                    key={weekday}
                                                    className="border border-border/70 bg-muted/40"
                                                />
                                            );
                                        }
                                        const date = `${month.month}-${String(day).padStart(2, '0')}`;
                                        const entry = records.get(date);
                                        const isToday = date === today;
                                        const isSelected = date === selected;
                                        const visible = label(
                                            date,
                                            entry,
                                            false,
                                        );
                                        const holidayName =
                                            month.meta.holidays[date];
                                        const isWeekend =
                                            weekday === 0 || weekday === 6;
                                        return (
                                            <td
                                                key={weekday}
                                                role="gridcell"
                                                aria-selected={isSelected}
                                                className="border border-border/70 p-0 align-top"
                                            >
                                                <button
                                                    type="button"
                                                    data-day={day}
                                                    tabIndex={
                                                        focused === day ? 0 : -1
                                                    }
                                                    aria-label={`${dateFormatter.format(new Date(`${date}T00:00:00Z`))}, ${visible}${holidayName && holidayName !== visible ? `, ${holidayName}` : ''}`}
                                                    aria-current={
                                                        isToday
                                                            ? 'date'
                                                            : undefined
                                                    }
                                                    aria-controls={
                                                        isPhone
                                                            ? undefined
                                                            : detailId
                                                    }
                                                    aria-haspopup={
                                                        isPhone
                                                            ? 'dialog'
                                                            : undefined
                                                    }
                                                    onFocus={() =>
                                                        setFocused(day)
                                                    }
                                                    onKeyDown={(event) =>
                                                        move(event, day)
                                                    }
                                                    onClick={() => {
                                                        setFocused(day);
                                                        setSelected(date);
                                                        if (isPhone)
                                                            setSheetOpen(true);
                                                    }}
                                                    className={cn(
                                                        'flex min-h-14 w-full min-w-0 flex-col items-center gap-0.5 px-0.5 py-1.5 text-left hover:bg-accent/80 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset min-[640px]:min-h-18 min-[640px]:items-start min-[640px]:px-2',
                                                        isWeekend &&
                                                            'bg-muted/55 text-muted-foreground',
                                                        isToday &&
                                                            'ring-1 ring-ring ring-inset',
                                                        isSelected &&
                                                            'bg-accent ring-2 ring-ring ring-inset',
                                                    )}
                                                >
                                                    <span className="flex items-center gap-1 text-xs font-semibold tabular-nums">
                                                        {day}
                                                        {(entry?.first_punch ||
                                                            holidayName) && (
                                                            <Circle
                                                                aria-hidden="true"
                                                                className="size-1.5 fill-current text-foreground min-[640px]:hidden"
                                                            />
                                                        )}
                                                    </span>
                                                    <span className="text-center text-[0.625rem] leading-tight wrap-anywhere min-[640px]:hidden">
                                                        {label(
                                                            date,
                                                            entry,
                                                            true,
                                                        )}
                                                    </span>
                                                    <span className="hidden text-xs leading-snug wrap-anywhere min-[640px]:block">
                                                        {visible}
                                                    </span>
                                                    {holidayName &&
                                                        holidayName !==
                                                            visible && (
                                                            <span className="hidden text-xs leading-tight wrap-anywhere text-muted-foreground min-[640px]:block">
                                                                {holidayName}
                                                            </span>
                                                        )}
                                                </button>
                                            </td>
                                        );
                                    })}
                                </tr>
                            ),
                        )}
                    </tbody>
                </table>
            </div>
            {isPhone ? (
                <Sheet open={sheetOpen} onOpenChange={setSheetOpen}>
                    <SheetContent
                        side="bottom"
                        closeLabel={copy.close}
                        className="max-h-[85dvh] overflow-y-auto rounded-t-2xl [&>button]:top-2 [&>button]:right-2 [&>button]:grid [&>button]:size-11 [&>button]:place-items-center"
                        onCloseAutoFocus={(event) => {
                            event.preventDefault();
                            document
                                .getElementById(`${detailId}-calendar`)
                                ?.querySelector<HTMLButtonElement>(
                                    `[data-day="${focused}"]`,
                                )
                                ?.focus();
                        }}
                    >
                        <SheetHeader className="pr-14">
                            <SheetTitle>{selectedLabel}</SheetTitle>
                            <SheetDescription>
                                {holiday ?? copy.punches}
                            </SheetDescription>
                        </SheetHeader>
                        <div className="px-4 pb-5">{detail}</div>
                    </SheetContent>
                </Sheet>
            ) : (
                <aside
                    id={detailId}
                    className="workspace-panel self-start p-4"
                    aria-live="polite"
                >
                    {selectedLabel && (
                        <h2 className="mb-3 font-semibold">{selectedLabel}</h2>
                    )}
                    {holiday && (
                        <p className="mb-3 text-sm text-muted-foreground">
                            {holiday}
                        </p>
                    )}
                    {detail}
                </aside>
            )}
        </div>
    );
}
