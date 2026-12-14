import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import WorkspaceHeader from '@/components/workspace-header';
import { amount, type Credit } from './index';

const bases: Record<string, string> = {
    monthly: 'Monthly accrual',
    annual: 'Annual entitlement',
    once: 'Once',
    vacation: 'Charged to Vacation',
};

export default function LeaveCreditsShow({
    employee,
    year,
    credits,
    history,
}: {
    employee: {
        id: number;
        name: string;
        regular: boolean;
        soloParent: boolean;
        maternity: boolean;
    };
    year: number;
    credits: Credit[];
    history: {
        data: [string, string, string, string | null, number, number][];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}) {
    const base = '/hris/leave/credits/' + employee.id;
    const eligibility = useForm({
        regular: employee.regular,
        soloParent: employee.soloParent,
        maternity: employee.maternity,
    });
    const [selected, setSelected] = useState<Credit | null>(null);
    const adjustment = useForm({ source: '', days: '', reason: '', year });
    return (
        <div className="workspace-page space-y-4">
            <Head title={'Leave credits · ' + employee.name} />
            <WorkspaceHeader
                title={employee.name}
                description={'Leave credit balances for ' + year}
            >
                <Button asChild variant="outline">
                    <Link href={'/hris/leave/credits?year=' + year}>
                        Leave credits
                    </Link>
                </Button>
            </WorkspaceHeader>
            <form
                className="workspace-panel space-y-3 p-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    eligibility.patch(base + '/eligibility', {
                        preserveScroll: true,
                    });
                }}
            >
                <h2 className="font-semibold">Eligibility</h2>
                <div className="flex flex-wrap gap-4">
                    {(
                        [
                            ['regular', 'Regular employee'],
                            ['soloParent', 'Solo parent (ID on file)'],
                            ['maternity', 'Eligible for maternity leave'],
                        ] as const
                    ).map(([field, label]) => (
                        <label
                            className="flex items-center gap-2 text-sm"
                            key={field}
                        >
                            <input
                                type="checkbox"
                                checked={eligibility.data[field]}
                                onChange={(event) =>
                                    eligibility.setData(
                                        field,
                                        event.target.checked,
                                    )
                                }
                            />
                            {label}
                        </label>
                    ))}
                </div>
                <Button type="submit" disabled={eligibility.processing}>
                    Save eligibility
                </Button>
            </form>
            <section className="workspace-panel space-y-4 p-4">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b">
                                {[
                                    'Leave type',
                                    'Credit basis',
                                    'Entitled',
                                    'Used',
                                    'Held',
                                    'Balance',
                                    'Actions',
                                ].map((label) => (
                                    <th className="p-2" key={label}>
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {credits.map((credit) => (
                                <tr className="border-b" key={credit.code}>
                                    <th scope="row" className="p-2 font-medium">
                                        {credit.label}
                                    </th>
                                    <td className="p-2">
                                        {bases[credit.basis]}
                                    </td>
                                    {[
                                        credit.entitled,
                                        credit.used,
                                        credit.held,
                                        credit.balance,
                                    ].map((value, index) => (
                                        <td key={index} className="p-2">
                                            {credit.eligible
                                                ? amount(value)
                                                : '—'}
                                        </td>
                                    ))}
                                    <td className="p-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            disabled={!credit.eligible}
                                            onClick={() => {
                                                adjustment.clearErrors();
                                                adjustment.setData({
                                                    source: credit.code,
                                                    days: '',
                                                    reason: '',
                                                    year,
                                                });
                                                setSelected(credit);
                                            }}
                                        >
                                            Adjust
                                            <span className="sr-only">
                                                {' '}
                                                {credit.label}
                                            </span>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                {selected && (
                    <form
                        className="space-y-3 rounded-lg border p-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            adjustment.post(base + '/adjustments', {
                                preserveScroll: true,
                                onSuccess: () => setSelected(null),
                            });
                        }}
                    >
                        <h2 className="font-semibold">
                            Adjust {selected.label}
                        </h2>
                        <label className="grid max-w-xs gap-1 text-sm">
                            Credits to add or subtract
                            <Input
                                required
                                type="number"
                                step="0.001"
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
                            <Input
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
                        {Object.values(adjustment.errors).map((error) => (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                                key={error}
                            >
                                {error}
                            </p>
                        ))}
                        <div className="flex gap-2">
                            <Button
                                type="submit"
                                disabled={adjustment.processing}
                            >
                                Post adjustment
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => setSelected(null)}
                            >
                                Cancel
                            </Button>
                        </div>
                    </form>
                )}
            </section>
            <section className="workspace-panel space-y-3 p-4">
                <h2 className="font-semibold">Credit ledger</h2>
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b">
                                {[
                                    'Date',
                                    'Credit type',
                                    'Entry',
                                    'Request',
                                    'Credits',
                                ].map((label) => (
                                    <th className="p-2" key={label}>
                                        {label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {history.data.map(
                                (
                                    [date, type, entry, request, units],
                                    index,
                                ) => (
                                    <tr className="border-b" key={index}>
                                        {[
                                            date,
                                            type.replaceAll('_', ' '),
                                            entry,
                                            request ?? '—',
                                            amount(units),
                                        ].map((value, column) => (
                                            <td className="p-2" key={column}>
                                                {value}
                                            </td>
                                        ))}
                                    </tr>
                                ),
                            )}
                            {history.data.length === 0 && (
                                <tr>
                                    <td className="p-2" colSpan={5}>
                                        No ledger entries yet.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <div className="flex gap-2">
                    {history.prev_page_url && (
                        <Button asChild size="sm" variant="outline">
                            <Link href={history.prev_page_url}>Previous</Link>
                        </Button>
                    )}
                    {history.next_page_url && (
                        <Button asChild size="sm" variant="outline">
                            <Link href={history.next_page_url}>Next</Link>
                        </Button>
                    )}
                </div>
            </section>
        </div>
    );
}
