import InputError from '@/components/input-error';
import EmployeeIdentifierReveal from '@/components/employee-identifier-reveal';
import EmployeeAccountStatusAction from '@/components/employee-account-status-action';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import PasswordInput from '@/components/password-input';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { attendanceStatusStyles } from '@/components/attendance-workspace-controls';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

type ReviewRecord = {
    id: number;
    employeeId: number;
    employeeNumber: string;
    field: string;
    submitted: string | null;
    current: string | null;
    conflict: boolean;
    version: string;
};

type PendingEmployee = {
    id: number;
    employeeNumber: string;
    name: string;
    pendingCount: number;
};

type AuditEntry = {
    id: number;
    action: string;
    actor: string | null;
    subjectId: number | null;
    subjectType: string;
    reactivateEmployeeId: number | null;
    at: string | null;
    details: Record<string, string | number | boolean | null>;
};
type Page<T> = {
    data: T[];
    current_page: number;
    next_page_url: string | null;
    prev_page_url: string | null;
};
type Settings = {
    eligibleFields: string[];
    eligibilities: string[];
    na_fields: Record<string, string[]>;
    privacy_notice: string;
    privacy_notice_version: number | null;
    privacy_notice_is_placeholder: boolean;
    allow_development_placeholder: boolean;
    privacy_notice_history: {
        version: number;
        content: string;
        isDevelopmentPlaceholder: boolean;
        createdBy: string | null;
        createdAt: string | null;
    }[];
};

function ReviewField({ record }: { record: ReviewRecord }) {
    const sensitive =
        record.field === 'tin' || record.field === 'gsis_bp_number'
            ? record.field
            : null;

    return (
        <div className="grid gap-2 border-b py-3 last:border-b-0 sm:grid-cols-[minmax(10rem,0.7fr)_minmax(0,1.3fr)] sm:items-center">
            <label
                htmlFor={`submitted-${record.id}`}
                className="text-sm font-medium capitalize"
            >
                {record.field.replaceAll('_', ' ')}
            </label>
            <div className="space-y-1">
                <Input
                    id={`submitted-${record.id}`}
                    value={record.submitted ?? ''}
                    readOnly
                    aria-label={`${record.field.replaceAll('_', ' ')} submitted value`}
                />
                <p className="text-xs text-muted-foreground">
                    Current record: {record.current ?? 'None recorded'}
                    {record.conflict ? ', differs from submitted value' : ''}
                </p>
                {sensitive && (
                    <div className="flex flex-wrap gap-2">
                        {record.current && (
                            <EmployeeIdentifierReveal
                                employeeId={record.employeeId}
                                field={sensitive}
                                label="current value"
                            />
                        )}
                        {record.submitted && record.submitted !== 'N/A' && (
                            <EmployeeIdentifierReveal
                                employeeId={record.employeeId}
                                field={sensitive}
                                label="submitted value"
                                revisionId={record.id}
                            />
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}

function Pagination({
    previous,
    next,
}: {
    previous: string | null;
    next: string | null;
}) {
    return (
        <div className="flex gap-3">
            {previous && <Link href={previous}>Previous</Link>}
            {next && <Link href={next}>Next</Link>}
        </div>
    );
}

type Copy = Record<string, string>;

function NoticeDialogs({
    settings,
    copy,
    date,
}: {
    settings: Settings;
    copy: Copy;
    date: (value: string | null) => string;
}) {
    const [editing, setEditing] = useState(false);
    const form = useForm({
        privacy_notice: settings.privacy_notice,
        privacy_notice_is_placeholder: settings.privacy_notice_is_placeholder,
    });
    return (
        <>
            <Dialog
                open={editing}
                onOpenChange={(open) => {
                    if (open) {
                        form.setData({
                            privacy_notice: settings.privacy_notice,
                            privacy_notice_is_placeholder:
                                settings.allow_development_placeholder &&
                                settings.privacy_notice_is_placeholder,
                        });
                        form.clearErrors();
                    }
                    setEditing(open);
                }}
            >
                <DialogTrigger asChild>
                    <Button type="button" variant="outline">
                        {copy.review_edit_notice}
                    </Button>
                </DialogTrigger>
                <DialogContent className="sm:max-w-2xl">
                    <DialogTitle>{copy.review_edit_notice}</DialogTitle>
                    <DialogDescription>
                        {copy.review_placeholder_help}
                    </DialogDescription>
                    <form
                        className="space-y-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            if (!form.data.privacy_notice.trim()) {
                                form.setError(
                                    'privacy_notice',
                                    copy.review_empty_notice,
                                );
                                return;
                            }
                            form.put('/hris/profile-review/settings', {
                                preserveScroll: true,
                                onSuccess: () => setEditing(false),
                            });
                        }}
                    >
                        <div className="grid gap-1 text-sm">
                            <label htmlFor="profile-privacy-notice">
                                {copy.review_notice}
                            </label>
                            <textarea
                                id="profile-privacy-notice"
                                className="min-h-52 rounded-md border border-input bg-background p-3 focus-visible:outline-2 focus-visible:outline-ring"
                                aria-invalid={Boolean(
                                    form.errors.privacy_notice,
                                )}
                                aria-describedby={
                                    form.errors.privacy_notice
                                        ? 'profile-privacy-notice-error'
                                        : undefined
                                }
                                maxLength={4000}
                                value={form.data.privacy_notice}
                                onChange={(event) => {
                                    form.setData(
                                        'privacy_notice',
                                        event.target.value,
                                    );
                                    form.clearErrors('privacy_notice');
                                }}
                            />
                            <div id="profile-privacy-notice-error">
                                <InputError
                                    message={form.errors.privacy_notice}
                                />
                            </div>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                disabled={
                                    !settings.allow_development_placeholder
                                }
                                checked={
                                    form.data.privacy_notice_is_placeholder &&
                                    settings.allow_development_placeholder
                                }
                                onChange={(event) =>
                                    form.setData(
                                        'privacy_notice_is_placeholder',
                                        event.target.checked,
                                    )
                                }
                            />
                            {copy.review_placeholder}
                        </label>
                        <InputError
                            message={form.errors.privacy_notice_is_placeholder}
                        />
                        <div className="flex flex-wrap justify-end gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    {copy.review_cancel}
                                </Button>
                            </DialogClose>
                            <Button
                                disabled={
                                    form.processing ||
                                    (settings.privacy_notice_version !== null &&
                                        form.data.privacy_notice.trim() ===
                                            settings.privacy_notice &&
                                        form.data
                                            .privacy_notice_is_placeholder ===
                                            settings.privacy_notice_is_placeholder)
                                }
                            >
                                {copy.review_save_version.replace(
                                    ':version',
                                    String(
                                        (settings.privacy_notice_version ?? 0) +
                                            1,
                                    ),
                                )}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog>
                <DialogTrigger asChild>
                    <Button type="button" variant="outline">
                        {copy.review_history}
                    </Button>
                </DialogTrigger>
                <DialogContent className="sm:max-w-2xl">
                    <DialogTitle>{copy.review_history}</DialogTitle>
                    <DialogDescription>
                        {copy.review_history_description}
                    </DialogDescription>
                    {settings.privacy_notice_history.length === 0 && (
                        <p className="text-sm">{copy.review_no_versions}</p>
                    )}
                    <div className="max-h-[60dvh] space-y-3 overflow-y-auto">
                        {settings.privacy_notice_history.map((notice) => {
                            const current =
                                notice.version ===
                                settings.privacy_notice_version;
                            return (
                                <article
                                    className="space-y-2 rounded-md border p-3"
                                    key={notice.version}
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h3 className="font-semibold">
                                            {copy.review_version.replace(
                                                ':version',
                                                String(notice.version),
                                            )}
                                        </h3>
                                        <span
                                            className={`rounded-full px-2 py-1 text-xs ${attendanceStatusStyles[current ? 'complete' : 'empty']}`}
                                        >
                                            {current
                                                ? copy.review_current
                                                : copy.review_previous}
                                        </span>
                                        {notice.isDevelopmentPlaceholder && (
                                            <span
                                                className={`rounded-full px-2 py-1 text-xs ${attendanceStatusStyles.review}`}
                                            >
                                                {copy.review_placeholder}
                                            </span>
                                        )}
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {notice.createdBy ?? copy.review_system}
                                        , {date(notice.createdAt)}
                                    </p>
                                    <p className="text-sm whitespace-pre-wrap">
                                        {notice.content}
                                    </p>
                                </article>
                            );
                        })}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}

function EligibilityDialog({
    options,
    copy,
}: {
    options: string[];
    copy: Copy;
}) {
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [name, setName] = useState('');
    const [renaming, setRenaming] = useState<string | null>(null);
    const form = useForm({ eligibilities: options });
    const filtered = form.data.eligibilities.filter(
        (option) =>
            option === renaming ||
            option.toLowerCase().includes(search.trim().toLowerCase()),
    );
    const dirty =
        form.data.eligibilities.length !== options.length ||
        form.data.eligibilities.some(
            (option, index) => option !== options[index],
        );
    function updateOption() {
        const next = name.trim();
        if (!next) {
            form.setError('eligibilities', copy.review_empty_option);
            return;
        }
        if (
            form.data.eligibilities.some(
                (option) =>
                    option !== renaming &&
                    option.toLowerCase() === next.toLowerCase(),
            )
        ) {
            form.setError('eligibilities', copy.review_duplicate_option);
            return;
        }
        const middle = form.data.eligibilities.filter(
            (option) =>
                option !== 'None' && option !== 'Other' && option !== renaming,
        );
        form.setData('eligibilities', [
            'None',
            ...[...middle, next].sort((left, right) =>
                left.localeCompare(right, undefined, {
                    sensitivity: 'base',
                    numeric: true,
                }),
            ),
            'Other',
        ]);
        setName('');
        setRenaming(null);
        form.clearErrors();
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    form.setData('eligibilities', options);
                    form.clearErrors();
                    setName('');
                    setSearch('');
                    setRenaming(null);
                }
                setOpen(next);
            }}
        >
            <DialogTrigger asChild>
                <Button type="button" variant="outline">
                    {copy.review_edit_options}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>{copy.review_edit_options}</DialogTitle>
                <DialogDescription>{copy.review_option_help}</DialogDescription>
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        updateOption();
                    }}
                    className="space-y-2"
                >
                    <div className="flex items-end gap-2">
                        <label className="grid flex-1 gap-1 text-sm">
                            {renaming
                                ? copy.review_rename
                                : copy.review_add_option}
                            <Input
                                maxLength={255}
                                value={name}
                                onChange={(event) => {
                                    setName(event.target.value);
                                    form.clearErrors();
                                }}
                            />
                        </label>
                        <Button variant="outline" type="submit">
                            {renaming ? copy.review_rename : copy.review_add}
                        </Button>
                        {renaming && (
                            <Button
                                variant="ghost"
                                type="button"
                                onClick={() => {
                                    setRenaming(null);
                                    setName('');
                                    form.clearErrors();
                                }}
                            >
                                {copy.review_cancel}
                            </Button>
                        )}
                    </div>
                    <InputError message={Object.values(form.errors)[0]} />
                </form>
                <label className="grid gap-1 text-sm">
                    {copy.review_search}
                    <Input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                </label>
                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {copy.review_option_count
                        .replace(':count', String(filtered.length))
                        .replace(
                            ':total',
                            String(form.data.eligibilities.length),
                        )}
                </p>
                <ul className="max-h-[32dvh] divide-y overflow-y-auto">
                    {filtered.map((option) => (
                        <li
                            key={option}
                            className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"
                        >
                            <span>{option}</span>
                            {option === 'None' || option === 'Other' ? (
                                <span className="rounded-full bg-muted px-2 py-1 text-xs">
                                    {copy.review_always}
                                </span>
                            ) : (
                                <div className="flex gap-1">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            setRenaming(option);
                                            setName(option);
                                            form.clearErrors();
                                        }}
                                    >
                                        {copy.review_rename}
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            form.setData(
                                                'eligibilities',
                                                form.data.eligibilities.filter(
                                                    (entry) => entry !== option,
                                                ),
                                            );
                                            if (renaming === option) {
                                                setRenaming(null);
                                                setName('');
                                            }
                                            form.clearErrors();
                                        }}
                                    >
                                        {copy.review_remove}
                                    </Button>
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
                <div className="flex flex-wrap items-center justify-end gap-2">
                    {dirty && (
                        <p className="mr-auto text-sm" role="status">
                            {copy.review_unsaved}
                        </p>
                    )}
                    <DialogClose asChild>
                        <Button type="button" variant="outline">
                            {copy.review_cancel}
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        disabled={
                            !dirty || form.processing || renaming !== null
                        }
                        onClick={() =>
                            form.put('/hris/profile-review/settings', {
                                preserveScroll: true,
                                onSuccess: () => setOpen(false),
                            })
                        }
                    >
                        {copy.review_save_options}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}

function FieldRules({ settings, copy }: { settings: Settings; copy: Copy }) {
    const statuses = [
        'active',
        'inactive',
        'job order',
        'on leave',
        'terminated',
    ];
    const form = useForm({ na_fields: settings.na_fields });
    return (
        <form
            className="workspace-panel space-y-3 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.put('/hris/profile-review/settings', {
                    preserveScroll: true,
                    onSuccess: () => form.setDefaults(),
                });
            }}
        >
            <div className="overflow-x-auto">
                <table className="w-full text-sm [&_td]:p-3 [&_th]:p-3">
                    <thead className="workspace-table-head">
                        <tr>
                            <th scope="col" className="text-left">
                                {copy.review_field}
                            </th>
                            {statuses.map((status) => (
                                <th
                                    scope="col"
                                    key={status}
                                    className="capitalize"
                                >
                                    {copy[
                                        `employee_${status.replaceAll(' ', '_')}`
                                    ] ?? status}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {settings.eligibleFields.map((field) => (
                            <tr className="border-t" key={field}>
                                <th scope="row" className="text-left">
                                    {copy[`review_${field}`]}
                                </th>
                                {statuses.map((status) => (
                                    <td key={status} className="text-center">
                                        <input
                                            type="checkbox"
                                            aria-label={`${copy[`review_${field}`]}, ${copy[`employee_${status.replaceAll(' ', '_')}`] ?? status}`}
                                            checked={
                                                form.data.na_fields[
                                                    status
                                                ]?.includes(field) ?? false
                                            }
                                            onChange={(event) => {
                                                const fields =
                                                    form.data.na_fields[
                                                        status
                                                    ] ?? [];
                                                form.setData('na_fields', {
                                                    ...form.data.na_fields,
                                                    [status]: event.target
                                                        .checked
                                                        ? [...fields, field]
                                                        : fields.filter(
                                                              (value) =>
                                                                  value !==
                                                                  field,
                                                          ),
                                                });
                                            }}
                                        />
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <InputError message={Object.values(form.errors)[0]} />
            <div className="flex flex-wrap items-center gap-3">
                <Button disabled={!form.isDirty || form.processing}>
                    {copy.review_save_rules}
                </Button>
                {form.isDirty && (
                    <p className="text-sm" role="status">
                        {copy.review_unsaved}
                    </p>
                )}
            </div>
        </form>
    );
}

export default function EmployeeProfileReview({
    employees,
    selectedEmployee,
    records,
    audit,
    auditFilter,
    settings,
}: {
    employees: Page<PendingEmployee>;
    selectedEmployee: Omit<PendingEmployee, 'pendingCount'> | null;
    records: ReviewRecord[];
    audit: Page<AuditEntry>;
    auditFilter: string;
    settings: Settings;
}) {
    const {
        props: { onboardingCopy: copy, attendanceLocale },
        url,
    } = usePage<{ onboardingCopy: Copy; attendanceLocale: string }>();
    const params = new URLSearchParams(url.split('?')[1]);
    const [tab, setTab] = useState(
        params.has('audit_filter') || params.has('audit_page')
            ? 'audit'
            : 'queue',
    );
    const format = new Intl.DateTimeFormat(
        attendanceLocale === 'fil' ? 'fil-PH' : 'en-US',
        {
            timeZone: 'Asia/Manila',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true,
        },
    );
    const date = (value: string | null) =>
        value ? format.format(new Date(value)) : '—';
    const form = useForm({
        decisions: records.map((record) => ({
            revision_id: record.id,
            decision: '',
            reason: '',
            version: record.version,
        })),
        decision: '',
        reason: '',
        password: '',
    });
    const keepExistingUnavailable = records.some(
        (record) => record.current === null,
    );

    return (
        <main className="workspace-page">
            <Head title={copy.review_title} />
            <header className="space-y-2">
                <p className="text-sm text-muted-foreground">
                    HRIS / {copy.employee_all} / {copy.review_title}
                </p>
                <h1 className="text-2xl font-semibold">{copy.review_title}</h1>
                <p className="text-sm text-muted-foreground">
                    {settings.privacy_notice_version === null
                        ? copy.review_no_version
                        : copy.review_current_version.replace(
                              ':version',
                              String(settings.privacy_notice_version),
                          )}
                </p>
                <div className="flex flex-wrap gap-2">
                    <Button asChild variant="outline">
                        <Link href="/hris/employees">{copy.employee_back}</Link>
                    </Button>
                    <NoticeDialogs
                        settings={settings}
                        copy={copy}
                        date={date}
                    />
                    <EligibilityDialog
                        options={settings.eligibilities}
                        copy={copy}
                    />
                </div>
            </header>
            <nav
                aria-label={copy.review_title}
                className="flex flex-wrap gap-3 border-b"
            >
                {['queue', 'fields', 'audit'].map((key) => (
                    <button
                        key={key}
                        type="button"
                        aria-current={tab === key ? 'page' : undefined}
                        className="border-b-2 border-transparent px-2 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-ring aria-[current=page]:border-primary"
                        onClick={() => setTab(key)}
                    >
                        {copy[`review_tab_${key}`]}
                    </button>
                ))}
            </nav>
            {tab === 'queue' && (
                <>
                    <section className="workspace-panel space-y-3 p-4">
                        <div>
                            <h2 className="font-semibold">
                                Employees awaiting review
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Select an employee to review all of their
                                submitted profile fields together.
                            </p>
                        </div>
                        {employees.data.length === 0 ? (
                            <p className="text-sm">{copy.review_empty_queue}</p>
                        ) : (
                            <ul className="divide-y">
                                {employees.data.map((employee) => (
                                    <li key={employee.id}>
                                        <Link
                                            href={`/hris/profile-review?page=${employees.current_page}&employee_id=${employee.id}`}
                                            preserveScroll
                                            aria-current={
                                                selectedEmployee?.id ===
                                                employee.id
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className={`flex flex-wrap items-center justify-between gap-2 rounded-md px-3 py-3 transition-colors hover:bg-muted ${
                                                selectedEmployee?.id ===
                                                employee.id
                                                    ? 'bg-muted'
                                                    : ''
                                            }`}
                                        >
                                            <span className="min-w-0">
                                                <span className="block font-medium">
                                                    {employee.name}
                                                </span>
                                                <span className="text-sm text-muted-foreground">
                                                    Employee #
                                                    {employee.employeeNumber}
                                                </span>
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                {employee.pendingCount}{' '}
                                                {employee.pendingCount === 1
                                                    ? 'field'
                                                    : 'fields'}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Pagination
                            previous={employees.prev_page_url}
                            next={employees.next_page_url}
                        />
                    </section>

                    {selectedEmployee && records.length > 0 && (
                        <form
                            className="space-y-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                form.transform((data) => ({
                                    decisions: records.map((record) => ({
                                        revision_id: record.id,
                                        decision: data.decision,
                                        reason: data.reason || null,
                                        version: record.version,
                                    })),
                                    password: data.password,
                                }));
                                form.post('/hris/profile-review/batch', {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <section className="workspace-panel space-y-4 p-4">
                                <div>
                                    <h2 className="font-semibold">
                                        Review {selectedEmployee.name}
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        Employee #
                                        {selectedEmployee.employeeNumber} ·{' '}
                                        {records.length} pending{' '}
                                        {records.length === 1
                                            ? 'field'
                                            : 'fields'}
                                    </p>
                                </div>
                                <div className="divide-y rounded-md border px-3">
                                    {records.map((record) => (
                                        <ReviewField
                                            key={`${record.id}-${record.version}`}
                                            record={record}
                                        />
                                    ))}
                                </div>
                                <label className="block space-y-1 text-sm">
                                    <span>
                                        Decision for this employee’s fields
                                    </span>
                                    <select
                                        className="block h-9 w-full rounded-md border bg-background px-2"
                                        value={form.data.decision}
                                        onChange={(event) => {
                                            form.setData(
                                                'decision',
                                                event.target.value,
                                            );
                                            if (
                                                event.target.value !== 'return'
                                            ) {
                                                form.setData('reason', '');
                                            }
                                        }}
                                        required
                                    >
                                        <option value="">
                                            Choose a decision
                                        </option>
                                        <option value="use_submitted">
                                            Use all submitted values
                                        </option>
                                        <option
                                            value="keep_existing"
                                            disabled={keepExistingUnavailable}
                                        >
                                            Keep all existing values
                                        </option>
                                        <option value="return">
                                            Return all for correction
                                        </option>
                                    </select>
                                    {keepExistingUnavailable && (
                                        <span className="block text-xs text-muted-foreground">
                                            “Keep existing” is unavailable
                                            because at least one submitted field
                                            has no current value.
                                        </span>
                                    )}
                                </label>
                                {form.data.decision === 'return' && (
                                    <label className="block space-y-1 text-sm">
                                        <span>
                                            Reason for returning all fields
                                        </span>
                                        <textarea
                                            className="w-full rounded-md border bg-background p-2"
                                            value={form.data.reason}
                                            onChange={(event) =>
                                                form.setData(
                                                    'reason',
                                                    event.target.value,
                                                )
                                            }
                                            required
                                            maxLength={1000}
                                        />
                                    </label>
                                )}
                                <InputError message={form.errors.decisions} />
                                {Object.entries(form.errors)
                                    .filter(([key]) =>
                                        key.startsWith('decisions.'),
                                    )
                                    .map(([key, error]) => (
                                        <InputError key={key} message={error} />
                                    ))}
                                <label className="block space-y-1 text-sm">
                                    <span>
                                        Current password, if not recently
                                        confirmed
                                    </span>
                                    <PasswordInput
                                        autoComplete="current-password"
                                        value={form.data.password}
                                        onChange={(event) =>
                                            form.setData(
                                                'password',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.password}
                                    />
                                </label>
                                <Button
                                    type="submit"
                                    disabled={
                                        form.processing ||
                                        form.data.decision === '' ||
                                        (form.data.decision === 'return' &&
                                            form.data.reason.trim() === '')
                                    }
                                >
                                    {form.processing
                                        ? 'Saving review...'
                                        : 'Save review for this employee'}
                                </Button>
                            </section>
                        </form>
                    )}
                    {selectedEmployee && records.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            This employee has no pending profile submissions.
                        </p>
                    )}
                </>
            )}
            <div hidden={tab !== 'fields'}>
                <FieldRules settings={settings} copy={copy} />
            </div>
            {tab === 'audit' && (
                <section className="workspace-panel space-y-3 p-4">
                    <div
                        className="flex flex-wrap gap-2"
                        role="group"
                        aria-label={copy.review_tab_audit}
                    >
                        {['all', 'accepted', 'versions'].map((key) => (
                            <Button
                                key={key}
                                variant="outline"
                                type="button"
                                size="sm"
                                aria-pressed={auditFilter === key}
                                className="aria-pressed:border-primary"
                                onClick={() => {
                                    params.delete('audit_page');
                                    params.set('audit_filter', key);
                                    router.get(
                                        '/hris/profile-review',
                                        Object.fromEntries(params),
                                        {
                                            only: ['audit', 'auditFilter'],
                                            preserveState: true,
                                            preserveScroll: true,
                                        },
                                    );
                                }}
                            >
                                {copy[`review_audit_${key}`]}
                            </Button>
                        ))}
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm [&_td]:p-3 [&_th]:p-3">
                            <thead className="workspace-table-head">
                                <tr>
                                    {[
                                        'event',
                                        'by',
                                        'notice_version',
                                        'date_time',
                                    ].map((key) => (
                                        <th key={key} scope="col">
                                            {copy[`review_${key}`]}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {audit.data.map((entry) => (
                                    <tr
                                        key={entry.id}
                                        className="border-t align-top"
                                    >
                                        <td>
                                            <p className="font-medium capitalize">
                                                {copy[
                                                    `review_event_${entry.action.replace('employee.', '')}`
                                                ] ??
                                                    entry.action
                                                        .replace(
                                                            'employee.',
                                                            '',
                                                        )
                                                        .replaceAll('_', ' ')}
                                            </p>
                                            {entry.subjectId !== null && (
                                                <p className="text-xs text-muted-foreground">
                                                    {entry.subjectType} #
                                                    {entry.subjectId}
                                                </p>
                                            )}
                                            {Object.entries(entry.details)
                                                .filter(
                                                    ([key, value]) =>
                                                        key !==
                                                            'notice_version' &&
                                                        value !== null,
                                                )
                                                .map(([key, value]) => (
                                                    <p
                                                        key={key}
                                                        className="text-xs text-muted-foreground"
                                                    >
                                                        {key.replaceAll(
                                                            '_',
                                                            ' ',
                                                        )}
                                                        , {String(value)}
                                                    </p>
                                                ))}
                                            {entry.reactivateEmployeeId !==
                                                null && (
                                                <EmployeeAccountStatusAction
                                                    employeeId={
                                                        entry.reactivateEmployeeId
                                                    }
                                                    action="reactivate"
                                                />
                                            )}
                                        </td>
                                        <td>
                                            {entry.actor ?? copy.review_system}
                                        </td>
                                        <td>
                                            {entry.details.notice_version ??
                                                '—'}
                                        </td>
                                        <td>{date(entry.at)}</td>
                                    </tr>
                                ))}
                                {audit.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="text-center text-muted-foreground"
                                        >
                                            {copy.review_no_events}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination
                        previous={audit.prev_page_url}
                        next={audit.next_page_url}
                    />
                </section>
            )}
        </main>
    );
}
