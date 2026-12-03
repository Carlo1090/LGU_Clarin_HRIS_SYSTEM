import { BadgeCheck, ChevronDown, Megaphone } from 'lucide-react';
import { useId, useState } from 'react';

import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import EventCountdown from './event-countdown';
import type { DashboardAnnouncement } from './dashboard-announcements';

export default function AnnouncementFeedCard({
    announcement,
    latest = false,
    showCountdown = false,
}: {
    announcement: DashboardAnnouncement;
    latest?: boolean;
    showCountdown?: boolean;
}) {
    const [expanded, setExpanded] = useState(false);
    const author = announcement.author_name?.trim() || 'Municipal HR office';
    const initials = author
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
    const date = (value: string) =>
        new Date(value).toLocaleString('en-PH', {
            dateStyle: 'medium',
            timeStyle: 'short',
            timeZone: 'Asia/Manila',
        });
    const longContent =
        announcement.content.length > 220 ||
        announcement.content.split('\n').length > 3;
    const contentId = useId();

    const palette = latest
        ? 'border-[#1c4722] bg-[#1c4722] text-white [--muted-foreground:#e1f2d8] [--memo-accent:#a6eb20]'
        : 'border-[#e4e9df] bg-[#f3f5ef] text-[#142014] [--muted-foreground:#5b6758] [--memo-accent:#1c4722] dark:border-[#292e27] dark:bg-[#111111] dark:text-white dark:[--muted-foreground:#c1c5be] dark:[--memo-accent:#a6eb20]';

    return (
        <article
            className={`min-w-0 rounded-3xl border p-5 [overflow-wrap:anywhere] sm:p-6 ${palette}`}
        >
            <header className="flex items-center gap-3.5">
                <Avatar className="size-12" aria-hidden="true">
                    <AvatarImage
                        src={announcement.author_avatar || undefined}
                        alt=""
                        className="object-cover"
                    />
                    <AvatarFallback className="bg-[#a6eb20] text-sm font-bold text-[#142014]">
                        {initials}
                    </AvatarFallback>
                </Avatar>
                <div className="min-w-0">
                    <p className="flex items-center gap-1.5 text-base font-bold tracking-tight">
                        <span>{author}</span>
                        <BadgeCheck
                            aria-label="Official HR announcement"
                            className="size-4 shrink-0 text-[color:var(--memo-accent)]"
                        />
                    </p>
                    <p className="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs leading-relaxed text-muted-foreground">
                        <span>HR office</span>
                        {announcement.visible_at && (
                            <>
                                <span aria-hidden="true">&middot;</span>
                                <time dateTime={announcement.visible_at}>
                                    {date(announcement.visible_at)} Manila
                                </time>
                            </>
                        )}
                    </p>
                </div>
            </header>
            <h3 className="mt-4 text-base leading-snug font-semibold">
                {announcement.title}
            </h3>
            <p
                id={contentId}
                className={
                    'mt-2 text-base leading-relaxed whitespace-pre-wrap ' +
                    (longContent && !expanded ? 'line-clamp-3' : '')
                }
            >
                {announcement.content}
            </p>
            {showCountdown && announcement.ends_at && (
                <EventCountdown
                    target={announcement.ends_at}
                    label="Time until announcement deadline"
                    finished="Announcement deadline reached"
                />
            )}
            <div className="mt-4 flex flex-wrap items-center gap-2">
                {latest && (
                    <span className="inline-flex items-center gap-1.5 rounded-lg bg-[#a6eb20] px-2.5 py-1 text-xs font-medium text-[#142014]">
                        <Megaphone aria-hidden="true" className="size-3.5" />
                        Latest announcement
                    </span>
                )}
                <span className="rounded-lg border border-current/25 px-2.5 py-1 text-xs font-medium text-muted-foreground">
                    Official memo
                </span>
                {announcement.ends_at && (
                    <span className="rounded-lg border border-current/25 px-2.5 py-1 text-xs text-muted-foreground">
                        Until{' '}
                        <time dateTime={announcement.ends_at}>
                            {date(announcement.ends_at)} Manila
                        </time>
                    </span>
                )}
            </div>
            {longContent && (
                <button
                    type="button"
                    aria-expanded={expanded}
                    aria-controls={contentId}
                    onClick={() => setExpanded(!expanded)}
                    className="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl border border-current/30 px-4 py-3 text-sm font-bold transition-colors hover:bg-current/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current"
                >
                    {expanded ? 'Show less' : 'See detail'}
                    <ChevronDown
                        aria-hidden="true"
                        className={
                            'size-4 motion-safe:transition-transform ' +
                            (expanded ? 'rotate-180' : '')
                        }
                    />
                </button>
            )}
        </article>
    );
}
