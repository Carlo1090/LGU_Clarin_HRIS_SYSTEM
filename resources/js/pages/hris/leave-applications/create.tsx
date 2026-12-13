import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import LeaveRequestForm, {
    type LeaveType,
} from '@/components/leave-request-form';
import type { LeaveApplicant } from '@/components/leave-form-preview-dialog';
import { Button } from '@/components/ui/button';

type EmployeeOption = LeaveApplicant & { id: number; employeeNumber: string };

export default function CreateLeaveApplication({
    employees,
    leaveTypes,
    filingDate,
    independentReview,
    unlinkedOnly,
    demo,
}: {
    employees: EmployeeOption[];
    leaveTypes: LeaveType[];
    filingDate: string;
    independentReview: boolean;
    unlinkedOnly: boolean;
    demo: boolean;
}) {
    const [id, setId] = useState('');
    const [search, setSearch] = useState('');
    const employeeLabel = (employee: EmployeeOption) =>
        [
            [
                employee.firstName,
                employee.middleName,
                employee.lastName,
                employee.suffix,
            ]
                .filter(Boolean)
                .join(' '),
            employee.position,
            employee.department,
            employee.employeeNumber,
        ]
            .filter(Boolean)
            .join(' — ');
    const matching = employees.filter(
        (employee) =>
            String(employee.id) === id ||
            search
                .toLowerCase()
                .trim()
                .split(/\s+/)
                .every((term) =>
                    employeeLabel(employee).toLowerCase().includes(term),
                ),
    );
    const applicant =
        employees.find((employee) => String(employee.id) === id) ?? null;

    return (
        <>
            <Head title="Create employee leave form" />
            <main className="workspace-leave-form mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-[#142d1c] px-6 py-8 text-white sm:px-9">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                            Create leave form
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm text-white/80">
                            Complete Civil Service Form No. 6 on behalf of an
                            employee.
                        </p>
                    </div>
                    <Button
                        asChild
                        variant="secondary"
                        className="rounded-full"
                    >
                        <Link href="/hris/leave-applications">
                            Back to leave applications
                        </Link>
                    </Button>
                </header>

                <div className="workspace-panel space-y-6 rounded-2xl border bg-card p-5 sm:p-7">
                    <section className="space-y-4">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Applicant information
                            </h2>
                            {unlinkedOnly && (
                                <p className="text-sm text-muted-foreground">
                                    Only employee records without a linked login
                                    account are available.
                                </p>
                            )}
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <label className="grid gap-1 text-sm font-medium">
                                Search employees
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Name, position, or office"
                                    className="w-full rounded-xl border border-input bg-background px-3 py-2"
                                />
                            </label>
                            <label className="grid gap-1 text-sm font-medium">
                                Employee
                                <select
                                    aria-label="Employee"
                                    value={id}
                                    onChange={(event) =>
                                        setId(event.target.value)
                                    }
                                    className="w-full rounded-xl border border-input bg-background px-3 py-2"
                                >
                                    <option value="">
                                        Select an employee…
                                    </option>
                                    {matching.map((employee) => (
                                        <option
                                            key={employee.id}
                                            value={employee.id}
                                        >
                                            {employeeLabel(employee)}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        </div>
                        {matching.length === 0 && (
                            <p
                                role="status"
                                className="text-sm text-muted-foreground"
                            >
                                {employees.length === 0
                                    ? 'No eligible employees are available.'
                                    : 'No employees match your search.'}
                            </p>
                        )}
                    </section>
                    <LeaveRequestForm
                        key={id}
                        applicant={applicant}
                        types={leaveTypes}
                        employeeId={applicant?.id}
                        filingDate={filingDate}
                        onBehalf
                        independentReview={independentReview}
                        demo={demo}
                    />
                </div>
            </main>
        </>
    );
}
