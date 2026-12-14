export type AttendanceCopy = Record<
    | 'title'
    | 'subtitle'
    | 'daysWithPunches'
    | 'hoursLogged'
    | 'needsReview'
    | 'correctionsPending'
    | 'previousMonth'
    | 'nextMonth'
    | 'status'
    | 'all'
    | 'dtr'
    | 'view'
    | 'list'
    | 'calendar'
    | 'date'
    | 'firstPunch'
    | 'lastPunch'
    | 'hours'
    | 'action'
    | 'complete'
    | 'correctionPending'
    | 'correctionApproved'
    | 'correctionRejected'
    | 'correctionReturned'
    | 'missing'
    | 'showPunches'
    | 'hidePunches'
    | 'requestCorrection'
    | 'viewCorrection'
    | 'punches'
    | 'amIn'
    | 'amOut'
    | 'pmIn'
    | 'pmOut'
    | 'evening'
    | 'otherPunches'
    | 'noPunches'
    | 'noMorning'
    | 'noAfternoon'
    | 'missingPunches'
    | 'inconsistentPunches'
    | 'onLeave'
    | 'noRecord'
    | 'awaitingImport'
    | 'filteredOut'
    | 'holiday'
    | 'selectDay'
    | 'close'
    | 'shortOkay'
    | 'shortReview'
    | 'shortPending'
    | 'shortApproved'
    | 'shortRejected'
    | 'shortReturned'
    | 'shortNoRecord'
    | 'shortAwaiting'
    | 'shortHoliday'
    | 'late'
    | 'undertime'
    | 'duration'
    | 'unavailable'
    | 'loading'
    | 'error'
    | 'retry'
    | 'empty'
    | 'noMatches'
    | 'unlinked',
    string
>;

export const punchSlots = ['am_in', 'am_out', 'pm_in', 'pm_out'] as const;
export type PunchSlot = (typeof punchSlots)[number];
export type PunchGroup = PunchSlot | 'evening' | 'other';
export type DayStatus =
    | 'complete'
    | 'needs_review'
    | 'correction_pending'
    | 'correction_approved'
    | 'correction_rejected'
    | 'correction_returned'
    | 'on_leave'
    | 'no_record';

export type AttendanceDay = {
    date: string;
    punches: { time: string; slot: PunchGroup }[];
    slots: Record<PunchSlot, string | null>;
    expected_slots: PunchSlot[];
    first_punch: string | null;
    last_punch: string | null;
    minutes_worked: number | null;
    status: DayStatus;
    leave_portion?: string | null;
    review_reason:
        | 'no_punches'
        | 'no_morning'
        | 'no_afternoon'
        | 'missing_punches'
        | 'inconsistent_punches'
        | null;
    correction: { id: number; status: string } | null;
    late_minutes?: number | null;
    undertime_minutes?: number | null;
};

export type AttendanceMonth = {
    month: string;
    days: AttendanceDay[];
    summary: {
        days_with_punches: number;
        minutes_worked: number;
        needs_review: number;
        corrections_pending: number;
    };
    meta: {
        last_import_date: string | null;
        holidays: Record<string, string>;
        punctuality: boolean;
    };
};

export const filters = [
    'all',
    'complete',
    'needs_review',
    'correction_pending',
] as const;
export type AttendanceState = {
    month: string;
    view: 'list' | 'calendar';
    status: (typeof filters)[number];
};

export function parseAttendanceUrl(
    url: string,
    today: string,
): AttendanceState {
    const search = new URLSearchParams(url.split('?')[1]);
    const month = search.get('month') ?? '';
    return {
        month: /^[1-9]\d{3}-(0[1-9]|1[0-2])$/.test(month)
            ? month
            : today.slice(0, 7),
        view: search.get('view') === 'calendar' ? 'calendar' : 'list',
        status:
            filters.find((status) => status === search.get('status')) ?? 'all',
    };
}

export function attendanceHref(path: string, state: AttendanceState): string {
    return `${path}?${new URLSearchParams(state)}`;
}

export function adjacentMonth(month: string, offset: -1 | 1): string {
    const date = new Date(`${month}-01T00:00:00Z`);
    date.setUTCMonth(date.getUTCMonth() + offset);
    return date.getUTCFullYear() >= 1000 && date.getUTCFullYear() <= 9999
        ? date.toISOString().slice(0, 7)
        : month;
}

export function formatDuration(
    minutes: number | null | undefined,
    copy: Pick<AttendanceCopy, 'duration' | 'unavailable'>,
): string {
    return minutes == null
        ? copy.unavailable
        : copy.duration
              .replace('{hours}', String(Math.floor(minutes / 60)))
              .replace('{minutes}', String(minutes % 60));
}

export const statusLabels = {
    complete: 'complete',
    needs_review: 'needsReview',
    correction_pending: 'correctionPending',
    correction_approved: 'correctionApproved',
    correction_rejected: 'correctionRejected',
    correction_returned: 'correctionReturned',
    no_record: 'noRecord',
    on_leave: 'onLeave',
} as const satisfies Record<DayStatus, keyof AttendanceCopy>;

export function matchesAttendanceStatus(
    day: AttendanceDay,
    status: AttendanceState['status'],
): boolean {
    return (
        status === 'all' ||
        (status === 'needs_review'
            ? day.review_reason !== null && day.status !== 'correction_pending'
            : day.status === status)
    );
}

export function calendarDayStatus(
    date: string,
    day: AttendanceDay | undefined,
    { last_import_date, holidays }: AttendanceMonth['meta'],
) {
    if (day && day.status !== 'no_record') {
        return day.status;
    }
    if (holidays[date]) {
        return 'holiday';
    }
    return last_import_date !== null &&
        date > last_import_date &&
        !day?.first_punch
        ? 'awaiting_import'
        : 'no_record';
}
