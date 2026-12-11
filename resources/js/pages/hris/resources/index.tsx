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
import { CircleAlert, Pencil, Plus, Trash2 } from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import AttendanceWorkspaceHeader from '@/components/attendance-workspace-header';
import { attendanceStatusStyles } from '@/components/attendance-workspace-controls';
import BiometricIdField from '@/components/biometric-id-field';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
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
import EmployeeAccountFields from '@/components/employee-account-fields';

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
    employeeFilters?: {
        status: string | null;
        department: string | null;
        no_biometric_id: boolean | string;
        noBiometricCount: number;
    };
    records: {
        data: HrisRow[];
        links: RecordPageLink[];
        total?: number;
    };
};

const moduleDescriptions: Record<string, string> = {
    employees: 'Maintain personnel records and review employee assignments.',
    departments:
        'Review municipal offices and maintain department information.',
    attendance: 'Review and maintain employee time and attendance records.',
    'leave-applications': 'Review employee leave requests and their status.',
    positions: 'Review position assignments, salary grades, and active posts.',
};

type FormData = Record<string, string | number | boolean | null>;

const statusSuggestions: Partial<Record<string, string[]>> = {
    attendance: ['present', 'late', 'absent', 'incomplete'],
    'payroll-periods': ['draft', 'approved', 'closed'],
    payrolls: ['draft', 'approved', 'paid', 'error'],
    'plantilla-items': ['active', 'inactive'],
};

const emptyValue = (field: Field): string | number | boolean | null =>
    field.type === 'checkbox' ? field.name === 'is_published' : '';

const noSelection = '__none__';

const employeeDisplayName = (row: HrisRow) =>
    [
        row.last_name,
        [row.first_name, row.middle_name, row.suffix]
            .filter(
                (part) => part && String(part).trim().toUpperCase() !== 'N/A',
            )
            .join(' '),
    ]
        .filter(Boolean)
        .join(', ');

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
    employeeFilters,
    records,
}: Props) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const availableStatuses = statusSuggestions[resource];
    const search = new URLSearchParams(usePage().url.split('?')[1]);
    const updateEmployeeFilters = (updates: Record<string, string>) => {
        search.delete('page');
        search.delete('column');
        for (const [key, value] of Object.entries(updates)) {
            if (value) search.set(key, value);
            else search.delete(key);
        }
        router.get('/hris/employees', Object.fromEntries(search), {
            preserveScroll: true,
            preserveState: true,
            only: ['records', 'employeeFilters', 'statusSummary'],
        });
    };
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
    const [creatingEmployee, setCreatingEmployee] = useState(false);
    const [employeeActionsId, setEmployeeActionsId] = useState<
        HrisRow['id'] | null
    >(null);

    useEffect(() => {
        if (resource !== 'employees' || !editingId) return;
        const editor = document.getElementById('record-editor');
        if (editor instanceof HTMLDetailsElement) editor.open = true;
        editor?.scrollIntoView({ block: 'start' });
    }, [editingId, resource]);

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
                    setCreatingEmployee(false);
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
        const employee = employeeDisplayName(row);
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
            router.delete(`/hris/${resource}/${row.id}`, {
                onError: (errors) =>
                    feedback.error(
                        errors.record ?? 'Record could not be deleted',
                    ),
            });
        }
    };

    const displayValue = (field: Field, value: HrisValue | undefined) => {
        if (value === null || value === undefined || value === '') return '—';
        if (
            resource === 'leave-applications' &&
            field.name === 'status' &&
            ['pending', 'department_reviewed', 'hr_validated'].includes(
                String(value),
            )
        ) {
            return 'Awaiting approval';
        }
        if (resource === 'leave-applications' && field.name === 'status') {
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
                                                {reviewError.decision ===
                                                'advance'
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
    const Editor = creatingEmployee
        ? DialogContent
        : directory
          ? 'details'
          : 'section';
    const EditorHeading = creatingEmployee
        ? DialogTitle
        : directory
          ? 'summary'
          : 'h2';
    return (
        <Dialog
            open={creatingEmployee}
            onOpenChange={(open) => {
                cancelEdit();
                setBioId('');
                setConfirmationPassword('');
                setCreatingEmployee(open);
            }}
        >
            <Head title={title} />
            <div className="workspace-page">
                {isAttendance ? (
                    <AttendanceWorkspaceHeader
                        active="records"
                        month={attendanceMonth}
                        canManage={canManageAttendance}
                    />
                ) : resource === 'employees' ? (
                    <header className="space-y-2">
                        <p className="text-sm text-muted-foreground">
                            HRIS / {title}
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {copy.employee_description}
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {canReviewEmployeeProfiles && (
                                <>
                                    <Button asChild variant="outline">
                                        <Link href="/hris/profile-review">
                                            {copy.employee_profile_review}
                                        </Link>
                                    </Button>
                                    <Button asChild variant="outline">
                                        <Link href="/hris/profile-review">
                                            {copy.employee_privacy_notice}
                                        </Link>
                                    </Button>
                                </>
                            )}
                            {canImport && (
                                <Button asChild variant="outline">
                                    <Link href="/hris/employees/import">
                                        {copy.employee_bulk_import}
                                    </Link>
                                </Button>
                            )}
                            {canManage && (
                                <DialogTrigger asChild>
                                    <Button type="button">
                                        {copy.employee_create}
                                    </Button>
                                </DialogTrigger>
                            )}
                        </div>
                    </header>
                ) : (
                    <WorkspaceHeader
                        title={title}
                        description={
                            moduleDescriptions[resource] ??
                            'Manage HRIS records and their linked data.'
                        }
                    >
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

                {employeeFilters && (
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {[
                            ['', 'employee_all'],
                            ['active', 'employee_active'],
                            ['on leave', 'employee_on_leave'],
                            ['job order', 'employee_job_order'],
                        ].map(([status, label]) => {
                            const selected =
                                (employeeFilters.status ?? '') === status;
                            const total = statusSummary.reduce(
                                (sum, entry) =>
                                    sum +
                                    (!status ||
                                    entry.status.toLowerCase() === status
                                        ? Number(entry.total)
                                        : 0),
                                0,
                            );
                            return (
                                <button
                                    key={status}
                                    type="button"
                                    aria-pressed={selected}
                                    className="workspace-panel border p-4 text-left focus-visible:outline-2 focus-visible:outline-ring aria-pressed:border-primary"
                                    onClick={() =>
                                        updateEmployeeFilters({ status })
                                    }
                                >
                                    <span className="block text-sm">
                                        {copy[label]}
                                    </span>
                                    <span className="text-2xl font-semibold tabular-nums">
                                        {total}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                )}
                {!!employeeFilters?.noBiometricCount && (
                    <Alert className="border-warning bg-warning/10">
                        <CircleAlert aria-hidden="true" />
                        <AlertDescription className="flex flex-wrap items-center gap-3 text-foreground">
                            {copy.employee_missing_biometric.replace(
                                ':count',
                                String(employeeFilters.noBiometricCount),
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    updateEmployeeFilters({
                                        no_biometric_id:
                                            employeeFilters.no_biometric_id
                                                ? ''
                                                : '1',
                                    })
                                }
                            >
                                {employeeFilters.no_biometric_id
                                    ? copy.employee_show_all
                                    : copy.employee_show_missing}
                            </Button>
                        </AlertDescription>
                    </Alert>
                )}
                {directory && !employeeFilters && (
                    <DirectoryOverview
                        resource={resource}
                        title={title}
                        rows={records.data}
                        statusSummary={statusSummary}
                    />
                )}
                {canManage &&
                    (resource !== 'employees' ||
                        creatingEmployee ||
                        editingId) && (
                        <Editor
                            id="record-editor"
                            className={
                                creatingEmployee
                                    ? '@container/workspace sm:max-w-3xl'
                                    : 'workspace-panel scroll-mt-20 p-5 sm:p-6 [&_summary+*]:mt-4'
                            }
                        >
                            <EditorHeading
                                className={
                                    directory && !creatingEmployee
                                        ? 'cursor-pointer text-lg font-semibold'
                                        : 'mb-4 text-lg font-medium'
                                }
                            >
                                {editingId
                                    ? 'Edit record'
                                    : resource === 'employees'
                                      ? copy.employee_create
                                      : resource === 'announcements'
                                        ? 'Create announcement'
                                        : 'Add record'}
                            </EditorHeading>
                            {resource === 'announcements' && (
                                <p className="mb-4 text-sm text-muted-foreground">
                                    Check Published to show this announcement on
                                    all dashboards. Leave the start time blank
                                    to publish immediately, or set a Manila date
                                    and time to schedule it.
                                </p>
                            )}
                            {creatingEmployee && (
                                <DialogDescription>
                                    {copy.employee_create_description}
                                </DialogDescription>
                            )}
                            <form
                                autoComplete={
                                    creatingEmployee ? 'off' : undefined
                                }
                                onInvalid={(event) => {
                                    if (!creatingEmployee) return;
                                    const input = event.target;
                                    if (
                                        !(
                                            input instanceof HTMLInputElement ||
                                            input instanceof HTMLSelectElement
                                        )
                                    )
                                        return;
                                    const key =
                                        input.closest('label')?.dataset.field;
                                    if (key)
                                        form.setError(
                                            key,
                                            input.validationMessage,
                                        );
                                }}
                                onChange={(event) => {
                                    const input = event.target;
                                    if (
                                        !(
                                            input instanceof HTMLInputElement ||
                                            input instanceof
                                                HTMLSelectElement ||
                                            input instanceof HTMLTextAreaElement
                                        )
                                    )
                                        return;
                                    const key =
                                        input.closest('label')?.dataset.field;
                                    if (!key) return;
                                    if (!input.validity.valid)
                                        form.setError(
                                            key,
                                            input.validationMessage,
                                        );
                                    else form.clearErrors(key);
                                }}
                                onSubmit={submit}
                                className="grid gap-4 @min-[34rem]/workspace:grid-cols-2 @min-[56rem]/workspace:grid-cols-3"
                            >
                                {fields
                                    .filter(
                                        (field) =>
                                            resource !== 'employees' ||
                                            field.name !==
                                                'appointment_status' ||
                                            (!creatingEmployee &&
                                                !hidesAppointment(
                                                    form.data.employment_status,
                                                )),
                                    )
                                    .map((field) => (
                                        <label
                                            key={field.name}
                                            data-field={field.name}
                                            className={`space-y-1 text-sm ${field.type === 'textarea' ? '@min-[34rem]/workspace:col-span-2 @min-[56rem]/workspace:col-span-3' : ''}`}
                                        >
                                            <span>
                                                {field.label}
                                                {creatingEmployee &&
                                                !field.label.endsWith(
                                                    '(optional)',
                                                )
                                                    ? ` (${field.required ? copy.employee_required : copy.employee_optional})`
                                                    : !creatingEmployee &&
                                                        field.required
                                                      ? ' *'
                                                      : ''}
                                            </span>
                                            {creatingEmployee &&
                                            (field.type === 'select' ||
                                                isSexField(field.name)) ? (
                                                <select
                                                    className="block h-9 w-full rounded-md border border-input bg-background px-3 focus-visible:outline-2 focus-visible:outline-ring"
                                                    required={field.required}
                                                    value={String(
                                                        form.data[field.name] ??
                                                            '',
                                                    )}
                                                    onChange={(event) =>
                                                        form.setData(
                                                            field.name,
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        {copy.employee_select}
                                                    </option>
                                                    {field.options?.map(
                                                        ({ value, label }) => (
                                                            <option
                                                                key={value}
                                                                value={value}
                                                            >
                                                                {label}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            ) : field.type === 'select' ? (
                                                <Select
                                                    value={
                                                        form.data[field.name] ==
                                                            null ||
                                                        form.data[
                                                            field.name
                                                        ] === ''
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
                                                            form.errors[
                                                                field.name
                                                            ],
                                                        )}
                                                        className="w-full rounded-xl"
                                                    >
                                                        <SelectValue placeholder="Select…">
                                                            {resource ===
                                                                'employees' &&
                                                            field.name ===
                                                                'employment_status' &&
                                                            form.data[
                                                                field.name
                                                            ] &&
                                                            !field.options?.some(
                                                                (option) =>
                                                                    option.value ===
                                                                    form.data[
                                                                        field
                                                                            .name
                                                                    ],
                                                            )
                                                                ? String(
                                                                      form.data[
                                                                          field
                                                                              .name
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
                                                                    {
                                                                        option.label
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            ) : field.type === 'textarea' ? (
                                                <textarea
                                                    value={String(
                                                        form.data[field.name] ??
                                                            '',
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
                                                            event.target
                                                                .checked,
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
                                                        field.name ===
                                                            'status' &&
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
                                                            form.data[
                                                                field.name
                                                            ];

                                                        return field.type ===
                                                            'datetime-local' &&
                                                            typeof value ===
                                                                'string'
                                                            ? value
                                                                  .replace(
                                                                      ' ',
                                                                      'T',
                                                                  )
                                                                  .slice(0, 16)
                                                            : String(
                                                                  value ?? '',
                                                              );
                                                    })()}
                                                    onChange={(event) =>
                                                        form.setData(
                                                            field.name,
                                                            field.type ===
                                                                'number'
                                                                ? event.target
                                                                      .value ===
                                                                  ''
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
                                        <EmployeeAccountFields
                                            copy={copy}
                                            email={{
                                                value: accountEmail,
                                                onChange: setAccountEmail,
                                                error: form.errors
                                                    .account_email,
                                            }}
                                            biometric={
                                                creatingEmployee
                                                    ? {
                                                          value: bioId,
                                                          onChange: setBioId,
                                                          error: form.errors
                                                              .biometric_id,
                                                      }
                                                    : undefined
                                            }
                                            confirmation={
                                                creatingEmployee
                                                    ? {
                                                          value: confirmationPassword,
                                                          onChange:
                                                              setConfirmationPassword,
                                                          error: form.errors
                                                              .password,
                                                      }
                                                    : undefined
                                            }
                                        />
                                    )}
                                <div className="flex items-center gap-2 @min-[34rem]/workspace:col-span-2 @min-[56rem]/workspace:col-span-3">
                                    <Button
                                        type="submit"
                                        disabled={form.processing}
                                        className="rounded-full"
                                    >
                                        {form.processing
                                            ? creatingEmployee
                                                ? copy.employee_saving
                                                : 'Saving…'
                                            : editingId
                                              ? 'Save changes'
                                              : resource === 'employees'
                                                ? copy.employee_create_submit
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

                {assignBiometricId !== null && (
                    <section className="workspace-panel border-warning bg-warning/10 flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p className="font-medium">
                                {copy.employee_assign_biometric.replace(
                                    ':id',
                                    String(assignBiometricId),
                                )}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {copy.employee_assign_help}
                            </p>
                        </div>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/hris/employees">
                                {copy.employee_clear_assignment}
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
                            {directory?.title ?? 'Records'}
                        </h2>
                        <span className="text-sm text-muted-foreground">
                            {employeeFilters
                                ? copy.employee_result_count
                                      .replace(
                                          ':count',
                                          String(records.total ?? 0),
                                      )
                                      .replace(
                                          ':total',
                                          String(
                                              statusSummary.reduce(
                                                  (sum, entry) =>
                                                      sum + Number(entry.total),
                                                  0,
                                              ),
                                          ),
                                      )
                                : `${records.data.length} on this page`}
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
                                        variant={
                                            leaveStatus === status
                                                ? 'default'
                                                : 'outline'
                                        }
                                    >
                                        <Link
                                            href={`/hris/leave-applications?status=${status}`}
                                            aria-current={
                                                leaveStatus === status
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className="capitalize"
                                        >
                                            {status}
                                        </Link>
                                    </Button>
                                ),
                            )}
                        </nav>
                    )}
                    {employeeFilters ? (
                        <form
                            className="flex flex-wrap items-end gap-3 border-t px-5 py-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                const data = new FormData(event.currentTarget);
                                const term = data.get('q');
                                updateEmployeeFilters({
                                    q:
                                        typeof term === 'string'
                                            ? term.trim()
                                            : '',
                                });
                            }}
                        >
                            <label className="grid gap-1 text-sm">
                                {copy.employee_search}
                                <Input
                                    type="search"
                                    name="q"
                                    defaultValue={search.get('q') ?? ''}
                                    maxLength={120}
                                />
                            </label>
                            <label className="grid gap-1 text-sm">
                                {copy.employee_department}
                                <select
                                    className="h-9 rounded-md border border-input bg-background px-3 focus-visible:outline-2 focus-visible:outline-ring"
                                    value={employeeFilters.department ?? ''}
                                    onChange={(event) =>
                                        updateEmployeeFilters({
                                            department: event.target.value,
                                        })
                                    }
                                >
                                    <option value="">
                                        {copy.employee_all_departments}
                                    </option>
                                    {fields
                                        .find(
                                            ({ name }) =>
                                                name === 'department_id',
                                        )
                                        ?.options?.map(({ value, label }) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ))}
                                </select>
                            </label>
                            <Button variant="outline" type="submit">
                                {copy.employee_search_action}
                            </Button>
                        </form>
                    ) : (
                        <DirectorySearch
                            columns={[{ name: 'id', label: 'ID' }, ...fields]}
                            label={`Search ${leaveStatus ? leaveStatus + ' ' : ''}${title.toLowerCase()}`}
                        />
                    )}
                    <DirectoryResults>
                        {employeeFilters ? (
                            <div
                                className="overflow-x-auto"
                                role="region"
                                aria-labelledby="records-heading"
                                tabIndex={0}
                            >
                                <table className="w-full text-left text-sm [&_td]:px-3 [&_td]:py-3 [&_th]:px-3 [&_th]:py-3">
                                    <thead className="workspace-table-head whitespace-nowrap">
                                        <tr>
                                            {[
                                                'employee',
                                                'department_position',
                                                'status',
                                                'schedule',
                                                'biometric_id',
                                                'actions',
                                            ].map((key) => (
                                                <th scope="col" key={key}>
                                                    {copy[`employee_${key}`]}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {records.data.map((row) => {
                                            const status = String(
                                                row.employment_status ?? '',
                                            );
                                            const biometricId =
                                                typeof row.biometric_id ===
                                                'number'
                                                    ? row.biometric_id
                                                    : null;
                                            const verified =
                                                row.biometric_status ===
                                                'verified';
                                            const note =
                                                typeof row.biometric_note ===
                                                'string'
                                                    ? row.biometric_note
                                                    : null;
                                            const chip =
                                                'inline-block rounded-full px-2 py-1 text-xs font-medium';
                                            return (
                                                <tr
                                                    key={row.id}
                                                    className="border-t align-top"
                                                >
                                                    <td>
                                                        <p className="font-semibold">
                                                            {employeeDisplayName(
                                                                row,
                                                            )}
                                                        </p>
                                                        <p className="text-muted-foreground">
                                                            {
                                                                row.employee_number
                                                            }
                                                        </p>
                                                    </td>
                                                    <td>
                                                        <p>
                                                            {displayValue(
                                                                fields.find(
                                                                    ({
                                                                        name,
                                                                    }) =>
                                                                        name ===
                                                                        'department_id',
                                                                )!,
                                                                row.department_id,
                                                            )}
                                                        </p>
                                                        <p className="text-muted-foreground">
                                                            {displayValue(
                                                                fields.find(
                                                                    ({
                                                                        name,
                                                                    }) =>
                                                                        name ===
                                                                        'position_id',
                                                                )!,
                                                                row.position_id,
                                                            )}
                                                        </p>
                                                    </td>
                                                    <td>
                                                        <span
                                                            className={`${chip} capitalize ${attendanceStatusStyles[status === 'inactive' || status === 'terminated' || !status ? 'empty' : status === 'on leave' ? 'review' : 'complete']}`}
                                                        >
                                                            {copy[
                                                                `employee_${status.replaceAll(' ', '_')}`
                                                            ] ??
                                                                (status ||
                                                                    copy.employee_not_set)}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            className={`${chip} ${attendanceStatusStyles[row.work_schedule ? 'complete' : 'review']}`}
                                                        >
                                                            {row.work_schedule ||
                                                                copy.employee_no_schedule}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        {biometricId !==
                                                            null && (
                                                            <p className="font-bold tabular-nums">
                                                                {biometricId}
                                                            </p>
                                                        )}
                                                        <span
                                                            className={`${chip} ${attendanceStatusStyles[biometricId === null ? 'empty' : verified ? 'complete' : 'review']}`}
                                                        >
                                                            {
                                                                copy[
                                                                    biometricId ===
                                                                    null
                                                                        ? 'employee_not_set'
                                                                        : verified
                                                                          ? 'employee_verified'
                                                                          : 'employee_pending_verification'
                                                                ]
                                                            }
                                                        </span>
                                                        {biometricId !==
                                                            null && (
                                                            <p className="mt-1 text-xs text-muted-foreground">
                                                                {note ||
                                                                    copy[
                                                                        verified
                                                                            ? 'employee_matching_logs'
                                                                            : 'employee_no_matches'
                                                                    ]}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td>
                                                        {(hasActions ||
                                                            canLinkBiometricIds) && (
                                                            <div
                                                                className="min-w-28"
                                                                onKeyDown={(
                                                                    event,
                                                                ) => {
                                                                    if (
                                                                        event.key ===
                                                                            'Escape' &&
                                                                        event.currentTarget.contains(
                                                                            event.target as Node,
                                                                        )
                                                                    ) {
                                                                        event.currentTarget
                                                                            .querySelector(
                                                                                'button',
                                                                            )
                                                                            ?.focus();
                                                                        setEmployeeActionsId(
                                                                            null,
                                                                        );
                                                                    }
                                                                }}
                                                            >
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant="outline"
                                                                    aria-expanded={
                                                                        employeeActionsId ===
                                                                        row.id
                                                                    }
                                                                    aria-controls={`employee-actions-${row.id}`}
                                                                    onClick={() =>
                                                                        setEmployeeActionsId(
                                                                            employeeActionsId ===
                                                                                row.id
                                                                                ? null
                                                                                : row.id,
                                                                        )
                                                                    }
                                                                >
                                                                    {
                                                                        copy.employee_actions
                                                                    }
                                                                </Button>
                                                                {employeeActionsId ===
                                                                    row.id && (
                                                                    <div
                                                                        id={`employee-actions-${row.id}`}
                                                                        className="mt-2 flex flex-col items-start gap-1"
                                                                    >
                                                                        {canManage && (
                                                                            <Button
                                                                                type="button"
                                                                                size="sm"
                                                                                variant="ghost"
                                                                                onClick={() =>
                                                                                    edit(
                                                                                        row,
                                                                                    )
                                                                                }
                                                                            >
                                                                                {
                                                                                    copy.employee_edit_details
                                                                                }
                                                                            </Button>
                                                                        )}
                                                                        {canLinkBiometricIds && (
                                                                            <Dialog>
                                                                                <DialogTrigger
                                                                                    asChild
                                                                                >
                                                                                    <Button
                                                                                        type="button"
                                                                                        size="sm"
                                                                                        variant="ghost"
                                                                                    >
                                                                                        {
                                                                                            copy.employee_edit_biometric
                                                                                        }
                                                                                    </Button>
                                                                                </DialogTrigger>
                                                                                <DialogContent>
                                                                                    <DialogTitle>
                                                                                        {
                                                                                            copy.employee_edit_biometric
                                                                                        }
                                                                                        ,{' '}
                                                                                        {employeeDisplayName(
                                                                                            row,
                                                                                        )}
                                                                                    </DialogTitle>
                                                                                    <DialogDescription>
                                                                                        {
                                                                                            copy.employee_biometric_help
                                                                                        }
                                                                                    </DialogDescription>
                                                                                    <BiometricIdField
                                                                                        key={`${biometricId}-${row.biometric_locked}`}
                                                                                        employeeId={Number(
                                                                                            row.id,
                                                                                        )}
                                                                                        employeeNumber={String(
                                                                                            row.employee_number,
                                                                                        )}
                                                                                        link={{
                                                                                            id: biometricId,
                                                                                            locked:
                                                                                                row.biometric_locked ===
                                                                                                true,
                                                                                            status: verified
                                                                                                ? 'verified'
                                                                                                : 'pending',
                                                                                            note,
                                                                                        }}
                                                                                    />
                                                                                </DialogContent>
                                                                            </Dialog>
                                                                        )}
                                                                        {canManageSchedules && (
                                                                            <WorkScheduleDialog
                                                                                id={Number(
                                                                                    row.id,
                                                                                )}
                                                                                name={employeeDisplayName(
                                                                                    row,
                                                                                )}
                                                                                override
                                                                                triggerLabel={
                                                                                    copy.employee_schedule_override
                                                                                }
                                                                            />
                                                                        )}
                                                                        {row.can_reset_password ===
                                                                            true && (
                                                                            <EmployeePasswordReset
                                                                                employeeId={Number(
                                                                                    row.id,
                                                                                )}
                                                                            />
                                                                        )}
                                                                        {(canManage ||
                                                                            row.can_deactivate_account ===
                                                                                true) && (
                                                                            <hr className="w-full" />
                                                                        )}
                                                                        {row.can_deactivate_account ===
                                                                            true && (
                                                                            <EmployeeAccountStatusAction
                                                                                employeeId={Number(
                                                                                    row.id,
                                                                                )}
                                                                                action="deactivate"
                                                                            />
                                                                        )}
                                                                        {canManage && (
                                                                            <Button
                                                                                type="button"
                                                                                size="sm"
                                                                                variant="ghost"
                                                                                className="text-destructive"
                                                                                onClick={() =>
                                                                                    remove(
                                                                                        row,
                                                                                    )
                                                                                }
                                                                            >
                                                                                {
                                                                                    copy.employee_delete
                                                                                }
                                                                            </Button>
                                                                        )}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                        {!records.data.length && (
                                            <tr>
                                                <td
                                                    colSpan={6}
                                                    className="text-center text-muted-foreground"
                                                >
                                                    {copy.employee_empty}
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        ) : directory ? (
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
                                                        className="max-w-64 truncate px-3 py-3"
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
        </Dialog>
    );
}
