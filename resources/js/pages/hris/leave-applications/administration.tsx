import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    LeaveBalanceCards,
    type Balances,
} from '@/components/leave-request-form';
import WorkspaceHeader from '@/components/workspace-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import RecordPagination, {
    type RecordPageLink,
} from '@/components/record-pagination';

type Holiday = { id: number; date: string; name: string };

export default function LeaveAdministration({
    holidays,
    employees,
    employee,
    balances,
}: {
    holidays: { data: Holiday[]; links: RecordPageLink[] };
    employees: {
        id: number;
        first_name: string;
        last_name: string;
        employee_number: string;
    }[];
    employee: number | null;
    balances: Balances | null;
}) {
    const holiday = useForm({ id: null as number | null, date: '', name: '' });
    const adjustment = useForm({
        employee_id: employee ? String(employee) : '',
        source: 'vacation',
        days: '',
        reason: '',
    });
    const base = '/hris/leave-administration';

    return (
        <div className="workspace-page">
            <Head title="Leave administration" />
            <WorkspaceHeader
                title="Leave administration"
                description="Manage the shared work calendar and employee leave credits."
            >
                <Button asChild variant="secondary">
                    <Link href="/hris/leave-applications">
                        Leave applications
                    </Link>
                </Button>
            </WorkspaceHeader>
            <div className="grid items-start gap-4 lg:grid-cols-2">
                <section className="workspace-panel space-y-4 p-5">
                    <h2 className="text-lg font-semibold">Holidays</h2>
                    <form
                        className="space-y-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            holiday.post(base + '/holidays', {
                                preserveScroll: true,
                                onSuccess: () => holiday.reset(),
                            });
                        }}
                    >
                        <label className="grid gap-1 text-sm">
                            Holiday date
                            <Input
                                required
                                type="date"
                                value={holiday.data.date}
                                onChange={(event) =>
                                    holiday.setData('date', event.target.value)
                                }
                            />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Holiday name
                            <Input
                                required
                                maxLength={255}
                                value={holiday.data.name}
                                onChange={(event) =>
                                    holiday.setData('name', event.target.value)
                                }
                            />
                        </label>
                        <Button disabled={holiday.processing}>
                            Save holiday
                        </Button>
                        {holiday.data.id !== null && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => {
                                    holiday.reset();
                                    holiday.clearErrors();
                                }}
                            >
                                Cancel edit
                            </Button>
                        )}
                        {Object.values(holiday.errors).map((error) => (
                            <p
                                key={error}
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {error}
                            </p>
                        ))}
                    </form>
                    <ul className="divide-y border-y">
                        {holidays.data.map((day) => (
                            <li
                                key={day.id}
                                className="flex items-center justify-between gap-2 py-2 text-sm"
                            >
                                <span>
                                    {day.date} · {day.name}
                                </span>
                                <div className="flex gap-1">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            holiday.setData({
                                                id: day.id,
                                                date: day.date,
                                                name: day.name,
                                            })
                                        }
                                    >
                                        Edit
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.delete(
                                                base + '/holidays/' + day.id,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Remove
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                    <RecordPagination links={holidays.links} />
                </section>
                <section className="workspace-panel space-y-4 p-5">
                    <h2 className="text-lg font-semibold">
                        Adjust leave credits
                    </h2>
                    <label className="grid gap-1 text-sm">
                        Employee
                        <select
                            className="rounded-lg border bg-background p-2"
                            aria-label="Employee"
                            value={employee ?? ''}
                            onChange={(event) => {
                                const id = event.target.value;
                                router.get(base, id ? { employee: id } : {}, {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <option value="">Select an employee</option>
                            {employees.map((option) => (
                                <option key={option.id} value={option.id}>
                                    {option.employee_number} —{' '}
                                    {option.last_name}, {option.first_name}
                                </option>
                            ))}
                        </select>
                    </label>
                    {balances && <LeaveBalanceCards balances={balances} />}
                    {employee && (
                        <form
                            className="space-y-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                adjustment.post(base + '/adjustments', {
                                    preserveScroll: true,
                                    onSuccess: () =>
                                        adjustment.reset('days', 'reason'),
                                });
                            }}
                        >
                            <label className="grid gap-1 text-sm">
                                Credit source
                                <select
                                    className="rounded-lg border bg-background p-2"
                                    value={adjustment.data.source}
                                    onChange={(event) =>
                                        adjustment.setData(
                                            'source',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="vacation">Vacation</option>
                                    <option value="sick">Sick</option>
                                </select>
                            </label>
                            <label className="grid gap-1 text-sm">
                                Days to add or subtract
                                <Input
                                    required
                                    type="number"
                                    min="-10000"
                                    max="10000"
                                    step="0.01"
                                    value={adjustment.data.days}
                                    onChange={(event) =>
                                        adjustment.setData(
                                            'days',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <label className="grid gap-1 text-sm">
                                Reason
                                <textarea
                                    className="rounded-lg border bg-background p-2"
                                    required
                                    maxLength={1000}
                                    value={adjustment.data.reason}
                                    onChange={(event) =>
                                        adjustment.setData(
                                            'reason',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <Button disabled={adjustment.processing}>
                                Post adjustment
                            </Button>
                            {Object.values(adjustment.errors).map((error) => (
                                <p
                                    key={error}
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {error}
                                </p>
                            ))}
                        </form>
                    )}
                </section>
            </div>
        </div>
    );
}
