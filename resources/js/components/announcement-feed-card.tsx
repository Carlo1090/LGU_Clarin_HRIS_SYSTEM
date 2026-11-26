import { Bookmark, Heart, Megaphone, Send } from 'lucide-react';
import { useState } from 'react';

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

import type { DashboardAnnouncement } from './dashboard-announcements';

function formatDate(value: string) {
    return new Date(value).toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Manila',
    });
}

function Sunburst({ className = '' }: { className?: string }) {
    return (
        <svg aria-hidden="true" viewBox="0 0 100 100" className={className} fill="currentColor">
            {Array.from({ length: 16 }, (_, i) => (
                <polygon key={i} points="50,6 53.2,37 46.8,37" transform={`rotate(${i * 22.5} 50 50)`} />
            ))}
        </svg>
    );
}

export default function AnnouncementFeedCard({
    announcement,
    latest = false,
}: {
    announcement: DashboardAnnouncement;
    latest?: boolean;
}) {
    const [liked, setLiked] = useState(false);
    const [saved, setSaved] = useState(false);
    const [status, setStatus] = useState('');
    const author = announcement.author_name?.trim() || 'Municipal HR office';
    const text = [
        announcement.title,
        '',
        announcement.content,
        '',
        'Posted by ' + author,
        announcement.visible_at ? 'Published: ' + formatDate(announcement.visible_at) + ' Manila' : '',
        announcement.ends_at ? 'Deadline: ' + formatDate(announcement.ends_at) + ' Manila' : '',
    ].filter(line => line !== '').join('\n\n');
    const actionClass = 'inline-flex min-h-10 items-center justify-center gap-2 rounded-lg px-2 text-sm font-medium transition-colors hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

    function saveNotice() {
        const url = URL.createObjectURL(new Blob([text], { type: 'text/plain;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'hr-announcement-' + announcement.id + '.txt';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        setSaved(true);
        setStatus('Announcement downloaded.');
    }

    async function shareNotice() {
        try {
            if (navigator.share) {
                await navigator.share({ title: announcement.title, text });
                setStatus('Announcement shared.');
            } else {
                await navigator.clipboard.writeText(text);
                setStatus('Announcement text copied to clipboard.');
            }
        } catch (error) {
            if (error instanceof Error && error.name === 'AbortError') return;
            setStatus('Sharing is unavailable. Use Save to download this announcement.');
        }
    }

    return (
        <article aria-label={'Announcement: ' + announcement.title} className="mx-auto w-full max-w-[540px] min-w-0 overflow-hidden rounded-2xl border border-[#EAECEF] bg-card text-card-foreground shadow-[0_2px_12px_rgba(17,24,39,0.04),0_1px_2px_rgba(17,24,39,0.03)] [overflow-wrap:anywhere] dark:border-border">
            <div className="p-5 pb-4 sm:p-6 sm:pb-4">
                <header className="flex items-center gap-3.5">
                    <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-[#EDEDED] ring-1 ring-black/[0.04] dark:bg-muted">
                        <Sunburst className="size-[30px] text-orange-500" />
                    </span>
                    <div className="min-w-0 leading-tight">
                        <p className="text-base font-semibold tracking-tight">{author}</p>
                        <p className="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs leading-relaxed text-muted-foreground">
                            <span>Municipal HR office</span>
                            {announcement.visible_at && <>
                                <span aria-hidden="true">&middot;</span>
                                <time dateTime={announcement.visible_at}>{formatDate(announcement.visible_at)} Manila</time>
                            </>}
                        </p>
                    </div>
                </header>

                <div className="mt-4 space-y-3 text-base leading-relaxed">
                    <h3 className="font-medium">{announcement.title}</h3>
                    <p className="line-clamp-3 whitespace-pre-wrap">{announcement.content}</p>
                </div>

                <Dialog>
                    <DialogTrigger asChild>
                        <button type="button" aria-label={'Read full announcement: ' + announcement.title}
                            className="group relative mt-4 block w-full overflow-hidden rounded-[14px] border border-[#1F1F23] bg-[#050507] text-left text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-500">
                            <svg aria-hidden="true" className="pointer-events-none absolute inset-0 size-full text-indigo-400/20" viewBox="0 0 500 280" preserveAspectRatio="none" fill="none">
                                <ellipse cx="250" cy="112" rx="210" ry="75" fill="#6366F1" opacity=".08" />
                                <g stroke="currentColor" strokeWidth=".75">
                                    {[74, 90, 110, 136, 170, 214, 260].map(y => <path key={y} d={`M0 ${y}H500`} />)}
                                    {[-60, 25, 95, 155, 205, 250, 295, 345, 405, 475, 560].map(x => <path key={x} d={`M250 42L${x} 280`} />)}
                                </g>
                            </svg>
                            <span aria-hidden="true" className="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#050507] via-transparent to-[#050507]/90" />
                            <div className="relative px-4 pt-4 sm:px-5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="flex items-center gap-1.5 text-xs font-semibold">
                                        <Sunburst className="size-5 text-orange-500" />Clarin HRIS
                                    </span>
                                    <span className="rounded border border-white/15 bg-white/5 px-2 py-1 text-xs text-zinc-300">
                                        {latest ? 'Latest announcement' : 'HR announcement'}
                                    </span>
                                </div>
                                <div className="mx-auto flex max-w-sm flex-col items-center px-1 py-7 text-center sm:py-8">
                                    <span className="text-xs font-medium tracking-widest text-orange-400 uppercase">Official HR memo</span>
                                    <span className="mt-2 line-clamp-3 text-xl leading-tight font-bold tracking-tight sm:text-2xl">{announcement.title}</span>
                                    <span className="mt-2 line-clamp-2 text-sm leading-relaxed text-zinc-400">{announcement.content}</span>
                                    <span className="mt-4 rounded-md bg-white px-3.5 py-2 text-sm font-semibold text-zinc-950 transition-colors group-hover:bg-orange-50">Read announcement</span>
                                </div>
                                <div className="grid grid-cols-2 gap-2.5">
                                    <span className="min-w-0 rounded-t-lg border border-b-0 border-white/10 bg-[#0E0E12]/95 p-3">
                                        <span className="block text-xs text-zinc-400">Published by</span>
                                        <span className="mt-1 block truncate text-sm font-semibold">{author}</span>
                                    </span>
                                    <span className="min-w-0 rounded-t-lg border border-b-0 border-white/10 bg-[#0E0E12]/95 p-3">
                                        <span className="block text-xs text-zinc-400">{announcement.ends_at ? 'Deadline' : 'Audience'}</span>
                                        <span className="mt-1 block text-sm font-semibold">
                                            {announcement.ends_at ? <time dateTime={announcement.ends_at}>{formatDate(announcement.ends_at)} Manila</time> : 'LGU personnel'}
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </button>
                    </DialogTrigger>
                    <DialogContent className="max-h-[85dvh] overflow-y-auto rounded-2xl">
                        <DialogHeader className="pr-6 text-left">
                            <span className="flex items-center gap-2 text-sm font-medium text-orange-600 dark:text-orange-400"><Megaphone aria-hidden="true" className="size-4" />HR announcement</span>
                            <DialogTitle className="text-xl leading-snug [overflow-wrap:anywhere]">{announcement.title}</DialogTitle>
                            <DialogDescription>
                                {author}{announcement.visible_at && <> &middot; {formatDate(announcement.visible_at)} Manila</>}
                            </DialogDescription>
                        </DialogHeader>
                        <p className="whitespace-pre-wrap text-base leading-relaxed [overflow-wrap:anywhere]">{announcement.content}</p>
                        {announcement.ends_at && <p className="border-t pt-4 text-sm text-muted-foreground">Deadline: <time dateTime={announcement.ends_at}>{formatDate(announcement.ends_at)} Manila</time></p>}
                    </DialogContent>
                </Dialog>
            </div>

            <footer className="flex items-center justify-between border-t border-[#F1F3F5] px-5 py-2.5 sm:px-9 dark:border-border">
                <button type="button" aria-pressed={liked} title="Like this announcement for this visit" onClick={() => setLiked(!liked)}
                    className={actionClass + (liked ? ' text-rose-600 dark:text-rose-400' : '')}>
                    <Heart aria-hidden="true" className="size-[19px]" strokeWidth={1.75} fill={liked ? 'currentColor' : 'none'} />
                    {liked ? 'Liked' : 'Like'}
                </button>
                <button type="button" title="Download announcement as a text file" onClick={saveNotice} className={actionClass}>
                    <Bookmark aria-hidden="true" className="size-[18px]" strokeWidth={1.75} fill={saved ? 'currentColor' : 'none'} />
                    {saved ? 'Saved' : 'Save'}
                </button>
                <button type="button" onClick={shareNotice} className={actionClass}>
                    <Send aria-hidden="true" className="size-[18px]" strokeWidth={1.75} />Share
                </button>
            </footer>
            <p role="status" aria-live="polite" className={status ? 'border-t px-5 py-2 text-xs text-muted-foreground' : 'sr-only'}>{status}</p>
        </article>
    );
}
