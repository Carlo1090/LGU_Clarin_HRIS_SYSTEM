import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/passkey-verify';

export default function ConfirmPassword() {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const changingPassword =
        form.data.password !== '' || form.data.password_confirmation !== '';

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (changingPassword) {
            form.transform((data) => data);
            form.put(SecurityController.update.form().action);
            return;
        }

        form.transform(({ current_password }) => ({
            password: current_password,
        }));
        form.post(store.form().action);
    }

    return (
        <>
            <Head title="Confirm password" />

            <div className="space-y-6">
                <Heading
                    title="Confirm password"
                    description="Enter your current password to continue. Add a new password and confirmation to update it now."
                />

                <PasskeyVerify
                    routes={{
                        options: confirmOptions(),
                        submit: confirmStore(),
                    }}
                    label="Confirm with passkey"
                    loadingLabel="Confirming..."
                    separator="Or confirm with password"
                />
                <form onSubmit={submit} className="space-y-6">
                    <div className="grid gap-2">
                        <Label htmlFor="current_password">
                            Current password
                        </Label>
                        <PasswordInput
                            id="current_password"
                            name="current_password"
                            value={form.data.current_password}
                            onChange={(event) =>
                                form.setData(
                                    'current_password',
                                    event.target.value,
                                )
                            }
                            placeholder="Current password"
                            autoComplete="current-password"
                            autoFocus
                            revealOnHold
                        />
                        <InputError
                            message={
                                form.errors.current_password ??
                                (!changingPassword
                                    ? form.errors.password
                                    : undefined)
                            }
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password">New password</Label>
                        <PasswordInput
                            id="password"
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            placeholder="New password"
                            autoComplete="new-password"
                            revealOnHold
                        />
                        <InputError
                            message={
                                changingPassword
                                    ? form.errors.password
                                    : undefined
                            }
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">
                            Confirm new password
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    'password_confirmation',
                                    event.target.value,
                                )
                            }
                            placeholder="Confirm new password"
                            autoComplete="new-password"
                            revealOnHold
                        />
                        <InputError
                            message={form.errors.password_confirmation}
                        />
                    </div>

                    <div className="flex items-center">
                        <Button
                            className="w-full"
                            disabled={form.processing}
                            data-test="confirm-password-button"
                        >
                            {form.processing && <Spinner />}
                            {changingPassword
                                ? 'Update password'
                                : 'Confirm password'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

ConfirmPassword.layout = {
    title: 'Confirm password',
    description:
        'This is a secure area of the application. Please confirm your password before continuing.',
};
