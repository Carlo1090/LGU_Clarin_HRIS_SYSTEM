import InputError from '@/components/input-error';
import EmployeeIdentifierReveal from '@/components/employee-identifier-reveal';
import EmployeeAccountStatusAction from '@/components/employee-account-status-action';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import PasswordInput from '@/components/password-input';
import WorkspaceHeader from '@/components/workspace-header';
import { index } from '@/routes/hris/resources';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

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
    statuses: string[];
    eligibleFields: string[];
    eligibilities: string[];
    na_fields: Record<string, string[]>;
    privacy_notice: string;
    privacy_notice_version: number | null;
    privacy_notice_is_placeholder: boolean;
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
                    {record.conflict ? ' · differs from submitted value' : ''}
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

function ProfileSettings({ settings }: { settings: Settings }) {
    const form = useForm({
        na_fields: { ...settings.na_fields },
        privacy_notice: settings.privacy_notice,
        privacy_notice_is_placeholder: settings.privacy_notice_is_placeholder,
        eligibilities: [...settings.eligibilities],
    });

    return (
        <details className="workspace-panel p-4">
            <summary className="font-semibold">Profile settings</summary>
            <form
                className="mt-4 space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put('/hris/profile-review/settings', {
                        preserveScroll: true,
                    });
                }}
            >
                <label className="block space-y-1 text-sm">
                    <span>
                        Employee privacy notice
                        {settings.privacy_notice_version !== null
                            ? ` · Current version ${settings.privacy_notice_version}`
                            : ' · Not versioned'}
                    </span>
                    <textarea
                        className="w-full rounded-md border bg-background p-2"
                        value={form.data.privacy_notice}
                        onChange={(event) =>
                            form.setData('privacy_notice', event.target.value)
                        }
                        maxLength={4000}
                    />
                    <span className="block text-xs text-muted-foreground">
                        Saving text creates a version. Save a legacy notice to
                        create its first version. Use DPO-approved wording
                        before release; any development placeholder must be
                        clearly marked.
                    </span>
                    <InputError message={form.errors.privacy_notice} />
                </label>
                <label className="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.privacy_notice_is_placeholder}
                        onChange={(event) =>
                            form.setData(
                                'privacy_notice_is_placeholder',
                                event.target.checked,
                            )
                        }
                    />
                    <span>
                        Mark this version as a development placeholder. It is
                        blocked outside local/test environments and must be
                        replaced with DPO-approved text before release.
                    </span>
                </label>
                <InputError
                    message={form.errors.privacy_notice_is_placeholder}
                />
                <label className="block space-y-1 text-sm">
                    <span>Eligibility options (one per line)</span>
                    <textarea
                        className="min-h-40 w-full rounded-md border bg-background p-2"
                        value={form.data.eligibilities.join('\n')}
                        onChange={(event) =>
                            form.setData(
                                'eligibilities',
                                event.target.value
                                    .split(/\r?\n/)
                                    .map((option) => option.trim())
                                    .filter(Boolean),
                            )
                        }
                    />
                    <span className="block text-xs text-muted-foreground">
                        Keep None and Other. The starting list is the current
                        legacy-template configuration and still needs comparison
                        with the original sheet.
                    </span>
                    <InputError message={form.errors.eligibilities} />
                </label>
                {settings.privacy_notice_history.length > 0 && (
                    <details>
                        <summary className="cursor-pointer text-sm font-medium">
                            Privacy notice version history
                        </summary>
                        <div className="mt-3 space-y-3">
                            {settings.privacy_notice_history.map((notice) => (
                                <article
                                    className="rounded-md border p-3"
                                    key={notice.version}
                                >
                                    <h3 className="text-sm font-medium">
                                        Version {notice.version}
                                        {notice.isDevelopmentPlaceholder
                                            ? ' · Development placeholder'
                                            : ''}
                                    </h3>
                                    <p className="text-xs text-muted-foreground">
                                        {notice.createdBy ?? 'Unknown'} ·{' '}
                                        {notice.createdAt
                                            ? new Date(
                                                  notice.createdAt,
                                              ).toLocaleString('en-PH', {
                                                  timeZone: 'Asia/Manila',
                                              })
                                            : 'Time unavailable'}
                                    </p>
                                    <p className="mt-2 text-sm whitespace-pre-line">
                                        {notice.content}
                                    </p>
                                </article>
                            ))}
                        </div>
                    </details>
                )}
                <h3 className="text-sm font-semibold">
                    Fields that may be marked Not applicable
                </h3>
                {settings.statuses.map((status) => (
                    <fieldset className="space-y-1 text-sm" key={status}>
                        <legend className="font-medium capitalize">
                            {status}
                        </legend>
                        {settings.eligibleFields.map((field) => {
                            const selected = form.data.na_fields[status] ?? [];
                            return (
                                <label
                                    key={field}
                                    className="flex items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        checked={selected.includes(field)}
                                        onChange={(event) => {
                                            form.setData('na_fields', {
                                                ...form.data.na_fields,
                                                [status]: event.target.checked
                                                    ? [...selected, field]
                                                    : selected.filter(
                                                          (value) =>
                                                              value !== field,
                                                      ),
                                            });
                                        }}
                                    />
                                    {field.replaceAll('_', ' ')}
                                </label>
                            );
                        })}
                    </fieldset>
                ))}
                <InputError message={form.errors.na_fields} />
                <Button type="submit" disabled={form.processing}>
                    Save profile settings
                </Button>
            </form>
        </details>
    );
}

export default function EmployeeProfileReview({
    employees,
    selectedEmployee,
    records,
    audit,
    settings,
}: {
    employees: Page<PendingEmployee>;
    selectedEmployee: Omit<PendingEmployee, 'pendingCount'> | null;
    records: ReviewRecord[];
    audit: Page<AuditEntry>;
    settings: Settings;
}) {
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
        <main className="workspace-page max-w-4xl">
            <Head title="Employee profile review" />
            <WorkspaceHeader title="Employee profile review">
                <Button
                    asChild
                    variant="outline"
                    size="sm"
                    className="text-foreground"
                >
                    <Link href={index('employees')}>
                        <ArrowLeft aria-hidden="true" />
                        Back to Employees
                    </Link>
                </Button>
            </WorkspaceHeader>
            <section className="workspace-panel space-y-3 p-4">
                <div>
                    <h2 className="font-semibold">Employees awaiting review</h2>
                    <p className="text-sm text-muted-foreground">
                        Select an employee to review all of their submitted
                        profile fields together.
                    </p>
                </div>
                {employees.data.length === 0 ? (
                    <p className="text-sm">No employees are awaiting review.</p>
                ) : (
                    <ul className="divide-y">
                        {employees.data.map((employee) => (
                            <li key={employee.id}>
                                <Link
                                    href={`/hris/profile-review?page=${employees.current_page}&employee_id=${employee.id}`}
                                    preserveScroll
                                    aria-current={
                                        selectedEmployee?.id === employee.id
                                            ? 'page'
                                            : undefined
                                    }
                                    className={`flex flex-wrap items-center justify-between gap-2 rounded-md px-3 py-3 transition-colors hover:bg-muted ${
                                        selectedEmployee?.id === employee.id
                                            ? 'bg-muted'
                                            : ''
                                    }`}
                                >
                                    <span className="min-w-0">
                                        <span className="block font-medium">
                                            {employee.name}
                                        </span>
                                        <span className="text-sm text-muted-foreground">
                                            Employee #{employee.employeeNumber}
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
                                Employee #{selectedEmployee.employeeNumber} ·{' '}
                                {records.length} pending{' '}
                                {records.length === 1 ? 'field' : 'fields'}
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
                            <span>Decision for this employee’s fields</span>
                            <select
                                className="block h-9 w-full rounded-md border bg-background px-2"
                                value={form.data.decision}
                                onChange={(event) => {
                                    form.setData(
                                        'decision',
                                        event.target.value,
                                    );
                                    if (event.target.value !== 'return') {
                                        form.setData('reason', '');
                                    }
                                }}
                                required
                            >
                                <option value="">Choose a decision</option>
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
                                    “Keep existing” is unavailable because at
                                    least one submitted field has no current
                                    value.
                                </span>
                            )}
                        </label>
                        {form.data.decision === 'return' && (
                            <label className="block space-y-1 text-sm">
                                <span>Reason for returning all fields</span>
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
                            .filter(([key]) => key.startsWith('decisions.'))
                            .map(([key, error]) => (
                                <InputError key={key} message={error} />
                            ))}
                        <label className="block space-y-1 text-sm">
                            <span>
                                Current password, if not recently confirmed
                            </span>
                            <PasswordInput
                                autoComplete="current-password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                            />
                            <InputError message={form.errors.password} />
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
            <ProfileSettings settings={settings} />
            <section className="workspace-panel space-y-3 p-4">
                <h2 className="font-semibold">Account and identifier audit</h2>
                {audit.data.length === 0 && <p>No events recorded.</p>}
                {audit.data.map((entry) => (
                    <article className="border-b py-2 text-sm" key={entry.id}>
                        <p className="font-medium capitalize">
                            {entry.action
                                .replace('employee.', '')
                                .replaceAll('_', ' ')}
                        </p>
                        <p>
                            {entry.actor ?? 'System'} · {entry.subjectType}{' '}
                            {entry.subjectId} ·{' '}
                            {entry.at &&
                                new Date(entry.at).toLocaleString('en-PH', {
                                    timeZone: 'Asia/Manila',
                                })}
                        </p>
                        {Object.entries(entry.details)
                            .filter(([, value]) => value !== null)
                            .map(([key, value]) => (
                                <p key={key}>
                                    {key.replaceAll('_', ' ')} · {String(value)}
                                </p>
                            ))}
                        {entry.reactivateEmployeeId !== null && (
                            <EmployeeAccountStatusAction
                                employeeId={entry.reactivateEmployeeId}
                                action="reactivate"
                            />
                        )}
                    </article>
                ))}
                <Pagination
                    previous={audit.prev_page_url}
                    next={audit.next_page_url}
                />
            </section>
        </main>
    );
}
