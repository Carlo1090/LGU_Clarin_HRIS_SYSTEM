import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type Labels = Record<
    'title' | 'current' | 'password' | 'confirm' | 'submit',
    string
>;

export default function ChangeTemporaryPassword({
    labels,
    logoutLabel,
}: {
    labels: Labels;
    logoutLabel: string;
}) {
    const fields = [
        {
            name: 'current_password',
            label: labels.current,
            autoComplete: 'current-password',
        },
        {
            name: 'password',
            label: labels.password,
            autoComplete: 'new-password',
        },
        {
            name: 'password_confirmation',
            label: labels.confirm,
            autoComplete: 'new-password',
        },
    ] as const;

    return (
        <main className="mx-auto max-w-md space-y-6 px-6 py-12">
            <Head title={labels.title} />
            <h1 className="text-xl font-semibold">{labels.title}</h1>
            <Form
                action="/change-password"
                method="post"
                resetOnError
                className="space-y-4"
            >
                {({ errors, processing }) => (
                    <>
                        {fields.map(({ name, label, autoComplete }) => (
                            <div key={name} className="grid gap-2">
                                <Label htmlFor={name}>{label}</Label>
                                <PasswordInput
                                    id={name}
                                    name={name}
                                    autoComplete={autoComplete}
                                    required
                                />
                                <InputError message={errors[name]} />
                            </div>
                        ))}
                        <Button disabled={processing}>{labels.submit}</Button>
                    </>
                )}
            </Form>
            <Form action="/logout" method="post">
                <Button variant="outline">{logoutLabel}</Button>
            </Form>
        </main>
    );
}
