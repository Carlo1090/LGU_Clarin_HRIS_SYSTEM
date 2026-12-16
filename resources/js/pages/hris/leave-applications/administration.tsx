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
type DayType = { code: string; label: string; credit_value: number | string };
type Entitlement = {
    code: string;
    label: string;
    entitlement: number | string;
};
type Workweek = {
    weekdays: number[];
    hours: number;
    charge_late: boolean;
    low_vacation: number;
    max_dates_per_application: number;
};

function CreditSetting({
    code,
    label,
    value,
    field,
}: {
    code: string;
    label: string;
    value: number | string;
    field: 'credit_value' | 'entitlement';
}) {
    const form = useForm({
        credit_value: String(value),
        entitlement: String(value),
    });
    const isDayType = field === 'credit_value';

    return (
        <form
            className="flex flex-wrap items-end gap-2"
            onSubmit={(event) => {
                event.preventDefault();
                form.patch(
                    '/hris/leave-administration/' +
                        (isDayType ? 'day-types/' : 'entitlements/') +
                        code,
                    { preserveScroll: true },
                );
            }}
        >
            <label className="grid flex-1 gap-1 text-sm">
                {label}
                <Input
                    type="number"
                    min={isDayType ? '0.001' : '0'}
                    max={isDayType ? '999.999' : '9999.999'}
                    step="0.001"
                    required
                    value={form.data[field]}
                    onChange={(event) =>
                        form.setData(field, event.target.value)
                    }
                />
            </label>
            <Button disabled={form.processing}>Save</Button>
            {form.errors[field] && (
                <p role="alert" className="w-full text-sm text-destructive">
                    {form.errors[field]}
                </p>
            )}
        </form>
    );
}

export default function LeaveAdministration({
    holidays,
    employees,
    employee,
    balances,
    dayTypes,
    workweek,
    entitlements,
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
    dayTypes: DayType[];
    workweek: Workweek;
    entitlements: Entitlement[];
}) {
    const holiday = useForm({ id: null as number | null, date: '', name: '' });
    const adjustment = useForm({
        employee_id: employee ? String(employee) : '',
        source: 'vacation',
        days: '',
        reason: '',
    });
    const base = '/hris/leave-administration';
    const week = useForm(workweek);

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
            <section className="workspace-panel grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <h2 className="text-lg font-semibold sm:col-span-2 lg:col-span-3">
                    Leave day type credits
                </h2>
                {dayTypes.map((dayType) => (
                    <CreditSetting
                        key={dayType.code}
                        code={dayType.code}
                        label={dayType.label}
                        value={dayType.credit_value}
                        field="credit_value"
                    />
                ))}
            </section>
            <section className="workspace-panel grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <h2 className="text-lg font-semibold sm:col-span-2 lg:col-span-3">
                    Leave credit entitlements
                </h2>
                {entitlements.map((item) => (
                    <CreditSetting
                        key={item.code}
                        code={item.code}
                        label={item.label}
                        value={item.entitlement}
                        field="entitlement"
                    />
                ))}
            </section>
            <form
                className="workspace-panel space-y-4 p-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    week.patch(base + '/workweek', { preserveScroll: true });
                }}
            >
                <h2 className="text-lg font-semibold">Workweek settings</h2>
                <fieldset className="flex flex-wrap gap-3">
                    <legend className="mb-2 text-sm font-medium">
                        Working weekdays
                    </legend>
                    {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(
                        (day, index) => (
                            <label
                                key={day}
                                className="flex items-center gap-1 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    checked={week.data.weekdays.includes(
                                        index + 1,
                                    )}
                                    onChange={(event) =>
                                        week.setData(
                                            'weekdays',
                                            event.target.checked
                                                ? [
                                                      ...week.data.weekdays,
                                                      index + 1,
                                                  ]
                                                : week.data.weekdays.filter(
                                                      (value) =>
                                                          value !== index + 1,
                                                  ),
                                        )
                                    }
                                />
                                {day}
                            </label>
                        ),
                    )}
                </fieldset>
                <label className="grid max-w-xs gap-1 text-sm">
                    Hours per workday
                    <Input
                        type="number"
                        min={1}
                        max={24}
                        step={0.01}
                        required
                        value={week.data.hours}
                        onChange={(event) =>
                            week.setData('hours', Number(event.target.value))
                        }
                    />
                </label>
                {week.data.hours !== 8 && (
                    <p className="text-sm text-amber-500">
                        CSC conversion tables assume an 8-hour workday. The
                        configured hours will be used to convert late and
                        undertime.
                    </p>
                )}
                <label className="grid max-w-xs gap-1 text-sm">
                    Low Vacation balance threshold
                    <Input
                        type="number"
                        min={0}
                        max={999.999}
                        step={0.001}
                        required
                        value={week.data.low_vacation}
                        onChange={(event) =>
                            week.setData(
                                'low_vacation',
                                Number(event.target.value),
                            )
                        }
                    />
                </label>
                <label className="grid max-w-xs gap-1 text-sm">
                    Maximum dates per application
                    <Input
                        type="number"
                        min={1}
                        max={366}
                        step={1}
                        required
                        value={week.data.max_dates_per_application}
                        onChange={(event) =>
                            week.setData(
                                'max_dates_per_application',
                                Number(event.target.value),
                            )
                        }
                    />
                </label>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={week.data.charge_late}
                        onChange={(event) =>
                            week.setData('charge_late', event.target.checked)
                        }
                    />
                    Charge late and undertime to Vacation credits
                </label>
                {Object.values(week.errors).map((error) => (
                    <p
                        key={error}
                        role="alert"
                        className="text-sm text-destructive"
                    >
                        {error}
                    </p>
                ))}
                <Button disabled={week.processing}>Save workweek</Button>
            </form>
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
