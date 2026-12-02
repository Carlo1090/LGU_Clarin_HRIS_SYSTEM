import { CalendarPlus, ChevronDown } from 'lucide-react';
import { useState } from 'react';
import EventCountdown from './event-countdown';

export type ScheduledHrReminder = {
    id: string;
    title: string;
    category: string;
    deadline: string;
};

const format = (date: string, options: Intl.DateTimeFormatOptions) =>
    new Date(date).toLocaleString('en-PH', {
        ...options,
        timeZone: 'Asia/Manila',
    });

function calendarLink(
    memo: ScheduledHrReminder,
    end: string,
    alarm: string | null = '-PT1H',
) {
    const stamp = (date: Date) =>
        date
            .toISOString()
            .replace(/[-:]/g, '')
            .replace(/\.\d{3}/, '');
    const title = memo.title
        .replace(/\\/g, '\\\\')
        .replace(/\r\n|\r|\n/g, '\\n')
        .replace(/[,;]/g, '\\$&');
    const event = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//LGU Clarin//HRIS//EN',
        'BEGIN:VEVENT',
        'UID:' + memo.id + '@clarin-hris',
        'DTSTAMP:' + stamp(new Date()),
        'DTSTART:' + stamp(new Date(end)),
        'SUMMARY:' + title,
        ...(alarm
            ? [
                  'BEGIN:VALARM',
                  'ACTION:DISPLAY',
                  'DESCRIPTION:HR memo deadline',
                  'TRIGGER:' + alarm,
                  'END:VALARM',
              ]
            : []),
        'END:VEVENT',
        'END:VCALENDAR',
        '',
    ].join('\r\n');
    return 'data:text/calendar;charset=utf-8,' + encodeURIComponent(event);
}

function ScheduledReminder({ item }: { item: ScheduledHrReminder }) {
    const [open, setOpen] = useState(false);
    const [alert, setAlert] = useState(true);
    const start = item.deadline;
    const panel = 'hr-reminder-' + item.id;
    return (
        <article className="rounded-3xl border bg-[#F4F4F5] p-6 dark:bg-muted">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <time dateTime={start} className="flex items-center gap-2">
                    <span className="text-right font-bold">
                        {format(start, { month: 'short' })}
                        <small className="block text-xs font-medium text-muted-foreground">
                            {format(start, { weekday: 'short' })}
                        </small>
                    </span>
                    <strong className="text-4xl tracking-tight">
                        {format(start, { day: 'numeric' })}
                    </strong>
                </time>
                <div className="min-w-40 flex-1">
                    <h3 className="text-sm font-bold">{item.title}</h3>
                    <p className="mt-1 text-xs text-muted-foreground">
                        {item.category}
                    </p>
                </div>
                <EventCountdown
                    target={start}
                    label="Time remaining"
                    finished="Reminder time reached"
                />
                <div className="ml-auto flex items-center gap-4">
                    <label
                        className="relative inline-flex cursor-pointer"
                        title="Include alert in calendar download"
                    >
                        <input
                            className="peer sr-only"
                            type="checkbox"
                            role="switch"
                            aria-label={
                                'Include calendar alert for ' + item.title
                            }
                            checked={alert}
                            onChange={(e) => setAlert(e.target.checked)}
                        />
                        <span className="h-6 w-11 rounded-full bg-slate-300 peer-checked:bg-slate-800 peer-focus-visible:ring-2 peer-focus-visible:ring-primary motion-safe:transition-colors" />
                        <span className="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow peer-checked:translate-x-5 motion-safe:transition-transform" />
                    </label>
                    <button
                        type="button"
                        aria-expanded={open}
                        aria-controls={panel}
                        aria-label={'Details for ' + item.title}
                        onClick={() => setOpen(!open)}
                        className="rounded-full p-2 hover:bg-background"
                    >
                        <ChevronDown
                            size={18}
                            className={
                                'motion-safe:transition-transform ' +
                                (open ? 'rotate-180' : '')
                            }
                        />
                    </button>
                </div>
            </div>
            <div
                id={panel}
                inert={!open}
                className={
                    'grid motion-safe:transition-[grid-template-rows] ' +
                    (open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]')
                }
            >
                <div className="overflow-hidden">
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-sm">
                        <p>
                            {format(start, {
                                dateStyle: 'medium',
                                timeStyle: 'short',
                            })}{' '}
                            Manila &middot;{' '}
                            {alert
                                ? 'Calendar alert 1 hour before'
                                : 'Calendar alert off'}
                        </p>
                        <a
                            href={calendarLink(
                                item,
                                start,
                                alert ? '-PT1H' : null,
                            )}
                            download={item.id + '-hr-reminder.ics'}
                            className="inline-flex items-center gap-2 rounded-full border bg-card px-3 py-2"
                        >
                            <CalendarPlus size={16} />
                            Add to calendar
                        </a>
                    </div>
                </div>
            </div>
        </article>
    );
}

export default function ScheduledHrReminders({
    reminders,
}: {
    reminders: ScheduledHrReminder[];
}) {
    return (
        <section aria-labelledby="scheduled-hr-reminders" className="space-y-4">
            <h2 id="scheduled-hr-reminders" className="font-semibold">
                Scheduled HR reminders
            </h2>
            {reminders.length ? (
                reminders.map((item) => (
                    <ScheduledReminder key={item.id} item={item} />
                ))
            ) : (
                <p className="rounded-3xl border bg-card p-6 text-sm text-muted-foreground">
                    No upcoming deadlines.
                </p>
            )}
        </section>
    );
}
