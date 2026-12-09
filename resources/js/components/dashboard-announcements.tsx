import AnnouncementFeedCard from './announcement-feed-card';

import { Link, usePoll } from '@inertiajs/react';
import { ChevronDown, Clock3, Megaphone } from 'lucide-react';
import { useEffect, useState } from 'react';

export type DashboardAnnouncement = {
    id: number;
    title: string;
    content: string;
    visible_at: string | null;
    ends_at: string | null;
    posted_by?: number | null;
    author_name?: string | null;
    author_avatar?: string | null;
};

function ManilaClock() {
    const [now, setNow] = useState<Date | null>(null);

    useEffect(() => {
        const tick = () => setNow(new Date());
        tick();
        const interval = window.setInterval(tick, 1000);

        return () => window.clearInterval(interval);
    }, []);

    return (
        <div className="inline-flex max-w-full items-center gap-1.5 rounded-full border border-current/20 px-3 py-1.5 text-xs font-semibold">
            <Clock3 className="size-3.5 shrink-0" aria-hidden="true" />
            <span>
                Manila time
                {now && (
                    <>
                        {' · '}
                        <time
                            className="tabular-nums"
                            dateTime={now.toISOString()}
                        >
                            {now.toLocaleTimeString('en-PH', {
                                timeZone: 'Asia/Manila',
                                hour: 'numeric',
                                minute: '2-digit',
                                second: '2-digit',
                            })}
                        </time>
                    </>
                )}
            </span>
        </div>
    );
}

const format = (date: string, options: Intl.DateTimeFormatOptions) =>
    new Date(date).toLocaleString('en-PH', {
        ...options,
        timeZone: 'Asia/Manila',
    });

function AnnouncementSlides({
    announcements,
}: {
    announcements: DashboardAnnouncement[];
}) {
    const [index, setIndex] = useState(0);
    const [paused, setPaused] = useState(false);
    const [hovered, setHovered] = useState(false);
    const [focused, setFocused] = useState(false);
    const [expanded, setExpanded] = useState(false);
    const [reducedMotion, setReducedMotion] = useState(true);
    const count = Math.min(announcements.length, 5);
    const current = index < count ? index : 0;
    const memo = announcements[current];

    useEffect(() => {
        const preference = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        );
        const sync = () => setReducedMotion(preference.matches);
        sync();
        preference.addEventListener('change', sync);
        return () => preference.removeEventListener('change', sync);
    }, []);

    useEffect(() => {
        if (
            count < 2 ||
            paused ||
            hovered ||
            focused ||
            expanded ||
            reducedMotion
        )
            return;
        const timer = window.setInterval(() => {
            if (!document.hidden) setIndex((i) => (i + 1) % count);
        }, 8000);
        return () => window.clearInterval(timer);
    }, [count, paused, hovered, focused, expanded, reducedMotion]);

    if (!memo)
        return (
            <p className="mt-5 text-sm text-muted-foreground">
                No active announcements.
            </p>
        );

    return (
        <div
            className="mt-5 grow"
            role="region"
            aria-roledescription="carousel"
            aria-label="Active HR announcements"
            onMouseEnter={() => setHovered(true)}
            onMouseLeave={() => setHovered(false)}
            onFocusCapture={() => setFocused(true)}
            onBlurCapture={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget))
                    setFocused(false);
            }}
        >
            <AnnouncementFeedCard
                key={memo.id}
                showCountdown
                announcement={memo}
                latest={current === 0}
            />
            {count > 1 && (
                <>
                    <div
                        className="mt-4 flex flex-wrap items-center gap-2"
                        aria-label="Announcement slides"
                    >
                        {announcements.slice(0, count).map((item, i) => (
                            <button
                                type="button"
                                key={item.id}
                                aria-label={'Show announcement: ' + item.title}
                                aria-current={
                                    i === current ? 'true' : undefined
                                }
                                onClick={() => {
                                    setIndex(i);
                                    setPaused(true);
                                }}
                                className="grid size-7 place-items-center rounded-full"
                            >
                                <span
                                    className={
                                        i === current
                                            ? 'h-2 w-5 rounded-full bg-primary'
                                            : 'size-2 rounded-full bg-muted-foreground/50'
                                    }
                                />
                            </button>
                        ))}
                        {!reducedMotion && (
                            <button
                                type="button"
                                className="ml-auto rounded-full border px-3 py-1 text-xs"
                                onClick={() => setPaused(!paused)}
                            >
                                {paused
                                    ? 'Resume slideshow'
                                    : 'Pause slideshow'}
                            </button>
                        )}
                    </div>
                    <button
                        type="button"
                        aria-expanded={expanded}
                        aria-controls="all-active-announcements"
                        onClick={() => setExpanded(!expanded)}
                        className="mt-3 flex w-full items-center justify-between border-t py-3 text-sm font-semibold"
                    >
                        All announcements ({announcements.length})
                        <ChevronDown
                            size={18}
                            aria-hidden="true"
                            className={
                                'motion-safe:transition-transform ' +
                                (expanded ? 'rotate-180' : '')
                            }
                        />
                    </button>
                    <ol
                        id="all-active-announcements"
                        hidden={!expanded}
                        className="space-y-4"
                    >
                        {announcements.map((item, i) => (
                            <li key={item.id}>
                                <AnnouncementFeedCard
                                    announcement={item}
                                    latest={i === 0}
                                />
                            </li>
                        ))}
                    </ol>
                </>
            )}
        </div>
    );
}

export default function DashboardAnnouncements({
    announcements,
    canManage,
    scheduled,
}: {
    scheduled: { id: number; title: string; starts_at: string }[];
    announcements: DashboardAnnouncement[];
    canManage: boolean;
}) {
    usePoll(60000, {
        only: [
            'announcements',
            'scheduledAnnouncements',
            'canManageAnnouncements',
        ],
    });
    return (
        <section aria-label="Announcements" className="space-y-4">
            <article className="flex min-w-0 flex-col rounded-3xl border border-[#e4e9df] bg-card p-4 sm:p-5 dark:border-[#292e27]">
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <span className="rounded-full bg-[#a6eb20] p-3 text-[#142014]">
                            <Megaphone size={19} />
                        </span>
                        <div>
                            <h2 className="font-semibold">HR announcements</h2>
                        </div>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <ManilaClock />
                        {canManage && (
                            <Link
                                className="rounded-full border px-3 py-1.5 text-xs font-semibold"
                                href="/hris/announcements"
                            >
                                Manage announcements
                            </Link>
                        )}
                    </div>
                </header>
                <AnnouncementSlides
                    key={announcements[0]?.id ?? 'empty'}
                    announcements={announcements}
                />
                {canManage && scheduled.length > 0 && (
                    <details className="group mt-4 border-t">
                        <summary className="flex cursor-pointer list-none items-center justify-between gap-3 py-3 text-sm font-semibold [&::-webkit-details-marker]:hidden">
                            Scheduled for publication ({scheduled.length})
                            <ChevronDown
                                aria-hidden="true"
                                size={18}
                                className="group-open:rotate-180 motion-safe:transition-transform"
                            />
                        </summary>
                        <ul className="mt-2 space-y-2">
                            {scheduled.map((item) => (
                                <li key={item.id} className="text-sm">
                                    <span className="font-medium">
                                        {item.title}
                                    </span>
                                    <time
                                        className="block text-xs text-muted-foreground"
                                        dateTime={item.starts_at}
                                    >
                                        {format(item.starts_at, {
                                            dateStyle: 'medium',
                                            timeStyle: 'short',
                                        })}{' '}
                                        Manila time
                                    </time>
                                </li>
                            ))}
                        </ul>
                    </details>
                )}
            </article>
        </section>
    );
}
