import InputError from '@/components/input-error';
import EmployeeIdentifierReveal from '@/components/employee-identifier-reveal';
import EmployeeAccountStatusAction from '@/components/employee-account-status-action';
import { Button } from '@/components/ui/button';
import PasswordInput from '@/components/password-input';
import WorkspaceHeader from '@/components/workspace-header';
import { Head, Link, router, useForm } from '@inertiajs/react';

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

type ReviewDecision = {
    revision_id: number;
    decision: string;
    reason: string;
    version: string;
};

function ReviewField({
    record,
    decision,
    reason,
    decisionError,
    reasonError,
    onDecisionChange,
    onReasonChange,
}: {
    record: ReviewRecord;
    decision: string;
    reason: string;
    decisionError?: string;
    reasonError?: string;
    onDecisionChange: (decision: string) => void;
    onReasonChange: (reason: string) => void;
}) {
    const sensitive =
        record.field === 'tin' || record.field === 'gsis_bp_number'
            ? record.field
            : null;

    return (
        <article className="workspace-panel space-y-3 p-4">
            <h2 className="font-semibold">
                {record.employeeNumber} · {record.field.replaceAll('_', ' ')}
            </h2>
            {record.conflict && (
                <p className="text-sm font-medium">
                    The submitted value differs from the employee record.
                </p>
            )}
            <dl className="grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt>Current value</dt>
                    <dd>{record.current ?? 'None recorded'}</dd>
                </div>
                <div>
                    <dt>Submitted value</dt>
                    <dd>{record.submitted ?? 'None recorded'}</dd>
                </div>
            </dl>
            {sensitive && (
                <div className="flex gap-2">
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
            <label className="block space-y-1 text-sm">
                <span>Decision</span>
                <select
                    className="block w-full rounded-md border bg-background px-2 py-1"
                    value={decision}
                    onChange={(event) => onDecisionChange(event.target.value)}
                    required
                >
                    <option value="">Choose a decision</option>
                    <option value="use_submitted">Use submitted</option>
                    <option
                        value="keep_existing"
                        disabled={record.current === null}
                    >
                        Keep existing
                    </option>
                    <option value="return">Return for correction</option>
                </select>
            </label>
            <InputError message={decisionError} />
            {decision === 'return' && (
                <label className="block space-y-1 text-sm">
                    <span>Reason</span>
                    <textarea
                        className="w-full rounded-md border bg-background p-2"
                        value={reason}
                        onChange={(event) => onReasonChange(event.target.value)}
                        required
                        maxLength={1000}
                    />
                    <InputError message={reasonError} />
                </label>
            )}
        </article>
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
    records,
    audit,
    settings,
}: {
    records: Page<ReviewRecord>;
    audit: Page<AuditEntry>;
    settings: Settings;
}) {
    const form = useForm({
        decisions: records.data.map((record): ReviewDecision => ({
            revision_id: record.id,
            decision: '',
            reason: '',
            version: record.version,
        })),
        password: '',
    });
    const hasDecisions = form.data.decisions.some(
        (decision) => decision.decision !== '',
    );

    return (
        <main className="workspace-page max-w-4xl">
            <Head title="Employee profile review" />
            <WorkspaceHeader title="Employee profile review" />
            <ProfileSettings settings={settings} />
            {records.data.length === 0 && <p>No fields awaiting review.</p>}
            {records.data.length > 0 && (
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((data) => ({
                            decisions: data.decisions
                                .filter((decision) => decision.decision !== '')
                                .map((decision) => ({
                                    ...decision,
                                    reason: decision.reason || null,
                                })),
                            password: data.password,
                        }));
                        form.post('/hris/profile-review/batch', {
                            preserveScroll: true,
                            onSuccess: () =>
                                router.visit(window.location.href, {
                                    preserveState: false,
                                    preserveScroll: true,
                                }),
                        });
                    }}
                >
                    {records.data.map((record, index) => {
                        const decision = form.data.decisions[index];

                        return (
                            <ReviewField
                                key={`${record.id}-${record.version}`}
                                record={record}
                                decision={decision.decision}
                                reason={decision.reason}
                                decisionError={
                                    form.errors[`decisions.${index}.decision`]
                                }
                                reasonError={
                                    form.errors[`decisions.${index}.reason`]
                                }
                                onDecisionChange={(value) =>
                                    form.setData(
                                        'decisions',
                                        form.data.decisions.map((item, i) =>
                                            i === index
                                                ? {
                                                      ...item,
                                                      decision: value,
                                                      reason:
                                                          value === 'return'
                                                              ? item.reason
                                                              : '',
                                                  }
                                                : item,
                                        ),
                                    )
                                }
                                onReasonChange={(value) =>
                                    form.setData(
                                        'decisions',
                                        form.data.decisions.map((item, i) =>
                                            i === index
                                                ? { ...item, reason: value }
                                                : item,
                                        ),
                                    )
                                }
                            />
                        );
                    })}
                    <section className="workspace-panel space-y-3 p-4">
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
                                !hasDecisions ||
                                form.data.decisions.some(
                                    (decision) =>
                                        decision.decision === 'return' &&
                                        decision.reason.trim() === '',
                                )
                            }
                        >
                            {form.processing
                                ? 'Saving decisions...'
                                : 'Save all decisions'}
                        </Button>
                        <InputError message={form.errors.decisions} />
                    </section>
                </form>
            )}
            <Pagination
                previous={records.prev_page_url}
                next={records.next_page_url}
            />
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
