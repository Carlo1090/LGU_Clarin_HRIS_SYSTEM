import ScheduledHrReminders, {
    type ScheduledHrReminder,
} from '@/components/scheduled-hr-reminders';
import { useFeedback } from '@/components/feedback-provider';
import { DirectoryResults } from '@/components/directory-results';
import { DirectorySearch } from '@/components/table-search';
import TableAction from '@/components/table-action';
import PersonAvatar from '@/components/person-avatar';
import {
    DirectoryOverview,
    ResourceDirectory,
    directoryLayouts,
    type Field,
    type HrisValue,
    type HrisRow,
} from '@/components/resource-directory';
import WorkspaceHeader from '@/components/workspace-header';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { CircleAlert, FileUp, Pencil, Plus, Trash2 } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import AttendanceWorkspaceHeader from '@/components/attendance-workspace-header';
import EmployeePasswordReset from '@/components/employee-password-reset';
import EmployeeAccountStatusAction from '@/components/employee-account-status-action';
import DailyTimeRecordDialog from '@/components/daily-time-record-dialog';
import LeaveFormPreviewDialog, {
    leaveReasons,
    type LeaveDraft,
} from '@/components/leave-form-preview-dialog';
import AttendanceDirectory, {
    type AttendanceDirectoryProps,
} from '@/components/attendance-directory';
import RecordPagination, {
    type RecordPageLink,
} from '@/components/record-pagination';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import WorkScheduleDialog from '@/components/work-schedule-dialog';
import ComboboxInput from '@/components/ui/combobox-input';
import PasswordInput from '@/components/password-input';

type Props = {
    scheduledReminders?: ScheduledHrReminder[];
    resource: string;
    title: string;
    fields: Field[];
    canManage: boolean;
    leaveStatus?: 'pending' | 'approved' | 'rejected';
    leaveForms?: Record<number, Omit<LeaveDraft, 'reasonDetails'>>;
    leaveReviewStages?: Record<string, [string, string]>;
    canCreateLeaveOnBehalf?: boolean;
    canImport?: boolean;
    canReviewEmployeeProfiles?: boolean;
    officeDirectory?: boolean;
    attendanceDirectory?: false;
    attendanceMonth?: string;
    canManageAttendance?: boolean;
    canManageSchedules?: boolean;
    canLinkBiometricIds?: boolean;
    assignBiometricId?: number | null;
    statusSummary?: { status: string; total: number }[];
    records: {
        data: HrisRow[];
        links: RecordPageLink[];
    };
};

const moduleDescriptions: Record<string, string> = {
    employees: 'Maintain personnel records and review employee assignments.',
    departments:
        'Review municipal offices and maintain department information.',
    attendance: 'Review and maintain employee time and attendance records.',
    'leave-applications': 'Review employee leave requests and their status.',
    positions: 'Review position assignments, salary grades, and active posts.',
    vacancies: 'Track open positions and recruitment deadlines.',
};

type FormData = Record<string, string | number | boolean | null>;

const statusSuggestions: Partial<Record<string, string[]>> = {
    vacancies: ['open', 'closed', 'filled', 'on hold'],
    applicants: [
        'pending',
        'shortlisted',
        'interviewed',
        'hired',
        'rejected',
        'withdrawn',
    ],
    attendance: ['present', 'late', 'absent', 'incomplete'],
    'payroll-periods': ['draft', 'approved', 'closed'],
    payrolls: ['draft', 'approved', 'paid', 'error'],
    'evaluation-periods': ['draft', 'active', 'closed'],
    'privacy-requests': ['pending', 'processed', 'rejected'],
    'plantilla-items': ['active', 'inactive'],
};

const emptyValue = (field: Field): string | number | boolean | null =>
    field.type === 'checkbox' ? field.name === 'is_published' : '';

const noSelection = '__none__';

const hidesAppointment = (status: FormData[string]) =>
    !status || status === 'job order' || status === 'contract of service';

/* ---------- Employee form field overrides ---------- */

const SUFFIX_OPTIONS = ['Jr.', 'Sr.', 'I', 'II', 'III', 'IV', 'V'].map(
    (value) => ({
        value,
        label: value,
    }),
);

const SEX_OPTIONS = [
    { value: 'Male', label: 'Male' },
    { value: 'Female', label: 'Female' },
];

// Converts older values such as "M" / "F" so they match the dropdown.
const normalizeSex = (value: HrisValue): HrisValue => {
    if (typeof value !== 'string') return value;

    const key = value.trim().toLowerCase();

    if (key === 'm' || key === 'male') return 'Male';
    if (key === 'f' || key === 'female') return 'Female';

    return value;
};

const isSexField = (name: string) => name === 'gender' || name === 'sex';

const applyEmployeeFieldOverrides = (field: Field): Field => {
    if (field.name === 'middle_name') {
        return { ...field, label: 'Middle name (optional)', required: false };
    }

    if (field.name === 'suffix') {
        return {
            ...field,
            label: 'Suffix (optional)',
            type: 'text',
            required: false,
            options: SUFFIX_OPTIONS,
        };
    }

    if (field.name === 'gender' || field.name === 'sex') {
        return {
            ...field,
            label: 'Sex',
            type: 'text',
            options: SEX_OPTIONS,
        };
    }

    return field;
};

const textSuggestions = (
    field: Field,
    rows: HrisRow[],
    availableStatuses?: string[],
): string[] => {
    const existingValues = rows
        .map((row) => row[field.name])
        .filter(
            (value): value is string =>
                typeof value === 'string' && value.trim() !== '',
        );
    const optionLabels = field.options?.map(({ label }) => label) ?? [];
    const statusOptions =
        field.name === 'status' ? (availableStatuses ?? []) : [];

    return [...new Set([...optionLabels, ...statusOptions, ...existingValues])];
};

export default function HrisResourceIndex(
    props: Props | AttendanceDirectoryProps,
) {
    if (props.attendanceDirectory) {
        return <AttendanceDirectory {...props} />;
    }

    return <ResourceRecords key={props.resource} {...props} />;
}

function ResourceRecords({
    scheduledReminders = [],
    resource,
    title,
    fields: serverFields,
    canManage,
    leaveStatus,
    leaveForms = {},
    leaveReviewStages = {},
    canCreateLeaveOnBehalf = false,
    canImport = false,
    canReviewEmployeeProfiles = false,
    officeDirectory = false,
    attendanceMonth,
    canManageAttendance = false,
    canManageSchedules = false,
    canLinkBiometricIds = false,
    assignBiometricId = null,
    statusSummary = [],
    records,
}: Props) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const availableStatuses = statusSuggestions[resource];
    const feedback = useFeedback();
    const fields = useMemo(
        () =>
            resource === 'employees'
                ? serverFields.map(applyEmployeeFieldOverrides)
                : serverFields,
        [resource, serverFields],
    );
    const [reviewing, setReviewing] = useState(false);
    const [reviewError, setReviewError] = useState<{
        id: number;
        decision: 'advance' | 'reject';
        message: string;
    } | null>(null);
    const isAttendance = resource === 'attendance';
    const hasActions =
        canManage ||
        canManageSchedules ||
        resource === 'leave-applications' ||
        isAttendance;

    async function reviewLeave(id: number, decision: 'advance' | 'reject') {
        if (
            !(await feedback.confirm(
                decision === 'reject'
                    ? 'Reject this leave request?'
                    : 'Confirm this leave decision?',
            ))
        )
            return;

        setReviewError(null);
        setReviewing(true);
        router.post(
            `/hris/leave-applications/${id}/review`,
            { decision },
            {
                preserveScroll: true,
                onError: (errors) =>
                    setReviewError({
                        id,
                        decision,
                        message:
                            errors.decision ??
                            'The leave decision could not be saved.',
                    }),
                onFinish: () => setReviewing(false),
            },
        );
    }

    const [editingId, setEditingId] = useState<number | string | null>(null);
    const initialData = useMemo(
        () =>
            Object.fromEntries(
                fields.map((field) => [field.name, emptyValue(field)]),
            ) as FormData,
        [fields],
    );
    const form = useForm<FormData>(initialData);
    const [accountEmail, setAccountEmail] = useState<string | null>('');
    const [bioId, setBioId] = useState('');
    const [confirmationPassword, setConfirmationPassword] = useState('');

    useEffect(() => {
        form.setData(initialData);
        setEditingId(null);
        setAccountEmail('');
        setBioId('');
        setConfirmationPassword('');
    }, [resource]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const url = `/hris/${resource}`;

        form.transform((data) =>
            resource === 'employees' && accountEmail !== null
                ? {
                      ...data,
                      account_email: accountEmail || null,
                      ...(!editingId && {
                          biometric_id: bioId || null,
                          password: confirmationPassword,
                      }),
                  }
                : data,
        );
        if (editingId) {
            form.put(`${url}/${editingId}`, {
                onSuccess: () => {
                    setEditingId(null);
                    form.setData({ ...initialData });
                    setAccountEmail('');
                },
            });
        } else {
            form.post(url, {
                onFinish: () => setConfirmationPassword(''),
                onSuccess: () => {
                    form.setData({ ...initialData });
                    setAccountEmail('');
                },
            });
        }
    };

    const edit = (row: HrisRow) => {
        setEditingId(row.id);
        setAccountEmail(
            'account_email' in row ? String(row.account_email ?? '') : null,
        );
        const editor = document.getElementById('record-editor');
        if (editor instanceof HTMLDetailsElement) editor.open = true;
        editor?.scrollIntoView({ block: 'start' });
        form.setData(
            Object.fromEntries(
                fields.map((field) => {
                    const raw = row[field.name];

                    if (raw === null || raw === undefined) {
                        return [field.name, emptyValue(field)];
                    }

                    return [
                        field.name,
                        resource === 'employees' && isSexField(field.name)
                            ? normalizeSex(raw)
                            : raw,
                    ];
                }),
            ),
        );
    };

    const cancelEdit = () => {
        setEditingId(null);
        setAccountEmail('');
        form.setData({ ...initialData });
        form.clearErrors();
    };

    const remove = async (row: HrisRow) => {
        const employee = [row.first_name, row.last_name]
            .filter(Boolean)
            .join(' ');
        const target =
            resource === 'employees' && employee
                ? employee + ' (#' + row.id + ')'
                : title.toLowerCase() + ' record #' + row.id;
        if (
            await feedback.confirm(
                `Permanently delete ${target}? This record cannot be recovered.`,
                ['employees', 'payrolls', 'payroll-periods', 'roles'].includes(
                    resource,
                )
                    ? resource === 'employees'
                        ? 'Delete employee'
                        : 'Delete record'
                    : undefined,
            )
        ) {
            router.delete(`/hris/${resource}/${row.id}`);
        }
    };

    const displayValue = (field: Field, value: HrisValue | undefined) => {
        if (value === null || value === undefined || value === '') return '—';
        if (
            resource === 'leave-applications' &&
            field.name === 'status' &&
            ['pending', 'department_reviewed', 'hr_validated'].includes(String(value))
        ) {
            return 'Awaiting approval';
        }
        if (
            ['leave-applications', 'vacancies'].includes(resource) &&
            field.name === 'status'
        ) {
            return String(value).replaceAll('_', ' ');
        }
        if (resource === 'employees' && isSexField(field.name)) {
            return normalizeSex(value);
        }
        if (field.type === 'checkbox') return value ? 'Yes' : 'No';
        if (Array.isArray(field.options))
            return (
                field.options.find(
                    (option) => String(option.value) === String(value),
                )?.label ?? String(value)
            );
        if (resource === 'employees' && field.name === 'appointment_status') {
            return (
                (
                    {
                        P: 'Permanent',
                        E: 'Elected',
                        T: 'Temporary',
                        S: 'Substitute',
                        CT: 'Coterminous',
                        PA: 'Presidential Appointee',
                        FT: 'Fixed Term',
                    } as Record<string, string>
                )[String(value)] ?? String(value)
            );
        }
        if (resource === 'employees' && field.name === 'employment_status')
            return String(value)
                .replaceAll('_', ' ')
                .replace(/\b\w/g, (letter) => letter.toUpperCase());
        return value;
    };

    function rowActions(row: HrisRow) {
        const submitted = leaveForms[Number(row.id)];
        if (submitted) {
            const reviewStage = leaveReviewStages[String(row.status)];
            const reason = leaveReasons
                .flatMap(({ options }) => options)
                .find(
                    ({ label }) =>
                        submitted.reason === label ||
                        submitted.reason.startsWith(label + ' - '),
                )?.label;
            const reasonDetails = reason
                ? submitted.reason.slice(reason.length + 3)
                : submitted.reason;
            const status = displayValue(
                { name: 'status', label: 'Status', type: 'text' },
                row.status,
            );

            return (
                <div className="mt-2">
                    <LeaveFormPreviewDialog
                        draft={{
                            ...submitted,
                            reason: reason ?? 'Other reason',
                            reasonDetails,
                        }}
                        submitted={{
                            status: String(status),
                            actions: reviewStage ? (
                                <div className="mt-2 space-y-2">
                                    {reviewError?.id === row.id && (
                                        <Alert className="border-red-500/60 bg-red-50 dark:bg-red-950/40">
                                            <CircleAlert aria-hidden="true" />
                                            <AlertTitle>
                                                {reviewError.decision === 'advance'
                                                    ? 'Approval blocked'
                                                    : 'Rejection blocked'}
                                            </AlertTitle>
                                            <AlertDescription className="text-foreground">
                                                {reviewError.message}
                                            </AlertDescription>
                                        </Alert>
                                    )}
                                    <div className="flex flex-wrap gap-1">
                                        <Button
                                            type="button"
                                            size="sm"
                                            disabled={reviewing}
                                            onClick={() =>
                                                reviewLeave(
                                                    Number(row.id),
                                                    'advance',
                                                )
                                            }
                                        >
                                            {reviewStage[1]}
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="text-destructive"
                                            disabled={reviewing}
                                            onClick={() =>
                                                reviewLeave(
                                                    Number(row.id),
                                                    'reject',
                                                )
                                            }
                                        >
                                            Reject
                                        </Button>
                                    </div>
                                </div>
                            ) : undefined,
                        }}
                    />
                </div>
            );
        }

        return (
            <>
                {canManageSchedules && typeof row.id === 'number' && (
                    <WorkScheduleDialog
                        id={row.id}
                        name={String(
                            row.name ??
                                [row.first_name, row.last_name]
                                    .filter(Boolean)
                                    .join(' '),
                        )}
                        override={resource === 'employees'}
                    />
                )}
                {isAttendance && (
                    <span className="mr-2">
                        <DailyTimeRecordDialog
                            url={
                                typeof row.dtr_url === 'string'
                                    ? row.dtr_url
                                    : `/hris/attendance/dtr/${row.employee_id}?month=${String(row.attendance_date).slice(0, 7)}`
                            }
                        />
                    </span>
                )}
                {resource === 'employees' &&
                    row.can_reset_password === true && (
                        <EmployeePasswordReset employeeId={Number(row.id)} />
                    )}
                {resource === 'employees' &&
                    row.can_deactivate_account === true && (
                        <EmployeeAccountStatusAction
                            employeeId={Number(row.id)}
                            action="deactivate"
                        />
                    )}
                {canManage && row.canManage !== false && (
                    <>
                        <TableAction
                            icon={Pencil}
                            label={`Edit record ${row.id}`}
                            type="button"
                            onClick={() => edit(row)}
                            className="mr-2 rounded-full"
                        />
                        <TableAction
                            icon={Trash2}
                            label={`Delete record ${row.id}`}
                            type="button"
                            onClick={() => remove(row)}
                            className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                        />
                    </>
                )}
            </>
        );
    }

    const directory = directoryLayouts[resource];
    const Editor = directory ? 'details' : 'section';
    const EditorHeading = directory ? 'summary' : 'h2';
    return (
        <>
            <Head title={title} />
            <div className="workspace-page">
                {isAttendance ? (
                    <AttendanceWorkspaceHeader
                        active="records"
                        month={attendanceMonth}
                        canManage={canManageAttendance}
                    />
                ) : (
                    <WorkspaceHeader
                        title={title}
                        description={
                            moduleDescriptions[resource] ??
                            'Manage HRIS records and their linked data.'
                        }
                    >
                        {canReviewEmployeeProfiles && (
                            <>
                                <Button asChild variant="outline">
                                    <Link href="/hris/profile-review">
                                        Profile review
                                    </Link>
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href="/hris/profile-review/privacy-notice">
                                        Employee privacy notice
                                    </Link>
                                </Button>
                            </>
                        )}
                        {resource === 'employees' && canImport && (
                            <Button asChild className="dashboard-action">
                                <Link href="/hris/employees/import">
                                    <FileUp aria-hidden="true" />
                                    Bulk Import Employees
                                </Link>
                            </Button>
                        )}
                        {resource === 'leave-applications' && (
                            <div className="flex flex-wrap items-center gap-3">
                                {canCreateLeaveOnBehalf && (
                                    <Button
                                        asChild
                                        className="dashboard-action"
                                    >
                                        <Link href="/hris/leave-applications/create">
                                            <Plus aria-hidden="true" />
                                            Create leave form
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        )}
                    </WorkspaceHeader>
                )}

                {resource === 'announcements' && (
                    <ScheduledHrReminders reminders={scheduledReminders} />
                )}

                {directory && (
                    <DirectoryOverview
                        resource={resource}
                        title={title}
                        rows={records.data}
                        statusSummary={statusSummary}
                    />
                )}
                {canManage && (
                    <Editor
                        id="record-editor"
                        className="workspace-panel scroll-mt-20 p-5 sm:p-6 [&_summary+*]:mt-4"
                    >
                        <EditorHeading
                            className={
                                directory
                                    ? 'cursor-pointer text-lg font-semibold'
                                    : 'mb-4 text-lg font-medium'
                            }
                        >
                            {editingId
                                ? resource === 'vacancies'
                                    ? 'Edit vacancy'
                                    : 'Edit record'
                                : resource === 'employees'
                                  ? 'Create employee account'
                                  : resource === 'announcements'
                                    ? 'Create announcement'
                                    : resource === 'vacancies'
                                      ? 'Add vacancy'
                                      : 'Add record'}
                        </EditorHeading>
                        {resource === 'announcements' && (
                            <p className="mb-4 text-sm text-muted-foreground">
                                Check Published to show this announcement on all
                                dashboards. Leave the start time blank to
                                publish immediately, or set a Manila date and
                                time to schedule it.
                            </p>
                        )}
                        {resource === 'employees' && (
                            <div className="mb-4 rounded-lg bg-muted p-3 text-sm text-muted-foreground">
                                <p>{copy.manual_creation_description}</p>
                                {canImport && (
                                    <p className="mt-1">
                                        For multiple accounts, use{' '}
                                        <Link
                                            href="/hris/employees/import"
                                            className="font-medium text-foreground underline underline-offset-4"
                                        >
                                            employee bulk import
                                        </Link>
                                        . Email is optional.
                                    </p>
                                )}
                            </div>
                        )}
                        <form
                            onChange={(event) => {
                                const input = event.target;
                                if (
                                    !(
                                        input instanceof HTMLInputElement ||
                                        input instanceof HTMLSelectElement ||
                                        input instanceof HTMLTextAreaElement
                                    )
                                )
                                    return;
                                const key =
                                    input.closest('label')?.dataset.field;
                                if (!key) return;
                                if (!input.validity.valid)
                                    form.setError(key, input.validationMessage);
                                else form.clearErrors(key);
                            }}
                            onSubmit={submit}
                            className="grid gap-4 @min-[34rem]/workspace:grid-cols-2 @min-[56rem]/workspace:grid-cols-3"
                        >
                            {fields
                                .filter(
                                    (field) =>
                                        resource !== 'employees' ||
                                        field.name !== 'appointment_status' ||
                                        !hidesAppointment(
                                            form.data.employment_status,
                                        ),
                                )
                                .map((field) => (
                                    <label
                                        key={field.name}
                                        data-field={field.name}
                                        className={`space-y-1 text-sm ${field.type === 'textarea' ? '@min-[34rem]/workspace:col-span-2 @min-[56rem]/workspace:col-span-3' : ''}`}
                                    >
                                        <span>
                                            {field.label}
                                            {field.required ? ' *' : ''}
                                        </span>
                                        {field.type === 'select' ? (
                                            <Select
                                                value={
                                                    form.data[field.name] ==
                                                        null ||
                                                    form.data[field.name] === ''
                                                        ? noSelection
                                                        : String(
                                                              form.data[
                                                                  field.name
                                                              ],
                                                          )
                                                }
                                                onValueChange={(value) => {
                                                    const selected =
                                                        field.options?.find(
                                                            (option) =>
                                                                String(
                                                                    option.value,
                                                                ) === value,
                                                        )?.value ?? null;
                                                    if (
                                                        resource ===
                                                            'employees' &&
                                                        field.name ===
                                                            'employment_status' &&
                                                        hidesAppointment(
                                                            selected,
                                                        )
                                                    ) {
                                                        form.setData(
                                                            (data) => ({
                                                                ...data,
                                                                employment_status:
                                                                    selected,
                                                                appointment_status:
                                                                    null,
                                                            }),
                                                        );
                                                        form.clearErrors(
                                                            'appointment_status',
                                                        );
                                                    } else {
                                                        form.setData(
                                                            field.name,
                                                            selected,
                                                        );
                                                    }
                                                    form.clearErrors(
                                                        field.name,
                                                    );
                                                }}
                                                required={field.required}
                                            >
                                                <SelectTrigger
                                                    aria-label={field.label}
                                                    aria-invalid={Boolean(
                                                        form.errors[field.name],
                                                    )}
                                                    className="w-full rounded-xl"
                                                >
                                                    <SelectValue placeholder="Select…">
                                                        {resource ===
                                                            'employees' &&
                                                        field.name ===
                                                            'employment_status' &&
                                                        form.data[field.name] &&
                                                        !field.options?.some(
                                                            (option) =>
                                                                option.value ===
                                                                form.data[
                                                                    field.name
                                                                ],
                                                        )
                                                            ? String(
                                                                  form.data[
                                                                      field.name
                                                                  ],
                                                              )
                                                            : undefined}
                                                    </SelectValue>
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem
                                                        value={noSelection}
                                                    >
                                                        None
                                                    </SelectItem>
                                                    {field.options?.map(
                                                        (option) => (
                                                            <SelectItem
                                                                key={
                                                                    option.value
                                                                }
                                                                value={String(
                                                                    option.value,
                                                                )}
                                                            >
                                                                {option.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        ) : field.type === 'textarea' ? (
                                            <textarea
                                                value={String(
                                                    form.data[field.name] ?? '',
                                                )}
                                                onChange={(event) =>
                                                    form.setData(
                                                        field.name,
                                                        event.target.value,
                                                    )
                                                }
                                                required={field.required}
                                                className="min-h-24 w-full rounded-xl border border-input bg-background px-3 py-2 focus-visible:outline-2 focus-visible:outline-ring"
                                            />
                                        ) : field.type === 'checkbox' ? (
                                            <input
                                                type="checkbox"
                                                checked={Boolean(
                                                    form.data[field.name],
                                                )}
                                                onChange={(event) =>
                                                    form.setData(
                                                        field.name,
                                                        event.target.checked,
                                                    )
                                                }
                                                className="ml-2 size-4 align-middle accent-primary"
                                            />
                                        ) : (
                                            <ComboboxInput
                                                type={field.type}
                                                options={textSuggestions(
                                                    field,
                                                    records.data,
                                                    availableStatuses,
                                                )}
                                                placeholder={
                                                    field.name === 'status' &&
                                                    availableStatuses
                                                        ? 'Choose or type a status'
                                                        : undefined
                                                }
                                                step={
                                                    field.type === 'number'
                                                        ? 'any'
                                                        : undefined
                                                }
                                                value={(() => {
                                                    const value =
                                                        form.data[field.name];

                                                    return field.type ===
                                                        'datetime-local' &&
                                                        typeof value ===
                                                            'string'
                                                        ? value
                                                              .replace(' ', 'T')
                                                              .slice(0, 16)
                                                        : String(value ?? '');
                                                })()}
                                                onChange={(event) =>
                                                    form.setData(
                                                        field.name,
                                                        field.type === 'number'
                                                            ? event.target
                                                                  .value === ''
                                                                ? ''
                                                                : Number(
                                                                      event
                                                                          .target
                                                                          .value,
                                                                  )
                                                            : event.target
                                                                  .value,
                                                    )
                                                }
                                                required={field.required}
                                                className="w-full rounded-xl border border-input bg-background px-3 py-2 focus-visible:outline-2 focus-visible:outline-ring"
                                            />
                                        )}
                                        {form.errors[field.name] && (
                                            <span className="block text-sm text-destructive">
                                                {form.errors[field.name]}
                                            </span>
                                        )}
                                    </label>
                                ))}
                            {resource === 'employees' &&
                                accountEmail !== null && (
                                    <label
                                        data-field="account_email"
                                        className="space-y-1 text-sm"
                                    >
                                        <span>Email (optional)</span>
                                        <input
                                            id="account_email"
                                            name="account_email"
                                            type="email"
                                            autoComplete="email"
                                            value={accountEmail}
                                            onChange={(event) =>
                                                setAccountEmail(
                                                    event.target.value,
                                                )
                                            }
                                            className="w-full rounded-xl border border-input bg-background px-3 py-2 focus-visible:outline-2 focus-visible:outline-ring"
                                        />
                                        {form.errors.account_email && (
                                            <span className="block text-sm text-destructive">
                                                {form.errors.account_email}
                                            </span>
                                        )}
                                    </label>
                                )}
                            {resource === 'employees' && !editingId && (
                                <label className="space-y-1 text-sm">
                                    <span className="block">
                                        Bio ID (optional)
                                    </span>
                                    <Input
                                        id="biometric_id"
                                        name="biometric_id"
                                        inputMode="numeric"
                                        pattern="[0-9]*"
                                        autoComplete="off"
                                        value={bioId}
                                        onChange={(event) =>
                                            setBioId(event.target.value)
                                        }
                                    />
                                    {form.errors.biometric_id && (
                                        <span className="block text-sm text-destructive">
                                            {form.errors.biometric_id}
                                        </span>
                                    )}
                                </label>
                            )}
                            {resource === 'employees' && !editingId && (
                                <label className="space-y-1 text-sm">
                                    <span>
                                        Your current password, if you have not
                                        confirmed it in the last five minutes
                                    </span>
                                    <PasswordInput
                                        name="password"
                                        autoComplete="current-password"
                                        value={confirmationPassword}
                                        onChange={(event) =>
                                            setConfirmationPassword(
                                                event.target.value,
                                            )
                                        }
                                    />
                                    {form.errors.password && (
                                        <span className="block text-destructive">
                                            {form.errors.password}
                                        </span>
                                    )}
                                </label>
                            )}
                            <div className="flex items-center gap-2 @min-[34rem]/workspace:col-span-2 @min-[56rem]/workspace:col-span-3">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                    className="rounded-full"
                                >
                                    {form.processing
                                        ? 'Saving…'
                                        : editingId
                                          ? 'Save changes'
                                          : resource === 'employees'
                                            ? 'Create account'
                                            : resource === 'vacancies'
                                              ? 'Create vacancy'
                                              : 'Create record'}
                                </Button>
                                {editingId && (
                                    <Button
                                        type="button"
                                        onClick={cancelEdit}
                                        variant="outline"
                                        className="rounded-full"
                                    >
                                        Cancel
                                    </Button>
                                )}
                            </div>
                        </form>
                    </Editor>
                )}

                {officeDirectory && (
                    <p className="text-sm text-muted-foreground">
                        Fixed municipal offices from the approved 2025
                        plantilla.
                    </p>
                )}

                {canLinkBiometricIds && (
                    <p className="text-sm text-muted-foreground">
                        Use the ID shown on the biometric device. Save checks
                        imported logs for a match. Lock prevents changes until
                        you unlock the ID. To remove an unlocked ID, clear the
                        field and save.
                    </p>
                )}

                {assignBiometricId !== null && (
                    <section className="workspace-panel flex flex-wrap items-center justify-between gap-3 border-blue-200 bg-blue-50 p-4 dark:border-blue-900 dark:bg-blue-950/30">
                        <div>
                            <p className="font-medium">
                                Assign imported Biometric ID {assignBiometricId}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Choose an employee below, enter this ID in the
                                Biometric ID column, then select Save.
                            </p>
                        </div>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/hris/employees">
                                Clear assignment filter
                            </Link>
                        </Button>
                    </section>
                )}

                <section
                    aria-labelledby="records-heading"
                    className="workspace-panel overflow-hidden"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2 px-5 py-4">
                        <h2
                            id="records-heading"
                            className="text-lg font-semibold tracking-tight"
                        >
                            {directory?.title ??
                                (resource === 'vacancies'
                                    ? 'Vacancy listings'
                                    : 'Records')}
                        </h2>
                        <span className="text-sm text-muted-foreground">
                            {records.data.length} on this page
                        </span>
                    </div>
                    {leaveStatus && (
                        <nav
                            aria-label="Leave application status"
                            className="flex flex-wrap gap-2 border-t px-5 py-3"
                        >
                            {(['pending', 'approved', 'rejected'] as const).map(
                                (status) => (
                                    <Button
                                        key={status}
                                        asChild
                                        size="sm"
                                        variant={leaveStatus === status ? 'default' : 'outline'}
                                    >
                                        <Link
                                            href={`/hris/leave-applications?status=${status}`}
                                            aria-current={leaveStatus === status ? 'page' : undefined}
                                            className="capitalize"
                                        >
                                            {status}
                                        </Link>
                                    </Button>
                                ),
                            )}
                        </nav>
                    )}
                    <DirectorySearch
                        columns={[{ name: 'id', label: 'ID' }, ...fields]}
                        label={`Search ${leaveStatus ? leaveStatus + ' ' : ''}${title.toLowerCase()}`}
                    />
                    <DirectoryResults>
                        {directory ? (
                            <ResourceDirectory
                                layout={directory}
                                rows={records.data}
                                fields={
                                    resource === 'employees'
                                        ? [
                                              ...fields,
                                              {
                                                  name: 'work_schedule',
                                                  label: 'Schedule',
                                                  type: 'text',
                                              },
                                          ]
                                        : fields
                                }
                                canLinkBiometricIds={canLinkBiometricIds}
                                renderValue={displayValue}
                                renderActions={
                                    hasActions ? rowActions : undefined
                                }
                            />
                        ) : (
                            <div
                                role="region"
                                aria-labelledby="records-heading"
                                tabIndex={0}
                                className="overflow-x-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                            >
                                <table className="w-full text-left text-sm">
                                    <thead className="workspace-table-head whitespace-nowrap">
                                        <tr>
                                            <th
                                                scope="col"
                                                className="px-3 py-3 font-medium"
                                            >
                                                ID
                                            </th>
                                            {fields.map((field) => (
                                                <th
                                                    key={field.name}
                                                    scope="col"
                                                    className="px-3 py-3 font-medium"
                                                >
                                                    {field.label}
                                                </th>
                                            ))}
                                            {hasActions && (
                                                <th
                                                    scope="col"
                                                    className="px-3 py-3 font-medium"
                                                >
                                                    Actions
                                                </th>
                                            )}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {records.data.map((row) => (
                                            <tr
                                                key={row.id}
                                                className="border-t transition-colors hover:bg-muted/60"
                                            >
                                                <td className="px-3 py-3">
                                                    {row.id}
                                                </td>
                                                {fields.map((field) => (
                                                    <td
                                                        key={field.name}
                                                        className={
                                                            resource ===
                                                            'vacancies'
                                                                ? 'max-w-64 px-3 py-3 [overflow-wrap:break-word]'
                                                                : 'max-w-64 truncate px-3 py-3'
                                                        }
                                                    >
                                                        {(field.name ===
                                                            'employee_id' ||
                                                            field.account) &&
                                                            row[field.name] !=
                                                                null && (
                                                                <PersonAvatar
                                                                    name={String(
                                                                        displayValue(
                                                                            field,
                                                                            row[
                                                                                field
                                                                                    .name
                                                                            ],
                                                                        ),
                                                                    )}
                                                                    src={String(
                                                                        (field.account
                                                                            ? row[
                                                                                  `${field.name}_avatar`
                                                                              ]
                                                                            : row.avatar) ??
                                                                            '',
                                                                    )}
                                                                />
                                                            )}{' '}
                                                        {displayValue(
                                                            field,
                                                            row[field.name],
                                                        )}
                                                    </td>
                                                ))}
                                                {hasActions && (
                                                    <td className="px-3 py-3 whitespace-nowrap">
                                                        {rowActions(row)}
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                        {records.data.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={
                                                        fields.length +
                                                        1 +
                                                        Number(hasActions)
                                                    }
                                                    className="px-3 py-8 text-center text-muted-foreground"
                                                >
                                                    No records found.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </DirectoryResults>
                    <RecordPagination links={records.links} />
                </section>
            </div>
        </>
    );
}
