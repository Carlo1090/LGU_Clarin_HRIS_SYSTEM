import { CheckCheck, Lock, LockOpen, Save } from 'lucide-react';
import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { EmployeeBiometricLink } from '@/types/attendance';

export default function BiometricIdField({
    employeeId,
    employeeNumber,
    link,
}: {
    employeeId: number;
    employeeNumber: string;
    link: EmployeeBiometricLink;
}) {
    const savedId = link.id?.toString() ?? '';
    const form = useForm({
        biometric_id: savedId,
        previous_effective_to: '',
        dated_change: false,
        password: '',
    });
    const lockForm = useForm({ locked: !link.locked });
    const url = `/hris/employees/${employeeId}/biometric-id`;
    const busy = form.processing || lockForm.processing;
    const dirty = form.data.biometric_id !== savedId;
    const canVerify = !dirty && link.id !== null && link.status === 'pending';
    const canSave = !link.locked && dirty;
    const replacing = link.id !== null && form.data.biometric_id !== '';
    const correcting = replacing && !form.data.dated_change;
    const error =
        form.errors.biometric_id ??
        form.errors.previous_effective_to ??
        form.errors.password ??
        lockForm.errors.locked;
    const noteId = `biometric-note-${employeeId}`;

    function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!busy && (canSave || canVerify)) {
            form.transform((data) => ({
                biometric_id: data.biometric_id,
                password: data.password,
                correct_existing_link: correcting && canSave,
                previous_effective_to: correcting
                    ? ''
                    : data.previous_effective_to,
                effective_from:
                    data.biometric_id && !correcting
                        ? data.previous_effective_to
                        : '',
                verify_only: canVerify,
            }));
            form.put(url, {
                preserveScroll: true,
                onSuccess: () =>
                    form.reset('dated_change', 'previous_effective_to'),
                onFinish: () => form.reset('password'),
            });
        }
    }

    return (
        <form onSubmit={save} className="min-w-44 space-y-1">
            <div className="flex items-center gap-2">
                <Input
                    type="text"
                    inputMode="numeric"
                    autoComplete="off"
                    pattern="[0-9]*"
                    maxLength={10}
                    className="h-8 w-26 tabular-nums read-only:cursor-not-allowed read-only:bg-muted"
                    aria-label={`Biometric ID for ${employeeNumber}`}
                    aria-invalid={Boolean(error)}
                    aria-describedby={noteId}
                    disabled={busy}
                    readOnly={link.locked}
                    value={link.locked ? savedId : form.data.biometric_id}
                    onChange={(event) => {
                        const value = event.target.value;
                        if (!/^[0-9]*$/.test(value)) return;

                        form.setData('biometric_id', value);
                        form.clearErrors('biometric_id');
                    }}
                />
                <Button
                    size="icon"
                    type="submit"
                    variant="outline"

                    title={
                        canVerify ? 'Verify biometric ID' : 'Save biometric ID'
                    }
                    aria-label={`${canVerify ? 'Verify' : 'Save'} biometric ID for ${employeeNumber}`}
                    disabled={busy || (!canSave && !canVerify)}
                >
                    {canVerify ? (
                        <CheckCheck aria-hidden="true" />
                    ) : (
                        <Save aria-hidden="true" />
                    )}
                </Button>
                {link.id !== null && (
                    <Button
                        size="icon"
                        type="button"
                        variant="outline"

                        title={
                            link.locked
                                ? 'Locked. Click to unlock biometric ID.'
                                : 'Unlocked. Click to lock biometric ID.'
                        }
                        aria-label={`${link.locked ? 'Unlock' : 'Lock'} biometric ID for ${employeeNumber}`}
                        disabled={busy || dirty}
                        onClick={() =>
                            lockForm.patch(`${url}/lock`, {
                                preserveScroll: true,
                            })
                        }
                    >
                        {link.locked ? (
                            <Lock aria-hidden="true" />
                        ) : (
                            <LockOpen aria-hidden="true" />
                        )}
                    </Button>
                )}
            </div>
            {dirty && !link.locked && (
                <div className="space-y-1 text-xs">
                    {form.errors.password && (
                        <label className="block">
                            Confirm your current password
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
                            Keep the old ID's attendance before a cutoff
                        </label>
                    )}
                    {link.id !== null && !correcting && (
                        <label className="block">
                            Change takes effect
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
                </div>
            )}
            <div
                id={noteId}
                className="max-w-72 space-y-1 text-xs text-muted-foreground"
            >
                {error ? (
                    <p role="alert" className="text-destructive">
                        {error}
                    </p>
                ) : link.id !== null ? (
                    <>
                        <p className="font-medium text-foreground">
                            {link.status === 'verified'
                                ? 'Verified'
                                : 'Pending verification'}
                            {link.locked ? ' · Locked' : ' · Unlocked'}
                        </p>
                        <p>
                            {link.note ??
                                (link.status === 'verified'
                                    ? 'Matching attendance logs found.'
                                    : 'Select Verify to check the imported attendance logs.')}
                        </p>
                    </>
                ) : null}
            </div>
        </form>
    );
}
