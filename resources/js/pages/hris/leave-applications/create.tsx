import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { LeaveType } from '@/components/leave-request-form';
import LeaveTravelRequestForm from '@/components/leave-travel-request-form';
import type { LeaveApplicant } from '@/components/leave-form-preview-dialog';
import { Button } from '@/components/ui/button';

type EmployeeOption = LeaveApplicant & { id: number; employeeNumber: string };

export default function CreateLeaveApplication({
    employees,
    travelEmployees = [],
    travelAllowed = false,
    leaveTypes,
    filingDate,
    independentReview,
    unlinkedOnly,
    demo,
    leaveAllowed = true,
    initialRequestType = 'leave',
}: {
    employees: EmployeeOption[];
    travelEmployees?: EmployeeOption[];
    travelAllowed?: boolean;
    leaveTypes: LeaveType[];
    filingDate: string;
    independentReview: boolean;
    unlinkedOnly: boolean;
    demo: boolean;
    leaveAllowed?: boolean;
    initialRequestType?: 'leave' | 'travel';
}) {
    const [id, setId] = useState('');
    const [travelId, setTravelId] = useState('');
    const [travelSearch, setTravelSearch] = useState('');
    const [requestType, setRequestType] = useState(initialRequestType);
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
    const applicant =
        employees.find((employee) => String(employee.id) === id) ?? null;
    const travelApplicant =
        travelEmployees.find((employee) => String(employee.id) === travelId) ??
        null;
    const visibleEmployees =
        requestType === 'travel'
            ? travelEmployees.filter(
                  (employee) =>
                      employee.id === travelApplicant?.id ||
                      employeeLabel(employee)
                          .toLowerCase()
                          .includes(travelSearch.trim().toLowerCase()),
              )
            : employees;

    return (
        <>
            <Head
                title={
                    requestType === 'travel'
                        ? 'Create travel request'
                        : 'Create employee leave form'
                }
            />
            <main className="workspace-leave-form mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
                <header className="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-[#142d1c] px-6 py-8 text-white sm:px-9">
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                            {requestType === 'travel'
                                ? 'Create travel request'
                                : 'Create leave form'}
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm text-white/80">
                            {requestType === 'travel'
                                ? 'File a travel request on behalf of an employee. The request is approved on filing.'
                                : 'Complete Civil Service Form No. 6 on behalf of an employee.'}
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
                    <LeaveTravelRequestForm
                        leaveAllowed={leaveAllowed}
                        travelAllowed={travelAllowed}
                        travelApplicant={travelApplicant}
                        travelEmployeeId={travelApplicant?.id}
                        initialRequestType={initialRequestType}
                        onRequestTypeChange={setRequestType}
                        employeePicker={
                            <section className="space-y-4">
                                <div>
                                    <h2 className="text-lg font-semibold">
                                        Applicant information
                                    </h2>
                                    {unlinkedOnly &&
                                        requestType === 'leave' && (
                                            <p className="text-sm text-muted-foreground">
                                                Only employee records without a
                                                linked login account are
                                                available.
                                            </p>
                                        )}
                                </div>
                                {requestType === 'travel' && (
                                    <label className="grid gap-1 text-sm font-medium">
                                        Search employees
                                        <input
                                            className="rounded-xl border border-input bg-background px-3 py-2"
                                            value={travelSearch}
                                            onChange={(event) =>
                                                setTravelSearch(
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="Name, position, or office"
                                        />
                                    </label>
                                )}
                                <label className="grid gap-1 text-sm font-medium">
                                    Employee
                                    <select
                                        aria-label="Employee"
                                        value={
                                            requestType === 'travel'
                                                ? travelId
                                                : id
                                        }
                                        onChange={(event) =>
                                            (requestType === 'travel'
                                                ? setTravelId
                                                : setId)(event.target.value)
                                        }
                                        className="w-full rounded-xl border border-input bg-background px-3 py-2"
                                    >
                                        <option value="">
                                            Select an employee…
                                        </option>
                                        {visibleEmployees.map((employee) => (
                                            <option
                                                key={employee.id}
                                                value={employee.id}
                                            >
                                                {employeeLabel(employee)}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                {visibleEmployees.length === 0 && (
                                    <p
                                        role="status"
                                        className="text-sm text-muted-foreground"
                                    >
                                        No eligible employees are available.
                                    </p>
                                )}
                            </section>
                        }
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
