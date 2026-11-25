import { Link, usePoll } from '@inertiajs/react';
import { CalendarPlus, ChevronDown, Megaphone } from 'lucide-react';
import { useState } from 'react';

export type DashboardAnnouncement = {
    id: number;
    title: string;
    content: string;
    visible_at: string | null;
    ends_at: string | null;
    posted_by?: number | null;
    author_name?: string | null;
};

const format = (date: string, options: Intl.DateTimeFormatOptions) =>
    new Date(date).toLocaleString('en-PH', { ...options, timeZone: 'Asia/Manila' });

function calendarLink(memo: Pick<DashboardAnnouncement, 'id' | 'title'>, end: string, alarm: string | null = '-PT1H') {
    const stamp = (date: Date) => date.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
    const title = memo.title.replace(/\\/g, '\\\\').replace(/\r\n|\r|\n/g, '\\n').replace(/[,;]/g, '\\$&');
    const event = ['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//LGU Clarin//HRIS//EN','BEGIN:VEVENT',
        'UID:announcement-' + memo.id + '@clarin-hris','DTSTAMP:' + stamp(new Date()),
        'DTSTART:' + stamp(new Date(end)), 'SUMMARY:' + title, ...(alarm ? ['BEGIN:VALARM','ACTION:DISPLAY',
        'DESCRIPTION:HR memo deadline','TRIGGER:' + alarm,'END:VALARM'] : []),'END:VEVENT','END:VCALENDAR',''].join('\r\n');
    return 'data:text/calendar;charset=utf-8,' + encodeURIComponent(event);
}

const reminders = [
    { id: -1, title: 'Payroll & DTR cutoff reminder', date: '2026-11-27', description: 'Review DTR approvals before payroll generation.', trigger: '-P2D', lead: '2 days before cutoff' },
    { id: -2, title: 'Job Order & COS renewal notice', date: '2026-12-15', description: 'Prepare supervisor evaluations for upcoming contract renewals.', trigger: '-P15D', lead: '15 days before renewal' },
];

function ScheduledReminder({ item }: { item: typeof reminders[number] }) {
    const [open, setOpen] = useState(false);
    const [alert, setAlert] = useState(item.id === -1);
    const start = item.date + 'T09:00:00+08:00';
    const panel = 'hr-reminder-' + item.id;
    return <article className="rounded-3xl border bg-[#F4F4F5] p-6 dark:bg-muted">
        <div className="flex flex-wrap items-center justify-between gap-4">
            <time dateTime={start} className="flex items-center gap-2">
                <span className="text-right font-bold">{format(start,{month:'short'})}
                    <small className="block text-xs font-medium text-muted-foreground">{format(start,{weekday:'short'})}</small>
                </span>
                <strong className="text-4xl tracking-tight">{format(start,{day:'numeric'})}</strong>
            </time>
            <div className="min-w-40 flex-1"><h3 className="text-sm font-bold">{item.title}</h3>
                <p className="mt-1 text-xs text-muted-foreground">{item.description}</p></div>
            <div className="ml-auto flex items-center gap-4">
                <label className="relative inline-flex cursor-pointer" title="Include alert in calendar download">
                    <input className="peer sr-only" type="checkbox" role="switch" aria-label={'Include calendar alert for ' + item.title} checked={alert} onChange={e => setAlert(e.target.checked)}/>
                    <span className="h-6 w-11 rounded-full bg-slate-300 peer-checked:bg-slate-800 peer-focus-visible:ring-2 peer-focus-visible:ring-primary motion-safe:transition-colors"/>
                    <span className="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow peer-checked:translate-x-5 motion-safe:transition-transform"/>
                </label>
                <button type="button" aria-expanded={open} aria-controls={panel} aria-label={'Details for ' + item.title} onClick={() => setOpen(!open)} className="rounded-full p-2 hover:bg-background">
                    <ChevronDown size={18} className={'motion-safe:transition-transform ' + (open ? 'rotate-180' : '')}/>
                </button>
            </div>
        </div>
        <div id={panel} inert={!open} className={'grid motion-safe:transition-[grid-template-rows] ' + (open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]')}>
            <div className="overflow-hidden"><div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-sm">
                <p>9:00 AM Manila &middot; {alert ? 'Calendar alert ' + item.lead : 'Calendar alert off'}</p>
                <a href={calendarLink(item,start,alert ? item.trigger : null)} download={item.date + '-hr-reminder.ics'} className="inline-flex items-center gap-2 rounded-full border bg-card px-3 py-2"><CalendarPlus size={16}/>Add to calendar</a>
            </div></div>
        </div>
    </article>;
}

export default function DashboardAnnouncements({ announcements, canManage, tasks, scheduled }: {
    scheduled: { id: number; title: string; starts_at: string }[];
    announcements: DashboardAnnouncement[];
    canManage: boolean;
    tasks: { title: string; count: number; href: string }[];
}) {
    usePoll(60000, { only: ['announcements', 'scheduledAnnouncements', 'canManageAnnouncements'] });
    const [selected, select] = useState<number>();
    const [notesOpen, showNotes] = useState(false);
    const [note, setNote] = useState('');
    const memo = announcements.find(item => item.id === selected) ?? announcements[0];
    const deadlines = announcements.filter(item => item.ends_at).sort((a,b) => Date.parse(a.ends_at!) - Date.parse(b.ends_at!));
    const pending = tasks.filter(task => task.count > 0);
    const card = 'min-w-0 rounded-3xl border bg-card p-5 text-card-foreground shadow-sm sm:p-6';
    return <section aria-label="Announcements" className="space-y-4">
        <div className="grid items-stretch gap-4 lg:grid-cols-3">
            <article className={card + ' flex flex-col lg:col-span-2'}>
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3"><span className="rounded-full bg-lime-100 p-3 text-green-900"><Megaphone size={19}/></span>
                        <div><h2 className="font-semibold">HR announcements</h2><p className="text-xs text-muted-foreground">{memo?.author_name ?? 'Municipal HR office'}</p></div></div>
                    {canManage && <Link className="rounded-full border px-3 py-1.5 text-xs font-semibold" href="/hris/announcements">Manage announcements</Link>}
                </header>
                {memo ? <div className="my-5 grow [overflow-wrap:anywhere]"><h3 className="text-lg font-semibold">{memo.title}</h3>
                    {memo.visible_at && <time className="text-xs text-muted-foreground" dateTime={memo.visible_at}>{format(memo.visible_at,{dateStyle:'medium',timeStyle:'short'})} Manila time</time>}
                    <p className="mt-3 whitespace-pre-wrap text-sm leading-relaxed">{memo.content}</p></div> : <p className="mt-5 text-sm text-muted-foreground">No active announcements.</p>}
                {announcements.length > 1 && <label className="flex flex-wrap items-center gap-3 border-t pt-3 text-sm">Browse memos
                    <select className="min-w-0 max-w-full rounded-lg border bg-background p-2" value={memo.id} onChange={e => select(Number(e.target.value))}>{announcements.map(a => <option key={a.id} value={a.id}>{a.title}</option>)}</select></label>}
                {canManage && scheduled.length > 0 && <div className="mt-4 border-t pt-3">
                    <h3 className="text-sm font-semibold">Scheduled for publication</h3>
                    <ul className="mt-2 space-y-2">{scheduled.map(item => <li key={item.id} className="text-sm">
                        <span className="font-medium">{item.title}</span>
                        <time className="block text-xs text-muted-foreground" dateTime={item.starts_at}>{format(item.starts_at, {dateStyle:'medium',timeStyle:'short'})} Manila time</time>
                    </li>)}</ul>
                </div>}
            </article>
            <aside className={card}><h2 className="font-semibold">Today's to-do</h2><p className="text-xs text-muted-foreground">{format(new Date().toISOString(),{month:'long',day:'numeric'})}</p>
                <div className="my-4 flex rounded-xl bg-muted p-1">{['Work queue','Notes'].map((label,i) => <button type="button" key={label} aria-pressed={notesOpen === Boolean(i)} onClick={() => showNotes(Boolean(i))} className="flex-1 rounded-lg py-2 text-xs font-semibold aria-pressed:bg-card aria-pressed:shadow-sm">{label}</button>)}</div>
                {notesOpen ? <label className="block text-xs text-muted-foreground">Temporary note · clears when you leave this page
                    <textarea className="mt-2 block w-full rounded-xl border bg-background p-3 text-sm text-foreground" value={note} onChange={e => setNote(e.target.value)}/></label>
                    : pending.length ? pending.map(task => <Link className="flex justify-between gap-3 border-b py-2 text-sm last:border-0 hover:underline" key={task.href} href={task.href}>{task.title}<strong>{task.count}</strong></Link>) : <p className="text-sm text-muted-foreground">Your work queue is up to date.</p>}
            </aside>
        </div>
        <h2 className="font-semibold">Scheduled HR reminders</h2>
        {reminders.map(item => <ScheduledReminder key={item.id} item={item}/>)}
        {deadlines.map(item => <details key={item.id} className="rounded-3xl border bg-muted/70 px-5 py-4">
            <summary className="cursor-pointer"><span className="inline-flex max-w-full flex-wrap items-center gap-4 align-middle">
                <span className="text-sm font-semibold">{format(item.ends_at!,{month:'short'})} <b className="text-3xl">{format(item.ends_at!,{day:'numeric'})}</b></span>
                <span className="break-words text-sm font-semibold">{item.title}<small className="block font-normal text-muted-foreground">Announcement deadline</small></span></span></summary>
            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t pt-3 text-sm">Ends {format(item.ends_at!,{dateStyle:'medium',timeStyle:'short'})} Manila time
                <a className="inline-flex items-center gap-2 rounded-full border bg-card px-3 py-2" download={'hr-reminder-' + item.id + '.ics'} href={calendarLink(item,item.ends_at!)}><CalendarPlus size={16}/>Add calendar reminder</a></div>
        </details>)}
    </section>;
}
