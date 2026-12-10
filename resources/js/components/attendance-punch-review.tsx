export default function AttendancePunchReview({ times }: { times: string[] }) {
    return (
        <span
            className="inline-flex flex-wrap items-center gap-1.5"
            title={times.join(' - ')}
        >
            <span>{times.map((time) => time.slice(0, 5)).join(' - ')}</span>
            <span className="rounded border border-current px-1 text-xs print:hidden">
                Review {times.length} {times.length === 1 ? 'punch' : 'punches'}
            </span>
        </span>
    );
}
