import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    formatDuration,
    punchSlots,
    statusLabels,
    type AttendanceCopy,
    type AttendanceDay,
    type DayStatus,
    type PunchGroup,
} from '@/lib/employee-attendance';

const reviewLabels = {
    no_punches: 'noPunches',
    no_morning: 'noMorning',
    no_afternoon: 'noAfternoon',
    missing_punches: 'missingPunches',
    inconsistent_punches: 'inconsistentPunches',
} as const;

const slotLabels = {
    am_in: 'amIn',
    am_out: 'amOut',
    pm_in: 'pmIn',
    pm_out: 'pmOut',
    evening: 'evening',
    other: 'otherPunches',
} as const satisfies Record<PunchGroup, keyof AttendanceCopy>;

export function AttendanceStatus({
    status,
    copy,
}: {
    status: DayStatus;
    copy: AttendanceCopy;
}) {
    return (
        <Badge
            variant={
                status === 'complete' || status === 'correction_approved'
                    ? 'default'
                    : 'outline'
            }
            className={
                status === 'needs_review'
                    ? 'border-amber-600 text-amber-900 dark:border-amber-400/60 dark:text-amber-200'
                    : undefined
            }
        >
            {copy[statusLabels[status]]}
        </Badge>
    );
}

export function AttendanceReviewReason({
    day,
    copy,
}: {
    day: AttendanceDay;
    copy: AttendanceCopy;
}) {
    return day.review_reason ? (
        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
            {copy[reviewLabels[day.review_reason]]}
        </p>
    ) : null;
}

export function AttendanceDayAction({
    day,
    copy,
    correctionsUrl,
    today,
}: {
    day: AttendanceDay;
    copy: AttendanceCopy;
    correctionsUrl: string;
    today: string;
}) {
    const month = day.date.slice(0, 7);
    if (
        day.date <= today &&
        day.review_reason &&
        day.status !== 'correction_pending'
    ) {
        return (
            <Button asChild className="min-h-11 whitespace-normal">
                <Link
                    href={`${correctionsUrl}?month=${month}&date=${day.date}`}
                >
                    {copy.requestCorrection}
                </Link>
            </Button>
        );
    }
    return day.correction ? (
        <Button
            asChild
            variant="outline"
            className="min-h-11 whitespace-normal"
        >
            <Link
                href={`${correctionsUrl}?month=${month}&request=${day.correction.id}`}
            >
                {copy.viewCorrection}
            </Link>
        </Button>
    ) : null;
}

export function AttendancePunchDetails({
    day,
    copy,
    punctuality,
}: {
    day: AttendanceDay;
    copy: AttendanceCopy;
    punctuality: boolean;
}) {
    const groups: PunchGroup[] = [...punchSlots, 'evening', 'other'];
    return (
        <div className="min-w-0 space-y-3">
            <dl className="flex flex-wrap gap-x-4 gap-y-2 text-sm min-[1024px]:hidden">
                {[
                    [copy.firstPunch, day.first_punch ?? copy.unavailable],
                    [copy.lastPunch, day.last_punch ?? copy.unavailable],
                    ...(punctuality
                        ? [
                              [
                                  copy.late,
                                  formatDuration(day.late_minutes, copy),
                              ],
                              [
                                  copy.undertime,
                                  formatDuration(day.undertime_minutes, copy),
                              ],
                          ]
                        : []),
                ].map(([label, value]) => (
                    <div key={label}>
                        <dt className="text-xs text-muted-foreground">
                            {label}
                        </dt>
                        <dd className="font-medium tabular-nums">{value}</dd>
                    </div>
                ))}
            </dl>
            <dl
                aria-label={copy.punches}
                className="grid grid-cols-2 gap-2 min-[640px]:grid-cols-[repeat(auto-fit,minmax(min(7rem,100%),1fr))]"
            >
                {groups.map((group) => {
                    const isSlot = group !== 'other' && group !== 'evening';
                    const expected =
                        isSlot && day.expected_slots.includes(group);
                    const resolved = isSlot ? day.slots[group] : null;
                    const raw = day.punches
                        .filter((punch) => punch.slot === group)
                        .map((punch) => punch.time);
                    const times = [...raw];
                    if (resolved && !raw.includes(resolved)) {
                        times.unshift(resolved);
                    }
                    if (!expected && times.length === 0) {
                        return null;
                    }

                    return (
                        <div
                            key={group}
                            className={`rounded-md border p-2 ${expected && !resolved ? 'border-dashed border-amber-600 dark:border-amber-400/60' : 'bg-background'}`}
                        >
                            <dt className="text-xs text-muted-foreground">
                                {copy[slotLabels[group]]}
                            </dt>
                            {expected && !resolved && (
                                <dd className="font-medium text-amber-900 dark:text-amber-200">
                                    {copy.missing}
                                </dd>
                            )}
                            {times.map((time, index) => (
                                <dd
                                    key={`${time}-${index}`}
                                    className="font-medium tabular-nums"
                                >
                                    <time dateTime={time}>{time}</time>
                                </dd>
                            ))}
                        </div>
                    );
                })}
            </dl>
        </div>
    );
}
