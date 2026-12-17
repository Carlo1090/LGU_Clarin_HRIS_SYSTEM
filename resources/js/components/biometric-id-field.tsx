import { Check, Lock, LockOpen, Save } from 'lucide-react';
import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { attendanceStatusStyles } from '@/components/attendance-workspace-controls';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import type { EmployeeBiometricLink } from '@/types/attendance';

const employeeProps = ['records', 'employeeFilters'];

export default function BiometricIdField({
    employeeId,
    employeeNumber,
    link,
}: {
    employeeId: number;
    employeeNumber: string;
    link: EmployeeBiometricLink;
}) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const savedId = link.id?.toString() ?? '';
    const form = useForm({
        biometric_id: savedId,
        effective_from: '',
        previous_effective_to: '',
        dated_change: false,
        password: '',
    });
    const lockForm = useForm({ locked: !link.locked });
    const url = `/hris/employees/${employeeId}/biometric-id`;
    const busy = form.processing || lockForm.processing;
    const dirty = form.data.biometric_id !== savedId;
    const invalid = !/^[0-9]*$/.test(form.data.biometric_id);
    const replacing = link.id !== null && form.data.biometric_id !== '';
    const correcting = replacing && !form.data.dated_change;
    const error =
        (invalid ? copy.biometric_digits : null) ??
        form.errors.biometric_id ??
        form.errors.effective_from ??
        form.errors.previous_effective_to ??
        form.errors.password ??
        lockForm.errors.locked;
    const noteId = `biometric-note-${employeeId}`;
    const verified = link.status === 'verified';
    const unchecked = !verified && !link.note;
    const hint = verified
        ? copy.employee_matching_logs
        : unchecked
          ? copy.biometric_unchecked
          : link.note === 'biometric_before_hire' ||
              link.note?.startsWith('Some punches')
            ? copy.biometric_before_hire
            : link.note === 'biometric_outside_link'
              ? copy.biometric_outside_link
              : copy.biometric_no_match;
    const lockLabel = link.locked ? copy.biometric_unlock : copy.biometric_lock;
    const chip = 'inline-block rounded-full px-2 py-0.5 text-xs font-medium';
    const visit = { preserveScroll: true, only: employeeProps };

    function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (busy) return;
        if (link.locked) {
            form.setError('biometric_id', copy.biometric_unlock_first);
            return;
        }
        if (!dirty || invalid) return;

        form.transform((data) => ({
            biometric_id: data.biometric_id,
            password: data.password,
            correct_existing_link: correcting,
            previous_effective_to: correcting ? '' : data.previous_effective_to,
            effective_from:
                link.id === null
                    ? data.effective_from
                    : data.biometric_id && !correcting
                      ? data.previous_effective_to
                      : '',
        }));
        form.put(url, {
            ...visit,
            onSuccess: () => {
                form.setData(
                    'biometric_id',
                    form.data.biometric_id.replace(/^0+(?=\d)/, ''),
                );
                form.reset(
                    'dated_change',
                    'effective_from',
                    'previous_effective_to',
                );
            },
            onFinish: () => form.reset('password'),
        });
    }

    function check() {
        form.transform(() => ({ biometric_id: savedId, verify_only: true }));
        form.put(url, visit);
    }

    return (
        <form onSubmit={save} className="max-w-72 min-w-52 space-y-1">
            <div className="flex items-center gap-1">
                <Input
                    type="text"
                    inputMode="numeric"
                    autoComplete="off"
                    className="h-9 max-w-28 min-w-16 tabular-nums"
                    aria-label={copy.biometric_input.replace(
                        ':number',
                        employeeNumber,
                    )}
                    aria-invalid={Boolean(error)}
                    aria-describedby={noteId}
                    disabled={busy || link.locked}
                    value={form.data.biometric_id}
                    onChange={(event) => {
                        form.setData('biometric_id', event.target.value);
                        form.clearErrors('biometric_id');
                    }}
                />
                <Tooltip>
                    <TooltipTrigger asChild>
                        <Button
                            type="submit"
                            size="icon"
                            className="shrink-0"
                            variant={dirty ? 'default' : 'outline'}
                            aria-label={copy.biometric_save}
                            aria-disabled={
                                busy || invalid || (!dirty && !link.locked)
                            }
                        >
                            <Save aria-hidden="true" />
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>{copy.biometric_save}</TooltipContent>
                </Tooltip>
                {link.id !== null && (
                    <>
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <Button
                                    type="button"
                                    size="icon"
                                    className="shrink-0"
                                    variant={
                                        unchecked && !busy
                                            ? 'default'
                                            : 'outline'
                                    }
                                    aria-label={copy.biometric_check}
                                    aria-disabled={busy || dirty}
                                    onClick={() => {
                                        if (!busy && !dirty) check();
                                    }}
                                >
                                    <Check aria-hidden="true" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                {copy.biometric_check}
                            </TooltipContent>
                        </Tooltip>
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <Button
                                    type="button"
                                    size="icon"
                                    className="shrink-0"
                                    variant="outline"
                                    aria-label={lockLabel}
                                    aria-disabled={busy || dirty}
                                    onClick={() => {
                                        if (busy || dirty) return;
                                        form.clearErrors();
                                        lockForm.transform(() => ({
                                            locked: !link.locked,
                                        }));
                                        lockForm.patch(`${url}/lock`, visit);
                                    }}
                                >
                                    {link.locked ? (
                                        <Lock aria-hidden="true" />
                                    ) : (
                                        <LockOpen aria-hidden="true" />
                                    )}
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>{lockLabel}</TooltipContent>
                        </Tooltip>
                    </>
                )}
            </div>
            {dirty && !link.locked && (
                <div className="space-y-1 text-xs">
                    {form.errors.password && (
                        <label className="block">
                            {copy.confirm_current_password}
                            <Input
                                type="password"
                                autoComplete="current-password"
                                required
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                            />
                        </label>
                    )}
                    {replacing && (
                        <label className="flex items-center gap-2">
                            <input
                                type="checkbox"
                                checked={form.data.dated_change}
                                onChange={(event) =>
                                    form.setData(
                                        'dated_change',
                                        event.target.checked,
                                    )
                                }
                            />
                            {copy.biometric_keep_history}
                        </label>
                    )}
                    {link.id !== null && !correcting && (
                        <label className="block">
                            {copy.biometric_cutoff}
                            <Input
                                type="datetime-local"
                                required
                                value={form.data.previous_effective_to}
                                onChange={(event) =>
                                    form.setData(
                                        'previous_effective_to',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                    )}
                    {link.id === null && (
                        <label className="block">
                            {copy.biometric_start}
                            <Input
                                type="datetime-local"
                                value={form.data.effective_from}
                                onChange={(event) => {
                                    form.setData(
                                        'effective_from',
                                        event.target.value,
                                    );
                                    form.clearErrors(
                                        'effective_from',
                                        'biometric_id',
                                    );
                                }}
                            />
                            <span className="text-muted-foreground">
                                {copy.biometric_start_hint}
                            </span>
                        </label>
                    )}
                </div>
            )}
            <div
                id={noteId}
                className="space-y-1 text-xs text-muted-foreground"
                aria-live="polite"
            >
                {link.id !== null && (
                    <>
                        <div className="flex flex-wrap gap-1">
                            <span
                                className={`${chip} ${attendanceStatusStyles[verified ? 'complete' : 'review']}`}
                            >
                                {verified
                                    ? copy.employee_verified
                                    : copy.employee_pending_verification}
                            </span>
                            {link.locked && (
                                <span
                                    className={`${chip} ${attendanceStatusStyles.empty}`}
                                >
                                    {copy.biometric_locked}
                                </span>
                            )}
                        </div>
                        <p>{hint}</p>
                    </>
                )}
                {dirty && (
                    <p className="text-foreground">{copy.biometric_unsaved}</p>
                )}
                {error && (
                    <p role="alert" className="text-destructive">
                        {error}
                    </p>
                )}
            </div>
        </form>
    );
}
