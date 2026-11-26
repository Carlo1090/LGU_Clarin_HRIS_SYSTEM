import { BadgeCheck, ChevronDown, Megaphone } from 'lucide-react';
import { useId, useState } from 'react';

import type { DashboardAnnouncement } from './dashboard-announcements';

export default function AnnouncementFeedCard({
    announcement,
    latest = false,
}: {
    announcement: DashboardAnnouncement;
    latest?: boolean;
}) {
    const [expanded, setExpanded] = useState(false);
    const author = announcement.author_name?.trim() || 'Municipal HR office';
    const initials = author.split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();
    const date = (value: string) => new Date(value).toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Manila',
    });
    const longContent = announcement.content.length > 220 || announcement.content.split('\n').length > 3;
    const contentId = useId();

    return (
        <article className="min-w-0 rounded-3xl border border-white/80 bg-card p-5 text-card-foreground shadow-[0_2px_10px_rgba(0,0,0,0.025)] [overflow-wrap:anywhere] sm:p-6 dark:border-border">
            <header className="flex items-center gap-3.5">
                <span aria-hidden="true" className="flex size-12 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-900 ring-1 ring-black/5 dark:bg-emerald-950 dark:text-emerald-200">
                    {initials}
                </span>
                <div className="min-w-0">
                    <p className="flex items-center gap-1.5 text-base font-bold tracking-tight">
                        <span>{author}</span>
                        <BadgeCheck aria-label="Official HR announcement" className="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    </p>
                    <p className="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs leading-relaxed text-muted-foreground">
                        <span>HR office</span>
                        {announcement.visible_at && <>
                            <span aria-hidden="true">&middot;</span>
                            <time dateTime={announcement.visible_at}>{date(announcement.visible_at)} Manila</time>
                        </>}
                    </p>
                </div>
            </header>
            <h3 className="mt-4 text-base font-semibold leading-snug">{announcement.title}</h3>
            <p id={contentId} className={'mt-2 whitespace-pre-wrap text-base leading-relaxed ' + (longContent && !expanded ? 'line-clamp-3' : '')}>
                {announcement.content}
            </p>
            <div className="mt-4 flex flex-wrap items-center gap-2">
                {latest && <span className="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                    <Megaphone aria-hidden="true" className="size-3.5" />Latest announcement
                </span>}
                <span className="rounded-lg border px-2.5 py-1 text-xs font-medium text-muted-foreground">Official memo</span>
                {announcement.ends_at && <span className="rounded-lg border px-2.5 py-1 text-xs text-muted-foreground">
                    Until <time dateTime={announcement.ends_at}>{date(announcement.ends_at)} Manila</time>
                </span>}
            </div>
            {longContent && <button type="button" aria-expanded={expanded} aria-controls={contentId} onClick={() => setExpanded(!expanded)}
                className="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl border px-4 py-3 text-sm font-bold transition-colors hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
                {expanded ? 'Show less' : 'See detail'}
                <ChevronDown aria-hidden="true" className={'size-4 motion-safe:transition-transform ' + (expanded ? 'rotate-180' : '')} />
            </button>}
        </article>
    );
}
