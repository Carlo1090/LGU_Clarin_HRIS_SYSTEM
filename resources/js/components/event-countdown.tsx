import { useEffect, useState } from 'react';

export default function EventCountdown({
    target,
    label,
    finished,
}: {
    target: string;
    label: string;
    finished: string;
}) {
    const deadline = Date.parse(target);
    const [seconds, setSeconds] = useState<number | null>(null);

    useEffect(() => {
        if (!Number.isFinite(deadline)) return;
        let timer: number;
        function tick() {
            const remaining = Math.max(
                0,
                Math.ceil((deadline - Date.now()) / 1000),
            );
            setSeconds(remaining);
            if (remaining > 0) timer = window.setTimeout(tick, 1000);
        }
        tick();
        return () => window.clearTimeout(timer);
    }, [deadline]);

    if (seconds === null || !Number.isFinite(deadline)) return null;
    const units = [
        ['days', Math.floor(seconds / 86400)],
        ['hrs', Math.floor(seconds / 3600) % 24],
        ['min', Math.floor(seconds / 60) % 60],
        ['sec', seconds % 60],
    ] as const;

    return (
        <div className="my-3" role="timer" aria-label={label}>
            {seconds === 0 ? (
                <strong>{finished}</strong>
            ) : (
                <>
                    <p className="mb-1 text-xs font-medium text-muted-foreground">
                        {label}
                    </p>
                    <div className="flex flex-wrap gap-x-4 gap-y-1">
                        {units.map(([unit, value]) => (
                            <span key={unit} className="flex flex-col">
                                <strong className="text-3xl leading-none tracking-tight tabular-nums sm:text-4xl">
                                    {String(value).padStart(2, '0')}
                                </strong>
                                <small className="text-xs text-muted-foreground">
                                    {unit}
                                </small>
                            </span>
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}
