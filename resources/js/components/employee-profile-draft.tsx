import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';

const fields = [
    ['birth_date', 'Birth Date', 'date'],
    ['tin', 'TIN', 'text'],
    ['gsis_bp_number', 'GSIS BP Number', 'text'],
    ['pwd', 'PWD', 'yes-no'],
    ['pwd_id_number', 'PWD ID Number', 'text', 'pwd'],
    ['indigenous_people', 'Indigenous People', 'yes-no'],
    [
        'indigenous_people_detail',
        'Indigenous People detail',
        'text',
        'indigenous_people',
    ],
    ['solo_parent', 'Solo Parent', 'yes-no'],
    ['solo_parent_id_number', 'Solo Parent ID Number', 'text', 'solo_parent'],
    ['civil_service_eligibility', 'Civil Service Eligibility', 'text'],
    [
        'eligibility_other',
        'Other eligibility',
        'text',
        'civil_service_eligibility',
    ],
    ['date_regularized', 'Date Regularized', 'date'],
    ['date_of_original_appointment', 'Date of Original Appointment', 'date'],
    [
        'date_of_last_promotion_appointment',
        'Date of Last Promotion or Appointment',
        'date',
    ],
] as const;

export type ReviewFields = Record<
    string,
    { status: string; reason: string | null }
>;

type PrivacyNotice = {
    id: number | null;
    version: number | null;
    content: string | null;
    isDevelopmentPlaceholder: boolean;
};

async function writeDraft(
    method: 'PATCH' | 'DELETE',
    path = '',
    body?: string,
) {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));
    const response = await fetch('/hris/my-profile/draft' + path, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(
                cookie?.slice('XSRF-TOKEN='.length) ?? '',
            ),
        },
        body,
    });
    if (response.status !== 204) throw new Error('Draft request failed');
}

export default function EmployeeProfileDraft({
    draft,
    savedPrivateFields,
    reviewFields,
    eligibilities,
    naFields,
    privacyNotice,
    privacyNoticeAcceptedAt,
}: {
    draft: Record<string, string | null>;
    savedPrivateFields: string[];
    reviewFields: ReviewFields;
    eligibilities: string[];
    naFields: string[];
    privacyNotice: PrivacyNotice | null;
    privacyNoticeAcceptedAt: string | null;
}) {
    const [values, setValues] = useState(draft);
    const committed = useRef({ ...draft });
    const queue = useRef(Promise.resolve());
    const [messages, setMessages] = useState<Record<string, string>>({});
    const [changes, setChanges] = useState<Record<string, boolean>>({});
    const [cancelling, setCancelling] = useState<string[]>([]);
    const [privateFields, setPrivateFields] = useState(savedPrivateFields);
    const [failed, setFailed] = useState<Record<string, boolean>>({});
    const failures = useRef<Record<string, boolean>>({});
    const submission = useForm({
        privacy_notice_version_id: privacyNotice?.id ?? null,
    });
    const acceptance = useForm({
        privacy_notice_version_id: privacyNotice?.id ?? null,
    });
    const [noticeAccepted, setNoticeAccepted] = useState(
        privacyNoticeAcceptedAt !== null,
    );

    function save(field: string, value: string) {
        if ((committed.current[field] ?? '') === value) return;
        committed.current[field] = value;
        setMessages((current) => ({ ...current, [field]: 'Saving…' }));
        queue.current = queue.current.then(async () => {
            try {
                await writeDraft(
                    'PATCH',
                    '',
                    JSON.stringify({ [field]: value || null }),
                );
                delete failures.current[field];
                setFailed({ ...failures.current });
                setMessages((current) => ({ ...current, [field]: 'Saved' }));
            } catch {
                failures.current[field] = true;
                setFailed({ ...failures.current });
                if (committed.current[field] === value)
                    delete committed.current[field];
                setMessages((current) => ({
                    ...current,
                    [field]: 'Could not save. Leave the field again to retry.',
                }));
            }
        });
    }

    function cancelChange(field: string) {
        const removed = [
            field,
            ...fields
                .filter((entry) => entry[3] === field)
                .map(([detail]) => detail),
        ];
        setCancelling((current) => [...current, field]);
        queue.current = queue.current.then(async () => {
            try {
                await writeDraft('DELETE', '/' + field);
                for (const key of removed) {
                    delete committed.current[key];
                    delete failures.current[key];
                }
                setValues((current) =>
                    Object.fromEntries(
                        Object.entries(current).filter(
                            ([key]) => !removed.includes(key),
                        ),
                    ),
                );
                setMessages((current) =>
                    Object.fromEntries(
                        Object.entries(current).filter(
                            ([key]) => !removed.includes(key),
                        ),
                    ),
                );
                setPrivateFields((current) =>
                    current.filter((key) => !removed.includes(key)),
                );
                setChanges((current) => ({ ...current, [field]: false }));
                requestAnimationFrame(() =>
                    document.getElementById(`request-draft-${field}`)?.focus(),
                );
            } catch {
                failures.current[field] = true;
                setMessages((current) => ({
                    ...current,
                    [field]: 'Could not cancel this change. Try again.',
                }));
            } finally {
                setFailed({ ...failures.current });
                setCancelling((current) =>
                    current.filter((key) => key !== field),
                );
            }
        });
    }

    return (
        <section className="workspace-panel space-y-4 p-5">
            <h2 className="font-semibold">Profile draft</h2>
            {privacyNotice?.content ? (
                <div className="space-y-2 rounded-md border p-3">
                    <h3 className="font-medium">
                        Employee privacy notice
                        {privacyNotice.version !== null
                            ? ` · Version ${privacyNotice.version}`
                            : ' · Unversioned'}
                    </h3>
                    {privacyNotice.isDevelopmentPlaceholder && (
                        <p
                            className="rounded border border-amber-500 p-2 text-sm"
                            role="alert"
                        >
                            Development placeholder only. This is not
                            DPO-approved wording and cannot be accepted outside
                            local/test environments.
                        </p>
                    )}
                    <p className="text-sm whitespace-pre-line">
                        {privacyNotice.content}
                    </p>
                    {privacyNotice.version === null ? (
                        <p className="text-sm text-destructive" role="alert">
                            HRMO must publish this notice as a version before
                            profile submission can continue.
                        </p>
                    ) : privacyNotice.id === null ? (
                        <p className="text-sm text-destructive" role="alert">
                            This notice is unavailable for acceptance in this
                            environment.
                        </p>
                    ) : privacyNoticeAcceptedAt ? (
                        <p className="text-xs text-muted-foreground">
                            Accepted{' '}
                            {new Date(privacyNoticeAcceptedAt).toLocaleString(
                                'en-PH',
                                { timeZone: 'Asia/Manila' },
                            )}
                        </p>
                    ) : (
                        <label className="flex items-start gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={noticeAccepted}
                                disabled={acceptance.processing}
                                onChange={(event) => {
                                    if (!event.target.checked) return;
                                    acceptance.setData(
                                        'privacy_notice_version_id',
                                        privacyNotice.id,
                                    );
                                    setNoticeAccepted(true);
                                    acceptance.post(
                                        '/hris/my-profile/privacy-notice',
                                        {
                                            preserveScroll: true,
                                            onError: () =>
                                                setNoticeAccepted(false),
                                        },
                                    );
                                }}
                            />
                            <span>
                                I have read and accept this privacy notice.
                            </span>
                        </label>
                    )}
                    <InputError
                        message={acceptance.errors.privacy_notice_version_id}
                    />
                </div>
            ) : (
                <p
                    className="rounded-md border border-amber-500 p-3 text-sm"
                    role="alert"
                >
                    A versioned employee privacy notice is not configured.
                    Contact HRMO before submitting your profile.
                </p>
            )}
            <p className="text-sm text-muted-foreground">
                Draft fields save when you leave them. HR reviews submitted
                changes.
            </p>
            <div className="grid gap-4 sm:grid-cols-2">
                {fields.map(([field, label, type, parent]) => {
                    const expected =
                        parent === 'civil_service_eligibility'
                            ? 'Other'
                            : 'yes';
                    if (parent && values[parent] !== expected) return null;
                    const review = reviewFields[parent ?? field];
                    const approved =
                        review?.status === 'approved' ||
                        review?.status === 'superseded';
                    const locked =
                        review?.status === 'submitted' ||
                        (approved && !changes[parent ?? field]);
                    const isNa = values[field] === 'not_applicable';
                    return (
                        <fieldset
                            key={field}
                            disabled={cancelling.includes(parent ?? field)}
                            className="min-w-0 space-y-1 text-sm"
                        >
                            <label htmlFor={`draft-${field}`}>{label}</label>
                            {review && !parent && (
                                <p className="text-xs capitalize">
                                    {review.status}
                                    {review.reason ? ` · ${review.reason}` : ''}
                                </p>
                            )}
                            {locked ? (
                                approved && !parent ? (
                                    <Button
                                        id={`request-draft-${field}`}
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setChanges((current) => ({
                                                ...current,
                                                [field]: true,
                                            }))
                                        }
                                    >
                                        Request change
                                    </Button>
                                ) : null
                            ) : type === 'yes-no' ||
                              field === 'civil_service_eligibility' ? (
                                <select
                                    className="block h-9 w-full rounded-md border bg-background px-2"
                                    id={`draft-${field}`}
                                    value={values[field] ?? ''}
                                    onChange={(event) => {
                                        const value = event.target.value;
                                        setValues((current) => ({
                                            ...current,
                                            [field]: value,
                                        }));
                                        save(field, value);
                                    }}
                                >
                                    <option value="">Select</option>
                                    {(type === 'yes-no'
                                        ? ['yes', 'no']
                                        : eligibilities
                                    ).map((choice) => (
                                        <option key={choice} value={choice}>
                                            {choice === 'yes'
                                                ? 'Yes'
                                                : choice === 'no'
                                                  ? 'No'
                                                  : choice}
                                        </option>
                                    ))}
                                </select>
                            ) : (
                                !isNa && (
                                    <Input
                                        id={`draft-${field}`}
                                        type={type}
                                        value={values[field] ?? ''}
                                        placeholder={
                                            privateFields.includes(field)
                                                ? 'Saved. Enter a new value to replace it.'
                                                : undefined
                                        }
                                        onChange={(event) =>
                                            setValues((current) => ({
                                                ...current,
                                                [field]: event.target.value,
                                            }))
                                        }
                                        onBlur={(event) =>
                                            save(field, event.target.value)
                                        }
                                    />
                                )
                            )}
                            {!parent && approved && changes[field] && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    aria-label={`Cancel change to ${label}`}
                                    onClick={() => cancelChange(field)}
                                >
                                    {cancelling.includes(field)
                                        ? 'Cancelling…'
                                        : 'Cancel'}
                                </Button>
                            )}
                            {!locked && naFields.includes(field) && (
                                <label className="flex items-center gap-2 text-xs">
                                    <input
                                        type="checkbox"
                                        checked={isNa}
                                        onChange={(event) => {
                                            const value = event.target.checked
                                                ? 'not_applicable'
                                                : '';
                                            setValues((current) => ({
                                                ...current,
                                                [field]: value,
                                            }));
                                            save(field, value);
                                        }}
                                    />
                                    Not applicable
                                </label>
                            )}
                            <span
                                className="block text-xs text-muted-foreground"
                                role="status"
                            >
                                {messages[field]}
                            </span>
                        </fieldset>
                    );
                })}
            </div>
            {Object.entries(submission.errors).map(([field, error]) => (
                <p className="text-sm text-destructive" key={field}>
                    {String(error)}
                </p>
            ))}
            <Button
                type="button"
                disabled={
                    submission.processing ||
                    cancelling.length > 0 ||
                    Object.keys(failed).length > 0 ||
                    privacyNotice?.id === null ||
                    privacyNotice?.id === undefined ||
                    !noticeAccepted
                }
                onClick={async () => {
                    await queue.current;
                    if (Object.keys(failures.current).length > 0) return;
                    if (
                        privacyNotice?.id === null ||
                        privacyNotice?.id === undefined ||
                        !noticeAccepted
                    )
                        return;
                    submission.setData(
                        'privacy_notice_version_id',
                        privacyNotice.id,
                    );
                    submission.post('/hris/my-profile/submit', {
                        preserveScroll: true,
                        onSuccess: () => {
                            setValues({});
                            committed.current = {};
                            setMessages({});
                            setChanges({});
                            setPrivateFields([]);
                        },
                    });
                }}
            >
                {noticeAccepted
                    ? 'Submit for review'
                    : 'Accept notice and submit for review'}
            </Button>
        </section>
    );
}
