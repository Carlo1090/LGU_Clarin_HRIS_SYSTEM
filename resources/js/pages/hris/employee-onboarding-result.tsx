import { downloadEmployeeImportErrors } from '@/lib/employee-import-errors';
import { Button } from '@/components/ui/button';
import WorkspaceHeader from '@/components/workspace-header';
import { Head, Link, usePage } from '@inertiajs/react';

type Slip = {
    employee_number: string;
    name: string;
    department: string;
    temporary_password: string;
    expires_at: string;
};

type RejectedRow = { row: number; errors: string[] };

export default function EmployeeOnboardingResult({
    imported,
    reissued = false,
    created,
    rejected,
}: {
    imported: boolean;
    reissued?: boolean;
    created: number;
    rejected: RejectedRow[];
}) {
    const {
        props: { onboardingCopy: copy },
        flash,
    } = usePage<{ onboardingCopy: Record<string, string> }>();
    const slips = (flash.temporaryPasswordSlips ?? []) as Slip[];
    const title = imported
        ? 'Employee import complete'
        : reissued
          ? copy.password_reset
          : 'Employee account created';
    return (
        <main className="workspace-page max-w-5xl">
            <Head title={title} />
            <div className="print:hidden">
                <WorkspaceHeader title={title}>
                    <Button asChild variant="outline">
                        <Link
                            href={
                                imported
                                    ? '/hris/employees/import'
                                    : '/hris/employees'
                            }
                        >
                            {imported
                                ? 'Back to bulk import'
                                : 'Back to Employees'}
                        </Link>
                    </Button>
                </WorkspaceHeader>
                {!reissued && (
                    <p className="my-4 text-sm">
                        {created} pending account(s) created. {rejected.length}{' '}
                        row(s) held back.
                    </p>
                )}
                {rejected.length > 0 && (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => downloadEmployeeImportErrors(rejected)}
                    >
                        Download errors
                    </Button>
                )}
                {slips.length > 0 && (
                    <Button type="button" onClick={() => window.print()}>
                        {copy.print_password_slips}
                    </Button>
                )}
            </div>
            {slips.length > 0 && (
                <section data-password-slip-sheet className="space-y-4">
                    <p className="text-sm print:hidden">
                        {copy.distribute_passwords}
                    </p>
                    {slips.map((slip) => (
                        <article
                            key={slip.employee_number}
                            className="break-inside-avoid rounded-lg border p-4"
                        >
                            <h2 className="font-semibold">{slip.name}</h2>
                            <p>{slip.department}</p>
                            <p>
                                {copy.employee_number} {slip.employee_number}
                            </p>
                            <p className="font-mono text-lg">
                                {copy.temporary_password}{' '}
                                {slip.temporary_password}
                            </p>
                            <p>
                                {copy.expires} {slip.expires_at}
                            </p>
                        </article>
                    ))}
                    <section className="mt-6 break-inside-avoid">
                        <h2 className="font-semibold">HR distribution copy</h2>
                        <table className="mt-2 w-full border-collapse text-left text-sm">
                            <thead>
                                <tr>
                                    <th>Employee Number</th>
                                    <th>Name</th>
                                    <th>Signature</th>
                                </tr>
                            </thead>
                            <tbody>
                                {slips.map((slip) => (
                                    <tr
                                        key={slip.employee_number}
                                        className="border-b"
                                    >
                                        <td className="py-2">
                                            {slip.employee_number}
                                        </td>
                                        <td>{slip.name}</td>
                                        <td>________________</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </section>
                </section>
            )}
        </main>
    );
}
