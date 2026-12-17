import { Check, Lock, LockOpen, Save } from 'lucide-react';
import { useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { attendanceStatusStyles } from '@/components/attendance-workspace-controls';
import BiometricLinkHistory from '@/components/biometric-link-history';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import {
    biometricLocalNow,
    formatBiometricDate,
} from '@/lib/biometric-link-dates';
import type { EmployeeBiometricLink } from '@/types/attendance';

const employeeProps = ['records', 'employeeFilters'];

export default function BiometricIdField({
    employeeId,
    employeeNumber,
    employeeName,
    link,
}: {
    employeeId: number;
    employeeNumber: string;
    employeeName: string;
    link: EmployeeBiometricLink;
}) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const savedId = link.id?.toString() ?? '';
    const [confirmRemoval, setConfirmRemoval] = useState(false);
    const [changingDate, setChangingDate] = useState(false);
    const form = useForm({
        biometric_id: savedId,
        effective_from: '',
        previous_effective_to: '',
        password: '',
    });
    const lockForm = useForm({ locked: !link.locked });
    const url = `/hris/employees/${employeeId}/biometric-id`;
    const busy = form.processing || lockForm.processing;
    const dirty = form.data.biometric_id !== savedId || changingDate;
    const invalid = !/^[0-9]*$/.test(form.data.biometric_id);
    const removing = link.id !== null && form.data.biometric_id === '';
    const serverErrors: Record<string, string | undefined> = form.errors;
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

    function submit() {
        form.transform((data) => ({
            biometric_id: data.biometric_id,
            password: data.password,
            update_effective_from: changingDate,
            previous_effective_to: removing ? data.previous_effective_to : '',
            effective_from: removing ? '' : data.effective_from,
        }));
        form.put(url, {
            ...visit,
            onSuccess: () => {
                form.setData(
                    'biometric_id',
                    form.data.biometric_id.replace(/^0+(?=\d)/, ''),
                );
                form.reset('effective_from', 'previous_effective_to');
                setChangingDate(false);
                setConfirmRemoval(false);
            },
            onFinish: () => form.reset('password'),
        });
    }

    function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (busy) return;
        if (link.locked) {
            form.setError('biometric_id', copy.biometric_unlock_first);
            return;
        }
        if (!dirty || invalid) return;
        if (removing) {
            form.setData('previous_effective_to', biometricLocalNow());
            setConfirmRemoval(true);
            return;
        }
        submit();
    }

    function cancelRemoval() {
        setConfirmRemoval(false);
        form.reset();
        form.clearErrors();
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
                        const next = event.target.value;
                        setChangingDate(false);
                        form.setData({
                            ...form.data,
                            biometric_id: next,
                            effective_from:
                                next === savedId || next === ''
                                    ? ''
                                    : link.id === null
                                      ? (link.lastEnd?.replace(' ', 'T') ??
                                        `${biometricLocalNow().slice(0, 10)}T00:00:00`)
                                      : biometricLocalNow(),
                        });
                        form.clearErrors();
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
                    {!removing && form.errors.password && (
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
                    {!removing && (
                        <label className="block">
                            {copy.biometric_start}
                            <Input
                                type="datetime-local"
                                step="1"
                                required={changingDate}
                                value={form.data.effective_from}
                                onChange={(event) => {
                                    form.setData(
                                        'effective_from',
                                        event.target.value,
                                    );
                                    form.clearErrors();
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
                        {link.linkedSince && (
                            <p>
                                {copy.biometric_linked_since.replace(
                                    ':date',
                                    formatBiometricDate(link.linkedSince),
                                )}
                            </p>
                        )}
                        <p>{hint}</p>
                        {link.note === 'biometric_outside_link' && (
                            <p>{copy.biometric_outside_link_hint}</p>
                        )}
                        {!link.locked && !dirty && (
                            <Button
                                type="button"
                                size="sm"
                                variant="link"
                                className="h-auto p-0"
                                onClick={() => {
                                    form.setData(
                                        'effective_from',
                                        link.linkedSince?.replace(' ', 'T') ??
                                            `${biometricLocalNow().slice(0, 10)}T00:00:00`,
                                    );
                                    setChangingDate(true);
                                }}
                            >
                                {copy.biometric_change_date}
                            </Button>
                        )}
                    </>
                )}
                {dirty && (
                    <p className="text-foreground">{copy.biometric_unsaved}</p>
                )}
                {error && !confirmRemoval && (
                    <p role="alert" className="text-destructive">
                        {error}
                    </p>
                )}
                {error && serverErrors.biometric_conflict_id && (
                    <BiometricLinkHistory
                        employeeId={employeeId}
                        conflictingId={serverErrors.biometric_conflict_id}
                    />
                )}
            </div>
            <Dialog
                open={confirmRemoval}
                onOpenChange={(open) => {
                    if (!open && !busy) cancelRemoval();
                }}
            >
                <DialogContent>
                    <DialogTitle>{copy.biometric_remove_title}</DialogTitle>
                    <DialogDescription>
                        {copy.biometric_remove_confirm
                            .replace(':id', savedId)
                            .replace(':name', employeeName)
                            .replace(
                                ':date',
                                form.data.previous_effective_to
                                    ? formatBiometricDate(
                                          form.data.previous_effective_to,
                                          true,
                                      )
                                    : copy.biometric_end,
                            )}
                    </DialogDescription>
                    <label className="grid gap-1 text-sm">
                        {copy.biometric_end}
                        <Input
                            type="datetime-local"
                            step="1"
                            value={form.data.previous_effective_to}
                            onChange={(event) => {
                                form.setData(
                                    'previous_effective_to',
                                    event.target.value,
                                );
                                form.clearErrors('previous_effective_to');
                            }}
                        />
                    </label>
                    {form.errors.password && (
                        <label className="grid gap-1 text-sm">
                            {copy.confirm_current_password}
                            <Input
                                type="password"
                                autoComplete="current-password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                            />
                        </label>
                    )}
                    {error && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={busy}
                            onClick={cancelRemoval}
                        >
                            {copy.biometric_cancel}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={
                                busy ||
                                !form.data.previous_effective_to ||
                                Boolean(
                                    form.errors.password && !form.data.password,
                                )
                            }
                            onClick={submit}
                        >
                            {copy.biometric_remove}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </form>
    );
}
