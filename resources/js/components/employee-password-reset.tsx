import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function EmployeePasswordReset({
    employeeId,
}: {
    employeeId: number;
}) {
    const { onboardingCopy: copy } = usePage<{
        onboardingCopy: Record<string, string>;
    }>().props;
    const [open, setOpen] = useState(false);
    const form = useForm({ password: '', reason: '' });

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                if (!next) form.reset();
            }}
        >
            <DialogTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    {copy.reset_password}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{copy.reset_employee_password}</DialogTitle>
                    <DialogDescription>
                        Confirm the employee’s identity in person before issuing
                        a temporary password.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(
                            `/hris/employees/${employeeId}/reset-password`,
                            {
                                onFinish: () => form.reset('password'),
                                onSuccess: () => setOpen(false),
                            },
                        );
                    }}
                >
                    <label className="block space-y-1 text-sm">
                        <span>{copy.confirm_current_password}</span>
                        <Input
                            type="password"
                            autoComplete="current-password"
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                        />
                    </label>
                    <InputError message={form.errors.password} />
                    <label className="block space-y-1 text-sm">
                        <span>{copy.reset_reason}</span>
                        <Input
                            required
                            maxLength={1000}
                            value={form.data.reason}
                            onChange={(event) =>
                                form.setData('reason', event.target.value)
                            }
                        />
                    </label>
                    <InputError message={form.errors.reason} />
                    <Button type="submit" disabled={form.processing}>
                        {copy.reset_password}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
