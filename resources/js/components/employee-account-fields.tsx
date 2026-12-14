import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Input } from '@/components/ui/input';

type Field = {
    value: string;
    onChange: (value: string) => void;
    error?: string;
};

export default function EmployeeAccountFields({
    copy,
    email,
    biometric,
    confirmation,
}: {
    copy: Record<string, string>;
    email: Field;
    biometric?: Field;
    confirmation?: Field;
}) {
    return (
        <>
            <div className="grid content-start gap-1 text-sm">
                <label htmlFor="account_email">
                    {copy.employee_email} ({copy.employee_optional})
                </label>
                <Input
                    id="account_email"
                    name="account_email"
                    type="email"
                    autoComplete="off"
                    value={email.value}
                    onChange={(event) => email.onChange(event.target.value)}
                />
                <InputError message={email.error} />
            </div>
            {biometric && (
                <div className="grid content-start gap-1 text-sm">
                    <label htmlFor="biometric_id">
                        {copy.employee_biometric_id} ({copy.employee_optional})
                    </label>
                    <Input
                        id="biometric_id"
                        name="biometric_id"
                        inputMode="numeric"
                        pattern="[0-9]*"
                        autoComplete="off"
                        value={biometric.value}
                        onChange={(event) =>
                            biometric.onChange(event.target.value)
                        }
                    />
                    <InputError message={biometric.error} />
                </div>
            )}
            {confirmation && (
                <div className="grid content-start gap-1 text-sm">
                    <label htmlFor="confirm-employee-password">
                        {copy.employee_confirm_password} (
                        {copy.employee_optional})
                    </label>
                    <PasswordInput
                        id="confirm-employee-password"
                        name="password"
                        autoComplete="new-password"
                        value={confirmation.value}
                        onChange={(event) =>
                            confirmation.onChange(event.target.value)
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        {copy.employee_password_hint}
                    </p>
                    <InputError message={confirmation.error} />
                </div>
            )}
        </>
    );
}
