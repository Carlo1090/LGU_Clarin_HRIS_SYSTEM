import { useFeedback } from '@/components/feedback-provider';
import { useTableSearch } from '@/components/table-search';
import PersonAvatar from '@/components/person-avatar';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import AttendanceWorkspaceHeader from '@/components/attendance-workspace-header';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    BiometricPunchGroup,
    ImportBatchSummary,
} from '@/types/attendance';

type Page<T> = {
    data: T[];
    current_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const logsUrl = '/hris/attendance/logs';

function Paging({
    prev_page_url: previous,
    next_page_url: next,
}: Page<unknown>) {
    if (!previous && !next) {
        return null;
    }

    return (
        <div className="flex gap-3 text-sm">
            {previous && (
                <Link className="underline" href={previous}>
                    Previous
                </Link>
            )}
            {next && (
                <Link className="underline" href={next}>
                    Next
                </Link>
            )}
        </div>
    );
}

export default function ImportAttendanceLogs({
    batch,
    completedBatches,
    groups,
    canLink,
    unassigned,
    assigned,
    month,
    selectedId,
    punches,
}: {
    batch: ImportBatchSummary | null;
    completedBatches: Pick<
        ImportBatchSummary,
        'id' | 'file_name' | 'excluded_at'
    >[];
    groups: Page<BiometricPunchGroup>;
    canLink: boolean;
    unassigned: boolean;
    assigned: boolean;
    month: string | null;
    selectedId: number | null;
    punches: Page<{
        id: number;
        punched_at: string;
        device_id: number | null;
        punch_state: number | null;
        verify_mode: number | null;
        work_code: number | null;
        raw_status: number | null;
    }> | null;
}) {
    useEffect(() => {
        if (!batch || batch.status !== 'processing') {
            return;
        }
        const interval = window.setInterval(() => {
            router.reload({
                only: [
                    'batch',
                    'groups',
                    'month',
                    'punches',
                    'completedBatches',
                ],
            });
        }, 2500);
        return () => window.clearInterval(interval);
    }, [batch?.id, batch?.status]);

    const search = useTableSearch(
        groups.data,
        ['Biometric ID', 'Employee', 'Punches', 'First punch', 'Last punch'],
        (g) => [
            g.biometric_id,
            g.employee_number
                ? [g.last_name, g.first_name, g.employee_number].join(' ')
                : 'Unassigned',
            g.punch_count,
            g.first_punch,
            g.last_punch,
        ],
    );
    const feedback = useFeedback();
    const inputRef = useRef<HTMLInputElement>(null);
    const form = useForm<{ file: File | null }>({
        file: null,
    });
    const { url } = usePage();
    const query = new URLSearchParams(url.split('?')[1] ?? '');
    const explicitMonth = query.get('month');
    const selectedBatch = query.get('batch');
    const monthFilter = {
        ...(explicitMonth ? { month: explicitMonth } : {}),
        ...(selectedBatch ? { batch: selectedBatch } : {}),
    };
    const currentFilters = {
        ...monthFilter,
        ...(assigned ? { assigned: 1 } : {}),
        ...(unassigned ? { unassigned: 1 } : {}),
        ...(selectedId === null ? {} : { biometric_id: selectedId }),
    };
    const needsAcknowledgement =
        batch?.status === 'completed' && !batch.acknowledged_at;
    const [actionError, setActionError] = useState('');
    const [fileSearch, setFileSearch] = useState('');
    const [changingExclusion, setChangingExclusion] = useState(false);
    const matchingFiles = completedBatches.filter(
        (item) =>
            String(item.id) === selectedBatch ||
            item.file_name
                .toLowerCase()
                .includes(fileSearch.trim().toLowerCase()),
    );

    useEffect(() => {
        if (!needsAcknowledgement) return;
        const warnOnUnload = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', warnOnUnload);
        const stop = router.on('before', (event) => {
            const target = event.detail.visit.url;
            if (target.pathname.startsWith(`${logsUrl}/`)) return;
            if (target.pathname === logsUrl) {
                const candidate = target.searchParams.get('batch');
                if (
                    event.detail.visit.method === 'get' &&
                    (!candidate || candidate === String(batch?.id))
                )
                    return;
            }
            return window.confirm('Leave this import without confirming it?');
        });
        return () => {
            stop();
            window.removeEventListener('beforeunload', warnOnUnload);
        };
    }, [batch?.id, needsAcknowledgement]);

    function importSelectedFile(file: File) {
        if (!navigator.onLine) return;
        const notification = feedback.progress('Submitting attendance log...');
        const failed = () =>
            notification.error(
                'Attendance import could not be submitted. Check your connection and try again.',
                () => importSelectedFile(file),
            );
        form.transform(() => ({
            file,
            ...(explicitMonth ? { month: explicitMonth } : {}),
            ...(assigned ? { assigned: 1 } : {}),
            ...(unassigned ? { unassigned: 1 } : {}),
            ...(selectedId === null ? {} : { biometric_id: selectedId }),
        }));
        form.post(logsUrl, {
            onCancel: notification.cancel,
            onError: notification.cancel,
            onHttpException: () => {
                failed();
            },
            onNetworkError: () => {
                notification.cancel();
                // The connection listener explains the uncertain result; the server may have received the file.
            },
            onSuccess: () => {
                notification.success('Attendance log imported.');
                form.reset();
                if (inputRef.current) {
                    inputRef.current.value = '';
                }
            },
        });
    }

    async function updateExclusion(
        file: Pick<ImportBatchSummary, 'id' | 'file_name' | 'excluded_at'>,
    ) {
        if (changingExclusion) return;
        const excluded = !file.excluded_at;
        const action = excluded ? 'Exclude' : 'Restore';

        const reason = window
            .prompt(`${action} "${file.file_name}". Enter the reason.`)
            ?.trim();
        if (reason === undefined) return;
        if (reason.length === 0 || reason.length > 1000) {
            setActionError(
                'Enter an exclusion or restoration reason of 1 to 1,000 characters.',
            );
            return;
        }

        if (
            excluded &&
            !(await feedback.confirm(
                `Remove "${file.file_name}" from attendance calculations? Its original punches will stay in import history and can be restored.`,
                'Remove from attendance',
            ))
        ) {
            return;
        }

        setActionError('');
        router.patch(
            `${logsUrl}/${file.id}/exclusion`,
            { ...currentFilters, excluded, reason },
            {
                preserveScroll: true,
                onStart: () => setChangingExclusion(true),
                onFinish: () => setChangingExclusion(false),
                onError: (errors) =>
                    setActionError(
                        errors.reason ||
                            'The import status could not be changed.',
                    ),
            },
        );
    }

    function confirmAndShowAll() {
        if (!batch) return;
        router.patch(
            `${logsUrl}/${batch.id}/acknowledgement`,
            explicitMonth ? { month: explicitMonth } : {},
        );
    }

    return (
        <main className="workspace-page">
            <Head title="Import Attendance Logs" />
            <AttendanceWorkspaceHeader
                active="import"
                month={month}
                canManage
            />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-xl font-semibold">
                    Import Attendance Logs
                </h2>
                <Button asChild variant="outline">
                    <Link href="/hris/employees">Link IDs on Employees</Link>
                </Button>
            </div>
            <div className="workspace-panel space-y-4 p-5">
                <div className="max-w-xl space-y-2">
                    <label
                        htmlFor="attendance-log"
                        className="text-sm font-medium"
                    >
                        Biometric log file (.dat or .txt)
                    </label>
                    <Input
                        id="attendance-log"
                        ref={inputRef}
                        type="file"
                        accept=".dat,.txt"
                        required
                        disabled={form.processing}
                        onChange={(event) => {
                            const file = event.target.files?.[0];
                            form.clearErrors('file');
                            if (file) {
                                importSelectedFile(file);
                            }
                        }}
                    />
                    {form.errors.file && (
                        <p role="alert" className="text-sm text-destructive">
                            {form.errors.file}
                        </p>
                    )}
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    {form.processing && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            {form.progress && form.progress.percentage !== 100
                                ? `Uploading ${form.progress.percentage ?? 0}%`
                                : 'Processing attendance logâ€¦'}
                        </p>
                    )}
                </div>
            </div>

            {completedBatches.length > 0 && (
                <div className="grid gap-2 sm:grid-cols-2">
                    <label className="flex flex-col gap-1 text-sm">
                        Search imported files
                        <Input
                            type="search"
                            value={fileSearch}
                            onChange={(event) =>
                                setFileSearch(event.target.value)
                            }
                            placeholder="Search by filename"
                        />
                    </label>
                    <label className="flex flex-col gap-1 text-sm">
                        Imported files
                        <select
                            className="rounded-md border bg-background p-2"
                            value={selectedBatch ?? ''}
                            onChange={(event) => {
                                setActionError('');
                                router.get(
                                    logsUrl,
                                    event.target.value
                                        ? { batch: event.target.value }
                                        : {},
                                );
                            }}
                        >
                            <option value="">All included files</option>
                            {matchingFiles.map((item) => (
                                <option key={item.id} value={item.id}>
                                    #{item.id} {item.file_name}
                                    {item.excluded_at && ' (excluded)'}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
            )}

            {completedBatches.length > 0 && (
                <section className="workspace-panel space-y-3 p-4">
                    <h2 className="font-semibold">Manage imported files</h2>
                    {actionError && (
                        <p role="alert" className="text-sm text-destructive">
                            {actionError}
                        </p>
                    )}
                    {matchingFiles.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No matching files.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {matchingFiles.map((file) => (
                                <li
                                    key={file.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-2"
                                >
                                    <span className="break-all">
                                        #{file.id} {file.file_name}
                                    </span>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            file.excluded_at
                                                ? 'outline'
                                                : 'destructive'
                                        }
                                        aria-label={`${file.excluded_at ? 'Restore' : 'Remove'} import #${file.id} ${file.file_name}`}
                                        onClick={() =>
                                            void updateExclusion(file)
                                        }
                                        disabled={changingExclusion}
                                    >
                                        {file.excluded_at
                                            ? 'Restore'
                                            : 'Remove from attendance'}
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            {batch && (
                <section
                    className="workspace-panel space-y-3 p-5"
                    aria-labelledby="import-summary"
                >
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2
                            id="import-summary"
                            className="text-lg font-semibold"
                        >
                            Import summary
                        </h2>
                        <div className="flex flex-wrap items-center gap-2">
                            {needsAcknowledgement && (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={confirmAndShowAll}
                                >
                                    Confirm and show all IDs
                                </Button>
                            )}
                        </div>
                    </div>
                    <p className="text-sm break-all text-muted-foreground">
                        {batch.file_name}
                        {batch.excluded_at && ' (excluded)'}
                    </p>
                    {batch.acknowledged_at && (
                        <p className="text-sm">Confirmed</p>
                    )}
                    {batch.status === 'processing' && (
                        <p
                            className="text-sm text-blue-700 dark:text-blue-300"
                            role="status"
                        >
                            Import is processing in the background.
                        </p>
                    )}
                    {batch.status === 'failed' && (
                        <p className="text-sm text-destructive" role="alert">
                            Import failed
                            {batch.error_message
                                ? `: ${batch.error_message}`
                                : '.'}
                        </p>
                    )}
                    {batch.status === 'completed' && (
                        <div role="status" className="space-y-2 text-sm">
                            <p>
                                Import complete. {batch.inserted_count} rows
                                imported and{' '}
                                {batch.duplicate_count + batch.invalid_count}{' '}
                                skipped.
                                {batch.recompute_summary?.date_range
                                    ? ` Dates covered: ${batch.recompute_summary.date_range.from} to ${batch.recompute_summary.date_range.to}.`
                                    : ' No punch dates available for this batch.'}
                            </p>
                            {batch.recompute_summary?.date_range && (
                                <a
                                    className="font-medium underline"
                                    href={`/hris/attendance?month=${batch.recompute_summary.date_range.to.slice(0, 7)}&period=${Number(batch.recompute_summary.date_range.to.slice(-2)) <= 15 ? 'first' : 'second'}`}
                                >
                                    Choose an employee to view DTR
                                </a>
                            )}
                        </div>
                    )}
                    <dl className="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        {[
                            ['Punch lines read', batch.total_lines],
                            ['Imported', batch.inserted_count],
                            ['Duplicates', batch.duplicate_count],
                            ['Invalid', batch.invalid_count],
                        ].map(([label, count]) => (
                            <div
                                key={label}
                                className="rounded-lg bg-muted p-3"
                            >
                                <dt>{label}</dt>
                                <dd className="text-xl font-semibold tabular-nums">
                                    {count}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {batch.recompute_summary && (
                        <div className="space-y-1 text-sm">
                            <p>
                                Employees affected{' '}
                                {batch.recompute_summary.employees_affected}
                            </p>
                            <p>
                                Unlinked machine IDs{' '}
                                {batch.recompute_summary.unlinked_machine_ids.join(
                                    ', ',
                                ) || 'None'}
                            </p>
                        </div>
                    )}
                    {batch.invalid_lines.length > 0 && (
                        <details className="text-sm">
                            <summary className="cursor-pointer font-medium">
                                {batch.invalid_count >
                                batch.invalid_lines.length
                                    ? `First ${batch.invalid_lines.length} invalid lines`
                                    : 'Invalid line details'}
                            </summary>
                            <ul className="mt-2 max-h-60 space-y-1 overflow-y-auto">
                                {batch.invalid_lines.map(({ line, reason }) => (
                                    <li key={line}>
                                        Line {line} â€” {reason}
                                    </li>
                                ))}
                            </ul>
                        </details>
                    )}
                </section>
            )}

            {selectedId !== null && punches && (
                <section
                    className="workspace-panel space-y-3 p-5"
                    aria-labelledby="punches-heading"
                >
                    <h2 id="punches-heading" className="text-lg font-semibold">
                        Punches for Biometric ID {selectedId}
                    </h2>
                    {punches.data.length ? (
                        <ol className="grid gap-2 text-sm tabular-nums sm:grid-cols-2 lg:grid-cols-3">
                            {punches.data.map((punch) => (
                                <li key={punch.id}>
                                    {punch.punched_at} Â· state{' '}
                                    {punch.raw_status ??
                                        punch.punch_state ??
                                        'unknown'}{' '}
                                    Â· verify{' '}
                                    {punch.verify_mode === 1
                                        ? 'fingerprint'
                                        : punch.verify_mode === 0
                                          ? 'PIN'
                                          : (punch.verify_mode ??
                                            'unknown')}{' '}
                                    Â· device {punch.device_id ?? 'â€”'}
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            No punches found.
                        </p>
                    )}
                    <Paging {...punches} />
                </section>
            )}

            {selectedBatch && batch?.excluded_at && (
                <p className="text-sm text-muted-foreground">
                    This file is excluded from attendance. Its stored punches
                    are shown for review.
                </p>
            )}

            <section
                className="workspace-panel space-y-3 p-5"
                aria-labelledby="biometric-groups"
            >
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="biometric-groups" className="text-lg font-semibold">
                        {selectedBatch && batch
                            ? `Punches in ${batch.file_name}`
                            : 'Imported punches by Biometric ID'}
                        {month ? ` Â· ${month}` : ''}
                    </h2>
                    <div className="flex flex-wrap items-center gap-2">
                        <label className="flex items-center gap-2 text-sm">
                            Month
                            <Input
                                type="month"
                                value={month ?? ''}
                                onChange={(event) =>
                                    router.get(logsUrl, {
                                        ...currentFilters,
                                        month: event.target.value || undefined,
                                    })
                                }
                            />
                        </label>
                        <Button
                            asChild
                            size="sm"
                            variant={
                                !unassigned && !assigned ? 'default' : 'outline'
                            }
                        >
                            <Link href={logsUrl} data={monthFilter}>
                                Show all IDs
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="sm"
                            variant={unassigned ? 'default' : 'outline'}
                        >
                            <Link
                                href={logsUrl}
                                data={{ ...monthFilter, unassigned: 1 }}
                            >
                                Show unassigned IDs
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="sm"
                            variant={assigned ? 'default' : 'outline'}
                        >
                            <Link
                                href={logsUrl}
                                data={{ ...monthFilter, assigned: 1 }}
                            >
                                Show assigned IDs
                            </Link>
                        </Button>
                    </div>
                </div>
                {search.toolbar}
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm whitespace-nowrap">
                        <thead className="workspace-table-head">
                            <tr>
                                {[
                                    'Biometric ID',
                                    'Employee',
                                    'Punches',
                                    'First punch',
                                    'Last punch',
                                ].map((label) => (
                                    <th
                                        key={label}
                                        scope="col"
                                        className="p-3 font-medium"
                                    >
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {search.rows.map((group) => (
                                <tr
                                    key={group.biometric_id}
                                    className="border-b"
                                >
                                    <th scope="row" className="p-3 font-medium">
                                        {group.biometric_id}
                                    </th>
                                    <td className="p-3">
                                        {group.employee_number ? (
                                            <span className="inline-flex items-center gap-2">
                                                <PersonAvatar
                                                    name={`${group.first_name ?? ''} ${group.last_name ?? ''}`.trim()}
                                                    src={group.avatar}
                                                />
                                                {`${group.last_name}, ${group.first_name} (${group.employee_number})`}
                                            </span>
                                        ) : group.multiple_owners ? (
                                            'Multiple holders'
                                        ) : (
                                            'Unassigned'
                                        )}
                                        {canLink &&
                                            group.biometric_id > 0 &&
                                            group.unlinked_count > 0 && (
                                                <Link
                                                    href="/hris/employees"
                                                    data={{
                                                        assign_biometric_id:
                                                            group.biometric_id,
                                                    }}
                                                    className="mt-1 block underline"
                                                >
                                                    Link to employee
                                                </Link>
                                            )}
                                    </td>
                                    <td className="p-3 tabular-nums">
                                        {group.punch_count}
                                    </td>
                                    <td className="p-3 tabular-nums">
                                        {group.first_punch}
                                    </td>
                                    <td className="p-3 tabular-nums">
                                        {group.last_punch}
                                    </td>
                                </tr>
                            ))}
                            {!search.rows.length && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-5 text-center text-muted-foreground"
                                    >
                                        No biometric IDs found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <Paging {...groups} />
            </section>
        </main>
    );
}
