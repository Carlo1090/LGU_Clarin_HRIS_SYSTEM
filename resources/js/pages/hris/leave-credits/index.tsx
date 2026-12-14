import { Head, Link, useForm } from '@inertiajs/react';
import RecordPagination, {
    type RecordPageLink,
} from '@/components/record-pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import WorkspaceHeader from '@/components/workspace-header';

export type Credit = {
    code: string;
    label: string;
    basis: string;
    eligible: boolean;
    entitled: number;
    used: number;
    held: number;
    balance: number;
};

const labels = [
    'Vacation',
    'Sick',
    'Wellness',
    'Special Privilege',
    'Solo Parent',
    'Maternity',
    'Mandatory / Forced',
];
const base = '/hris/leave/credits';
export const amount = (value: number) =>
    value.toLocaleString('en-US', { maximumFractionDigits: 3 });

export default function LeaveCreditsIndex({
    employees,
    offices,
    filters,
    threshold,
    regularCount,
    lowCount,
    accruedCount,
    accrualMonth,
    pendingAdjustments,
}: {
    employees: {
        data: {
            id: number;
            name: string;
            position: string | null;
            office: string | null;
            credits: Credit[];
        }[];
        links: RecordPageLink[];
    };
    offices: { id: number; name: string }[];
    filters: { search?: string; office?: number; year: number };
    threshold: number;
    regularCount: number;
    lowCount: number;
    accruedCount: number;
    accrualMonth: string;
    pendingAdjustments: number;
}) {
    const search = useForm({
        search: filters.search ?? '',
        office: String(filters.office ?? ''),
        year: filters.year,
    });
    const accrual = useForm({ month: accrualMonth });
    const tiles = [
        ['Regular employees', regularCount],
        ['Accrued for the current month', accruedCount],
        ['Low vacation balance', lowCount],
        ['Pending adjustments', pendingAdjustments],
    ] as const;
    return (
        <div className="workspace-page space-y-4">
            <Head title="Leave credits" />
            <WorkspaceHeader
                title="Leave credits"
                description="View credit balances and annual entitlements for regular employees."
            />
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                {tiles.map(([label, count]) => (
                    <section key={label} className="workspace-panel p-4">
                        <h2 className="text-sm">{label}</h2>
                        <p className="mt-2 text-2xl font-semibold">{count}</p>
                    </section>
                ))}
            </div>
            <section className="workspace-panel space-y-4 p-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            search.get(base, { preserveState: true });
                        }}
                    >
                        <label className="grid gap-1 text-sm">
                            Search
                            <Input
                                value={search.data.search}
                                placeholder="Name or position"
                                onChange={(event) =>
                                    search.setData('search', event.target.value)
                                }
                            />
                        </label>
                        <label className="grid gap-1 text-sm">
                            Office
                            <select
                                className="min-h-9 rounded-md border bg-background px-3"
                                value={search.data.office}
                                onChange={(event) =>
                                    search.setData('office', event.target.value)
                                }
                            >
                                <option value="">All offices</option>
                                {offices.map(({ id, name }) => (
                                    <option key={id} value={id}>
                                        {name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="grid gap-1 text-sm">
                            Year
                            <Input
                                className="w-24"
                                required
                                type="number"
                                min={1900}
                                max={9999}
                                value={search.data.year}
                                onChange={(event) =>
                                    search.setData(
                                        'year',
                                        Number(event.target.value),
                                    )
                                }
                            />
                        </label>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={search.processing}
                        >
                            Apply filters
                        </Button>
                    </form>
                    <form
                        className="flex flex-wrap items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            accrual.post(base + '/accrual', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <label className="grid gap-1 text-sm">
                            Accrual month
                            <Input
                                type="month"
                                required
                                value={accrual.data.month}
                                onChange={(event) =>
                                    accrual.setData('month', event.target.value)
                                }
                            />
                        </label>
                        <Button type="submit" disabled={accrual.processing}>
                            Run monthly accrual
                        </Button>
                        {accrual.errors.month && (
                            <p
                                role="alert"
                                className="w-full text-sm text-destructive"
                            >
                                {accrual.errors.month}
                            </p>
                        )}
                    </form>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b">
                                <th className="p-2">Employee</th>
                                {labels.map((label) => (
                                    <th className="p-2" key={label}>
                                        {label}
                                    </th>
                                ))}
                                <th className="p-2">
                                    <span className="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {employees.data.map((employee) => (
                                <tr className="border-b" key={employee.id}>
                                    <th scope="row" className="p-2 font-medium">
                                        {employee.name}
                                        <span className="block font-normal text-muted-foreground">
                                            {[
                                                employee.position,
                                                employee.office,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </th>
                                    {employee.credits.map((credit) => (
                                        <td
                                            key={credit.code}
                                            className="p-2 whitespace-nowrap"
                                        >
                                            {!credit.eligible ? (
                                                '—'
                                            ) : credit.basis === 'monthly' ? (
                                                <span
                                                    className={
                                                        credit.code ===
                                                            'vacation' &&
                                                        credit.balance <=
                                                            threshold
                                                            ? 'rounded bg-amber-300/20 px-2 py-1 text-amber-600 dark:text-amber-300'
                                                            : undefined
                                                    }
                                                >
                                                    {amount(credit.balance)}
                                                </span>
                                            ) : (
                                                amount(credit.balance) +
                                                ' / ' +
                                                amount(credit.entitled)
                                            )}
                                        </td>
                                    ))}
                                    <td className="p-2">
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Link
                                                href={
                                                    base +
                                                    '/' +
                                                    employee.id +
                                                    '?year=' +
                                                    filters.year
                                                }
                                                aria-label={
                                                    'Open credits for ' +
                                                    employee.name
                                                }
                                            >
                                                Open
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                            {employees.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={9}
                                        className="p-4 text-muted-foreground"
                                    >
                                        No regular employees match these
                                        filters.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <RecordPagination links={employees.links} />
            </section>
        </div>
    );
}
