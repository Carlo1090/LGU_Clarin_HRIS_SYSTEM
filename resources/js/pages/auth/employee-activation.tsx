import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/auth-layout';
import { Head, useForm } from '@inertiajs/react';

export default function EmployeeActivation() {
    const form = useForm({
        employee_number: '',
        activation_code: '',
        password: '',
        password_confirmation: '',
    });

    return (
        <AuthLayout
            title="Activate employee account"
            description="Use the one-time code provided by HR to set up your employee sign-in."
        >
            <Head title="Activate employee account" />
            <form
                className="space-y-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/activate', {
                        onSuccess: () =>
                            form.reset(
                                'activation_code',
                                'password',
                                'password_confirmation',
                            ),
                    });
                }}
            >
                <div className="grid gap-2">
                    <Label htmlFor="employee_number">Employee number</Label>
                    <Input
                        id="employee_number"
                        placeholder="Enter your employee number"
                        autoComplete="username"
                        autoFocus
                        required
                        value={form.data.employee_number}
                        onChange={(event) =>
                            form.setData('employee_number', event.target.value)
                        }
                        aria-invalid={Boolean(form.errors.employee_number)}
                        aria-describedby={
                            form.errors.employee_number
                                ? 'employee-number-error'
                                : undefined
                        }
                    />
                    <InputError
                        id="employee-number-error"
                        message={form.errors.employee_number}
                        role="alert"
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="activation_code">Activation code</Label>
                    <Input
                        id="activation_code"
                        placeholder="e.g. ABCD-1234"
                        autoComplete="one-time-code"
                        autoCapitalize="characters"
                        spellCheck={false}
                        required
                        value={form.data.activation_code}
                        onChange={(event) =>
                            form.setData('activation_code', event.target.value)
                        }
                        aria-invalid={Boolean(form.errors.activation_code)}
                        aria-describedby={
                            form.errors.activation_code
                                ? 'activation-code-error'
                                : undefined
                        }
                    />
                    <InputError
                        id="activation-code-error"
                        message={form.errors.activation_code}
                        role="alert"
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="password">New passphrase</Label>
                    <PasswordInput
                        id="password"
                        autoComplete="new-password"
                        minLength={12}
                        maxLength={72}
                        required
                        placeholder="Create a passphrase"
                        value={form.data.password}
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                        aria-invalid={Boolean(form.errors.password)}
                        aria-describedby={
                            form.errors.password
                                ? 'password-error'
                                : 'password-hint'
                        }
                    />
                    <p
                        id="password-hint"
                        className="text-xs leading-5 text-muted-foreground"
                    >
                        Use 12 to 72 characters. You can show the passphrase to
                        check it before submitting.
                    </p>
                    <InputError
                        id="password-error"
                        message={form.errors.password}
                        role="alert"
                    />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="password_confirmation">
                        Confirm passphrase
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        autoComplete="new-password"
                        required
                        placeholder="Re-enter your passphrase"
                        value={form.data.password_confirmation}
                        onChange={(event) =>
                            form.setData(
                                'password_confirmation',
                                event.target.value,
                            )
                        }
                        aria-invalid={Boolean(
                            form.errors.password_confirmation,
                        )}
                        aria-describedby={
                            form.errors.password_confirmation
                                ? 'password-confirmation-error'
                                : undefined
                        }
                    />
                    <InputError
                        id="password-confirmation-error"
                        message={form.errors.password_confirmation}
                        role="alert"
                    />
                </div>
                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing}
                    aria-busy={form.processing}
                    data-test="activate-account-button"
                >
                    {form.processing ? <Spinner /> : null}
                    {form.processing
                        ? 'Activating account...'
                        : 'Activate account'}
                </Button>
            </form>
        </AuthLayout>
    );
}
