import { useEffect, useRef, useState } from 'react';
import { adjacentMonth, type AttendanceMonth } from '@/lib/employee-attendance';

export function useAttendanceMonth(url: string, month: string) {
    const [data, setData] = useState<AttendanceMonth | null>(null);
    const [failedMonth, setFailedMonth] = useState<string | null>(null);
    const [unauthorized, setUnauthorized] = useState(false);
    const [attempt, setAttempt] = useState(0);
    const cache = useRef(
        new Map<string, { data: AttendanceMonth; time: number }>(),
    );
    const pending = useRef(
        new Map<
            string,
            {
                controller: AbortController;
                promise: Promise<AttendanceMonth>;
            }
        >(),
    );

    useEffect(() => {
        const requests = pending.current;
        const months = cache.current;
        return () => {
            for (const request of requests.values()) {
                request.controller.abort();
            }
            requests.clear();
            months.clear();
        };
    }, [url]);

    useEffect(() => {
        let active = true;

        function load(target: string) {
            const cached = cache.current.get(target);
            if (cached && Date.now() - cached.time < 60_000) {
                return Promise.resolve(cached.data);
            }
            const existing = pending.current.get(target);
            if (existing) {
                return existing.promise;
            }
            const controller = new AbortController();
            const promise = (async () => {
                try {
                    const response = await fetch(`${url}?month=${target}`, {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    });
                    if (
                        response.status === 401 ||
                        response.status === 403 ||
                        response.redirected
                    ) {
                        for (const request of pending.current.values()) {
                            if (request.controller !== controller) {
                                request.controller.abort();
                            }
                        }
                        cache.current.clear();
                        setData(null);
                        setUnauthorized(true);
                        throw new Error('unauthorized');
                    }
                    if (!response.ok) {
                        throw new Error('attendance request failed');
                    }
                    const result: AttendanceMonth = await response.json();
                    const months = cache.current;
                    months.delete(target);
                    months.set(target, { data: result, time: Date.now() });
                    if (months.size > 5) {
                        const oldest = months.keys().next().value;
                        if (oldest) {
                            months.delete(oldest);
                        }
                    }
                    return result;
                } finally {
                    if (
                        pending.current.get(target)?.controller === controller
                    ) {
                        pending.current.delete(target);
                    }
                }
            })();
            pending.current.set(target, { controller, promise });
            return promise;
        }

        const cached = cache.current.get(month);
        if (cached) {
            setData(cached.data);
        }
        void load(month)
            .then((result) => {
                if (active) {
                    setData(result);
                    setFailedMonth(null);
                    setUnauthorized(false);
                    for (const offset of [-1, 1] as const) {
                        const adjacent = adjacentMonth(month, offset);
                        if (adjacent !== month) {
                            void load(adjacent).catch(() => {});
                        }
                    }
                }
            })
            .catch((error: unknown) => {
                if (
                    active &&
                    !(error instanceof Error && error.name === 'AbortError')
                ) {
                    setFailedMonth(month);
                }
            });
        return () => {
            active = false;
        };
    }, [url, month, attempt]);

    return {
        data: data?.month === month ? data : null,
        error: unauthorized || failedMonth === month,
        retry: () => {
            setFailedMonth(null);
            setUnauthorized(false);
            setAttempt((value) => value + 1);
        },
    };
}
