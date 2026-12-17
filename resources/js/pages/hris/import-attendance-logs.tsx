import {
    AttendanceMonthInput,
    AttendanceSearch,
    attendanceSelectClass,
    attendanceStatusStyles,
    useAttendanceCopy,
} from '@/components/attendance-workspace-controls';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { biometricLocalNow } from '@/lib/biometric-link-dates';
import type {
    BiometricPunchGroup,
    ImportBatchSummary,
} from '@/types/attendance';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

type Page<T> = {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
};

type FileRecord = Pick<ImportBatchSummary, 'id' | 'file_name' | 'excluded_at'>;
type Candidate = {
    id: number;
    name: string;
    number: string;
    last_link_end: string | null;
};
type Filters = {
    month?: string;
    assigned?: 1;
    unassigned?: 1;
    q?: string;
    batch?: string;
};
type Punch = {
    id: number;
    punched_at: string;
    device_id: number | null;
    punch_state: number | null;
    verify_mode: number | null;
    raw_status: number | null;
};

const logsUrl = '/hris/attendance/logs';
const groupProps = [
    'groups',
    'month',
    'assigned',
    'unassigned',
    'q',
    'unlinkedCount',
    'batch',
    'selectedId',
    'punches',
];
const actionProps = [
    ...groupProps,
    'latestImport',
    'completedBatches',
    'linkCandidates',
];
const rowButton =
    'underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-ring';

function Paging({
    prev_page_url: previous,
    next_page_url: next,
}: Page<unknown>) {
    const { t } = useAttendanceCopy();
    if (!previous && !next) return null;

    return (
        <nav aria-label={t('record_pages')} className="flex flex-wrap gap-2">
            {previous && (
                <Button asChild variant="outline" size="sm">
                    <Link
                        href={previous}
                        only={groupProps}
                        preserveState
                        preserveScroll
                    >
                        {t('previous')}
                    </Link>
                </Button>
            )}
            {next && (
                <Button asChild variant="outline" size="sm">
                    <Link
                        href={next}
                        only={groupProps}
                        preserveState
                        preserveScroll
                    >
                        {t('next')}
                    </Link>
                </Button>
            )}
        </nav>
    );
}

function StatusChip({
    status,
    excluded,
}: {
    status: ImportBatchSummary['status'];
    excluded?: string | null;
}) {
    const { t } = useAttendanceCopy();
    const label =
        status === 'completed'
            ? excluded
                ? 'excluded'
                : 'included'
            : status === 'pending'
              ? 'processing'
              : status;
    const style =
        label === 'included'
            ? 'complete'
            : label === 'failed' || label === 'processing'
              ? 'review'
              : 'empty';
    return (
        <Badge variant="outline" className={attendanceStatusStyles[style]}>
            {t(label)}
        </Badge>
    );
}

function FileAction({ file, filters }: { file: FileRecord; filters: Filters }) {
    const { t } = useAttendanceCopy();
    const [open, setOpen] = useState(false);
    const [failed, setFailed] = useState(false);
    const excluded = file.excluded_at === null;
    const form = useForm({ reason: '' });
    const action = excluded ? 'exclude' : 'restore';

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (value) {
                    form.resetAndClearErrors();
                    setFailed(false);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="h-auto min-h-8 whitespace-normal sm:whitespace-nowrap"
                >
                    {t(action)}
                </Button>
            </DialogTrigger>
            <DialogContent closeLabel={t('close')}>
                <DialogTitle>{t(action)}</DialogTitle>
                <DialogDescription>
                    {t(excluded ? 'exclude_details' : 'restore_details', {
                        file: file.file_name,
                    })}
                </DialogDescription>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        setFailed(false);
                        if (!form.data.reason.trim()) {
                            form.setError('reason', t('reason_required'));
                            return;
                        }
                        form.transform(({ reason }) => ({
                            ...filters,
                            reason: reason.trim(),
                            excluded,
                        }));
                        form.patch(logsUrl + '/' + file.id + '/exclusion', {
                            only: actionProps,
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                            onNetworkError: () => {
                                setFailed(true);
                            },
                            onHttpException: () => {
                                setFailed(true);
                            },
                        });
                    }}
                >
                    <label className="grid gap-1 text-sm font-medium">
                        {t('reason')}
                        <Input
                            name="reason"
                            value={form.data.reason}
                            maxLength={1000}
                            required
                            aria-invalid={!!form.errors.reason}
                            onChange={(event) =>
                                form.setData('reason', event.target.value)
                            }
                        />
                    </label>
                    {(form.errors.reason || failed) && (
                        <p role="alert" className="text-sm text-destructive">
                            {form.errors.reason || t('save_failed')}
                        </p>
                    )}
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                {t('cancel')}
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={form.processing}
                        >
                            {t(action)}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function LinkEmployee({
    id,
    candidates,
    onLinked,
}: {
    id: number;
    candidates: Candidate[];
    onLinked: () => void;
}) {
    const { t } = useAttendanceCopy();
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const [open, setOpen] = useState(false);
    const [failed, setFailed] = useState(false);
    const form = useForm({
        employee: '',
        biometric_id: id,
        effective_from: '',
    });
    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (value) {
                    form.resetAndClearErrors();
                    setFailed(false);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="mt-2"
                >
                    {t('link_employee')}
                </Button>
            </DialogTrigger>
            <DialogContent closeLabel={t('close')}>
                <DialogTitle>{t('link_employee')}</DialogTitle>
                <DialogDescription>
                    {t('link_description', { id })}
                </DialogDescription>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        if (!form.data.employee) return;
                        setFailed(false);
                        form.transform(({ biometric_id, effective_from }) => ({
                            biometric_id,
                            effective_from,
                        }));
                        form.put(
                            '/hris/employees/' +
                                form.data.employee +
                                '/biometric-id',
                            {
                                only: [
                                    'groups',
                                    'unlinkedCount',
                                    'linkCandidates',
                                    'punches',
                                ],
                                preserveScroll: true,
                                onSuccess: () => {
                                    setOpen(false);
                                    requestAnimationFrame(onLinked);
                                },
                                onNetworkError: () => {
                                    setFailed(true);
                                },
                                onHttpException: () => {
                                    setFailed(true);
                                },
                            },
                        );
                    }}
                >
                    <label className="grid gap-1 text-sm font-medium">
                        {t('employee')}
                        <select
                            name="employee"
                            className={attendanceSelectClass}
                            value={form.data.employee}
                            required
                            onChange={(event) => {
                                const employee = event.target.value;
                                const candidate = candidates.find(
                                    (row) => String(row.id) === employee,
                                );
                                form.setData({
                                    employee,
                                    biometric_id: id,
                                    effective_from:
                                        candidate?.last_link_end?.replace(
                                            ' ',
                                            'T',
                                        ) ??
                                        `${biometricLocalNow().slice(0, 10)}T00:00:00`,
                                });
                                form.clearErrors();
                                setFailed(false);
                            }}
                        >
                            <option value="">{t('choose_employee')}</option>
                            {candidates.map(({ id, name, number }) => (
                                <option key={id} value={id}>
                                    {name} ({number})
                                </option>
                            ))}
                        </select>
                    </label>
                    {form.data.employee && (
                        <label className="grid gap-1 text-sm font-medium">
                            {copy.biometric_start}
                            <Input
                                type="datetime-local"
                                step="1"
                                value={form.data.effective_from}
                                onChange={(event) => {
                                    form.setData(
                                        'effective_from',
                                        event.target.value,
                                    );
                                    form.clearErrors();
                                    setFailed(false);
                                }}
                            />
                            <span className="font-normal text-muted-foreground">
                                {copy.biometric_start_hint}
                            </span>
                        </label>
                    )}
                    {candidates.length === 0 && (
                        <p className="text-sm">{t('no_link_candidates')}</p>
                    )}
                    {(form.errors.biometric_id ||
                        form.errors.effective_from ||
                        failed) && (
                        <p
                            role="alert"
                            className="rounded-md border border-red-700 bg-red-950 px-3 py-2 text-sm text-red-100"
                        >
                            {form.errors.biometric_id ||
                                form.errors.effective_from ||
                                t('save_failed')}
                        </p>
                    )}
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline">
                                {t('cancel')}
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={!form.data.employee || form.processing}
                        >
                            {t('link')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function ImportAttendanceLogs({
    batch,
    latestImport,
    completedBatches,
    groups,
    canLink,
    linkCandidates,
    unlinkedCount,
    unassigned,
    assigned,
    month,
    q,
    selectedId,
    punches,
}: {
    batch: ImportBatchSummary | null;
    latestImport: ImportBatchSummary | null;
    completedBatches: FileRecord[];
    groups: Page<BiometricPunchGroup>;
    canLink: boolean;
    linkCandidates: Candidate[];
    unlinkedCount: number;
    unassigned: boolean;
    assigned: boolean;
    month: string | null;
    q: string;
    selectedId: number | null;
    punches: Page<Punch> | null;
}) {
    const { locale, t } = useAttendanceCopy();
    const { url } = usePage();
    const punchDate = new Intl.DateTimeFormat(locale, {
        timeZone: 'UTC',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
    // Raw punches represent device-local time. Keep their clock values in every browser timezone.
    const formatPunch = (value: string | null) =>
        value ? punchDate.format(new Date(value.replace(' ', 'T') + 'Z')) : '—';
    const input = useRef<HTMLInputElement>(null);
    const groupsHeading = useRef<HTMLHeadingElement>(null);
    const form = useForm<{ file: File | null }>({ file: null });
    const [loading, setLoading] = useState(false);
    const [filterFailed, setFilterFailed] = useState(false);
    const [uploadFailed, setUploadFailed] = useState(false);
    const [pendingFilters, setPendingFilters] = useState<Filters | null>(null);
    const selectedBatch = new URLSearchParams(url.split('?')[1]).get('batch');
    const filters: Filters = {
        month: month ?? undefined,
        unassigned: unassigned ? 1 : undefined,
        assigned: assigned ? 1 : undefined,
        batch: selectedBatch ?? undefined,
        q: q || undefined,
    };
    const assignment = unassigned
        ? 'unassigned'
        : assigned
          ? 'assigned'
          : 'all_ids';

    useEffect(() => {
        if (latestImport?.status !== 'processing') return;
        const timer = window.setInterval(
            () => router.reload({ only: actionProps }),
            2500,
        );
        return () => window.clearInterval(timer);
    }, [latestImport?.status]);

    function filter(change: Filters) {
        const next = { ...(pendingFilters ?? filters), ...change };
        router.get(logsUrl, next, {
            only: groupProps,
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                setLoading(true);
                setPendingFilters(next);
                setFilterFailed(false);
            },
            onFinish: () => {
                setLoading(false);
                setPendingFilters(null);
            },
            onError: () => setFilterFailed(true),
            onNetworkError: () => {
                setFilterFailed(true);
            },
            onHttpException: () => {
                setFilterFailed(true);
            },
        });
    }

    const latestRange = latestImport?.recompute_summary?.date_range;
    const importStatus = latestImport?.status;
    const batchHeading =
        selectedBatch && batch
            ? t('biometric_file', { file: batch.file_name })
            : t('biometric_groups');

    return (
        <div className="workspace-page">
            <Head title={t('import_title')} />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="space-y-1">
                    <p className="text-sm text-muted-foreground">
                        HRIS / {t('records')} / {t('import_title')}
                    </p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('import_title')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('import_description')}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        router.get('/hris/attendance', month ? { month } : {})
                    }
                >
                    {t('back')}
                </Button>
            </header>

            <form
                className="workspace-panel p-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    setUploadFailed(false);
                    if (!form.data.file) {
                        form.setError('file', t('choose_file'));
                        input.current?.focus();
                        return;
                    }
                    const explicitMonth = new URLSearchParams(
                        url.split('?')[1],
                    ).get('month');
                    form.transform(({ file }) => ({
                        file,
                        month: explicitMonth ?? undefined,
                    }));
                    form.post(logsUrl, {
                        preserveScroll: true,
                        onSuccess: () => {
                            form.reset();
                            if (input.current) input.current.value = '';
                        },
                        onNetworkError: () => {
                            setUploadFailed(true);
                        },
                        onHttpException: () => {
                            setUploadFailed(true);
                        },
                    });
                }}
            >
                <div className="flex flex-wrap items-end gap-3">
                    <label className="grid w-full max-w-xl min-w-0 gap-1 text-sm font-medium">
                        {t('file_input')}
                        <Input
                            ref={input}
                            type="file"
                            name="file"
                            accept=".dat,.txt"
                            aria-invalid={!!form.errors.file}
                            aria-describedby={
                                form.errors.file || uploadFailed
                                    ? 'file-error'
                                    : undefined
                            }
                            disabled={form.processing}
                            onChange={(event) => {
                                form.clearErrors('file');
                                setUploadFailed(false);
                                form.setData(
                                    'file',
                                    event.target.files?.[0] ?? null,
                                );
                            }}
                        />
                    </label>
                    <Button type="submit" disabled={form.processing}>
                        {t('import')}
                    </Button>
                </div>
                {(form.errors.file || uploadFailed) && (
                    <p
                        id="file-error"
                        role="alert"
                        className="mt-2 text-sm text-destructive"
                    >
                        {form.errors.file || t('import_failed')}
                    </p>
                )}
                {form.processing && (
                    <p className="mt-2 text-sm" role="status">
                        {t('import_processing')}
                    </p>
                )}
            </form>

            <section
                className="workspace-panel space-y-3 p-4 sm:p-5"
                aria-labelledby="latest-import"
            >
                <h2 id="latest-import" className="text-lg font-semibold">
                    {t('latest_import')}
                </h2>
                {latestImport && importStatus ? (
                    <>
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="font-medium break-all">
                                {latestImport.file_name}
                            </p>
                            <StatusChip
                                status={importStatus}
                                excluded={latestImport.excluded_at}
                            />
                        </div>
                        <p
                            role={
                                importStatus === 'failed' ? 'alert' : 'status'
                            }
                            className="text-sm"
                        >
                            {latestImport.message}
                        </p>
                        <dl className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            {(
                                [
                                    ['lines_read', latestImport.total_lines],
                                    [
                                        'new_punches',
                                        latestImport.inserted_count,
                                    ],
                                    [
                                        'already_imported',
                                        latestImport.duplicate_count,
                                    ],
                                    [
                                        'invalid_lines',
                                        latestImport.invalid_count,
                                    ],
                                ] as const
                            ).map(([key, count]) => (
                                <div
                                    key={key}
                                    className="rounded-lg bg-secondary p-3"
                                >
                                    <dt className="text-sm">{t(key)}</dt>
                                    <dd className="text-xl font-semibold tabular-nums">
                                        {count}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        {latestRange && !latestImport.excluded_at && (
                            <Link
                                className={rowButton + ' inline-block text-sm'}
                                href="/hris/attendance"
                                data={{
                                    month: latestRange.to.slice(0, 7),
                                    period:
                                        Number(latestRange.to.slice(-2)) <= 15
                                            ? 'first'
                                            : 'second',
                                }}
                            >
                                {t('go_to_dtr')}
                            </Link>
                        )}
                        {latestImport.invalid_lines.length > 0 && (
                            <details className="text-sm">
                                <summary className="cursor-pointer font-medium focus-visible:outline-2 focus-visible:outline-ring">
                                    {t('invalid_line_details')}
                                </summary>
                                <ul className="mt-2 max-h-60 space-y-1 overflow-y-auto">
                                    {latestImport.invalid_lines.map(
                                        ({ line, reason }) => (
                                            <li key={line}>
                                                {t('line_number', { line })},{' '}
                                                {reason}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            </details>
                        )}
                    </>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t('no_imports')}
                    </p>
                )}
            </section>

            <section
                className="workspace-panel overflow-hidden"
                aria-labelledby="imported-files"
            >
                <h2 id="imported-files" className="p-4 text-lg font-semibold">
                    {t('imported_files')}
                </h2>
                {completedBatches.length === 0 ? (
                    <p className="px-4 pb-4 text-sm text-muted-foreground">
                        {t('no_completed_files')}
                    </p>
                ) : (
                    <div
                        role="region"
                        aria-labelledby="imported-files"
                        tabIndex={0}
                        className="max-h-80 overflow-auto focus-visible:outline-2 focus-visible:outline-ring"
                    >
                        <table className="w-full text-left text-sm">
                            <thead className="workspace-table-head">
                                <tr>
                                    {['file', 'status', 'action'].map((key) => (
                                        <th
                                            key={key}
                                            scope="col"
                                            className="p-2 font-semibold sm:px-4"
                                        >
                                            {t(key)}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {completedBatches.map((file) => (
                                    <tr key={file.id}>
                                        <th
                                            scope="row"
                                            className="min-w-24 px-2 py-2 font-medium sm:px-4"
                                        >
                                            <Link
                                                className={rowButton}
                                                href={logsUrl}
                                                data={{
                                                    ...filters,
                                                    batch: String(file.id),
                                                }}
                                                aria-current={
                                                    selectedBatch ===
                                                    String(file.id)
                                                        ? 'true'
                                                        : undefined
                                                }
                                                only={groupProps}
                                                preserveState
                                                preserveScroll
                                            >
                                                #{file.id} {file.file_name}
                                            </Link>
                                        </th>
                                        <td className="px-2 py-2 sm:px-4">
                                            <StatusChip
                                                status="completed"
                                                excluded={file.excluded_at}
                                            />
                                        </td>
                                        <td className="px-2 py-2 sm:px-4">
                                            <FileAction
                                                file={file}
                                                filters={filters}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            <section
                className="workspace-panel space-y-3 p-4 sm:p-5"
                aria-labelledby="biometric-groups"
            >
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <h2
                        id="biometric-groups"
                        ref={groupsHeading}
                        tabIndex={-1}
                        className="self-center text-lg font-semibold"
                    >
                        {batchHeading}
                        {month ? ', ' + month : ''}
                    </h2>
                    <AttendanceMonthInput
                        month={month}
                        onChange={(nextMonth) => filter({ month: nextMonth })}
                    />
                </div>
                {selectedBatch && (
                    <Button asChild variant="outline" size="sm">
                        <Link
                            href={logsUrl}
                            data={{ ...filters, batch: undefined }}
                            only={groupProps}
                            preserveScroll
                            preserveState
                        >
                            {t('clear_batch')}
                        </Link>
                    </Button>
                )}
                <p className="text-sm" role="status">
                    {t('unassigned_count', { count: unlinkedCount })}
                </p>
                <div className="flex flex-wrap items-end gap-3">
                    <div
                        className="flex flex-wrap gap-1 rounded-lg border p-1"
                        role="group"
                        aria-label={t('id_status')}
                    >
                        {(['all_ids', 'unassigned', 'assigned'] as const).map(
                            (key) => (
                                <Button
                                    key={key}
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    aria-pressed={assignment === key}
                                    className="aria-pressed:bg-accent aria-pressed:font-semibold aria-pressed:text-accent-foreground"
                                    onClick={() =>
                                        filter({
                                            assigned:
                                                key === 'assigned'
                                                    ? 1
                                                    : undefined,
                                            unassigned:
                                                key === 'unassigned'
                                                    ? 1
                                                    : undefined,
                                        })
                                    }
                                >
                                    {t(key)}
                                </Button>
                            ),
                        )}
                    </div>
                    <AttendanceSearch
                        query={q}
                        label={t('id_search')}
                        onSearch={(search) =>
                            filter({ q: search || undefined })
                        }
                    />
                </div>
                {loading && (
                    <p role="status" className="text-sm">
                        {t('loading')}
                    </p>
                )}
                {filterFailed && (
                    <p role="alert" className="text-sm text-destructive">
                        {t('load_failed')}
                    </p>
                )}
                <div
                    role="region"
                    aria-labelledby="biometric-groups"
                    tabIndex={0}
                    className="overflow-x-auto focus-visible:outline-2 focus-visible:outline-ring"
                >
                    <table
                        aria-busy={loading}
                        className="workspace-record-table w-full text-left text-sm"
                    >
                        <thead className="workspace-table-head">
                            <tr>
                                {[
                                    'biometric_id',
                                    'employee',
                                    'punches',
                                    'first_punch',
                                    'last_punch',
                                ].map((key) => (
                                    <th
                                        key={key}
                                        scope="col"
                                        className="py-2 font-semibold whitespace-nowrap"
                                    >
                                        {t(key)}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {groups.data.map((group) => (
                                <tr key={group.biometric_id}>
                                    <th
                                        scope="row"
                                        className="font-semibold tabular-nums"
                                    >
                                        <Link
                                            href={logsUrl}
                                            data={{
                                                ...filters,
                                                biometric_id:
                                                    group.biometric_id,
                                            }}
                                            className={rowButton}
                                            only={groupProps}
                                            preserveState
                                            preserveScroll
                                            aria-label={t('view_punches', {
                                                id: group.biometric_id,
                                            })}
                                        >
                                            {group.biometric_id}
                                        </Link>
                                    </th>
                                    <td>
                                        <span className="block">
                                            {group.name ??
                                                t(
                                                    group.multiple_owners
                                                        ? 'multiple_owners'
                                                        : 'unassigned',
                                                )}
                                        </span>
                                        {group.employee_number && (
                                            <span className="block text-xs text-muted-foreground">
                                                {group.employee_number}
                                            </span>
                                        )}
                                        {(group.name ||
                                            group.multiple_owners) &&
                                            group.unlinked_count > 0 && (
                                                <span className="block text-xs">
                                                    {t('unassigned_punches', {
                                                        count: group.unlinked_count,
                                                    })}
                                                </span>
                                            )}
                                        {canLink &&
                                            !(
                                                selectedBatch &&
                                                batch?.excluded_at
                                            ) &&
                                            !group.name &&
                                            !group.multiple_owners &&
                                            group.biometric_id > 0 && (
                                                <LinkEmployee
                                                    id={group.biometric_id}
                                                    candidates={linkCandidates}
                                                    onLinked={() =>
                                                        groupsHeading.current?.focus(
                                                            {
                                                                preventScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                            )}
                                    </td>
                                    <td className="tabular-nums">
                                        {group.punch_count}
                                    </td>
                                    <td className="whitespace-nowrap tabular-nums">
                                        {formatPunch(group.first_punch)}
                                    </td>
                                    <td className="whitespace-nowrap tabular-nums">
                                        {formatPunch(group.last_punch)}
                                    </td>
                                </tr>
                            ))}
                            {groups.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="py-6 text-center text-muted-foreground"
                                    >
                                        {t('no_punches')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <Paging {...groups} />

                {selectedId !== null && punches && (
                    <section
                        className="space-y-3 border-t pt-3"
                        aria-labelledby="punch-details"
                    >
                        <h3 id="punch-details" className="font-semibold">
                            {t('biometric_id')}, {selectedId}
                        </h3>
                        {punches.data.length > 0 ? (
                            <ol className="grid gap-2 text-sm tabular-nums sm:grid-cols-2">
                                {punches.data.map((punch) => (
                                    <li key={punch.id}>
                                        {formatPunch(punch.punched_at)},{' '}
                                        {t('punch_state', {
                                            value:
                                                punch.raw_status ??
                                                punch.punch_state ??
                                                t('unknown'),
                                        })}
                                        ,{' '}
                                        {t('verification', {
                                            value:
                                                punch.verify_mode === 1
                                                    ? t('fingerprint')
                                                    : punch.verify_mode === 0
                                                      ? t('pin')
                                                      : (punch.verify_mode ??
                                                        t('unknown')),
                                        })}
                                        ,{' '}
                                        {t('device', {
                                            value:
                                                punch.device_id ?? t('unknown'),
                                        })}
                                    </li>
                                ))}
                            </ol>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                {t('no_punches')}
                            </p>
                        )}
                        <Paging {...punches} />
                    </section>
                )}
            </section>
        </div>
    );
}
