import { useTableSearch } from '@/components/table-search';
import WorkspaceHeader from '@/components/workspace-header';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import TravelRecordDetails, {
    type TravelRecord,
} from '@/components/travel-record-details';
import LeaveFormPreviewDialog, {
    type LeaveApplicant,
} from '@/components/leave-form-preview-dialog';
import LeaveTravelRequestForm from '@/components/leave-travel-request-form';
import {
    LeaveBalanceCards,
    type Balances,
    type LeaveType,
} from '@/components/leave-request-form';
import LeaveRecordDetails, {
    type LeaveRecord,
} from '@/components/leave-record-details';

type Cell = string | number | null;

type Props = {
    title: string;
    description: string;
    columns: string[];
    records?: {
        data: Cell[][];
        prev_page_url: string | null;
        next_page_url: string | null;
    } | null;
    profile?: Cell[] | null;
    missingEmployee?: boolean;
    leaveTypes?: LeaveType[] | null;
    balances?: Balances | null;
    demo?: boolean;
    travelForms?: Record<number, TravelRecord> | null;
    initialRequestType?: 'leave' | 'travel';
    leaveForms?: Record<number, LeaveRecord>;
    leaveApplicant?: LeaveApplicant | null;
    filingDate?: string | null;
};

export default function PortalPage({
    title,
    description,
    columns,
    records,
    profile,
    missingEmployee,
    leaveTypes,
    leaveApplicant,
    filingDate,
    balances,
    demo,
    leaveForms = {},
    travelForms,
    initialRequestType = 'leave',
}: Props) {
    const [requestType, setRequestType] = useState(initialRequestType);
    const search = useTableSearch(records?.data ?? [], columns, (row) => row);
    return (
        <div className="workspace-page">
            <Head title={title} />
            <WorkspaceHeader title={title} description={description}>
                {leaveTypes && requestType === 'leave' && (
                    <LeaveFormPreviewDialog />
                )}
                {leaveTypes &&
                    requestType === 'travel' &&
                    initialRequestType === 'leave' && (
                        <Link
                            href="/hris/portal/my-travel-requests"
                            className="underline"
                        >
                            My travel requests
                        </Link>
                    )}
            </WorkspaceHeader>

            {leaveTypes && leaveApplicant && filingDate && (
                <section className="workspace-panel p-5">
                    <h2 className="mb-4 text-lg font-semibold">
                        {requestType === 'travel'
                            ? 'New travel request'
                            : 'New leave request'}
                    </h2>
                    <LeaveTravelRequestForm
                        types={leaveTypes}
                        applicant={leaveApplicant}
                        filingDate={filingDate}
                        balances={balances}
                        demo={demo}
                        initialRequestType={initialRequestType}
                        onRequestTypeChange={setRequestType}
                    />
                </section>
            )}
            {!leaveTypes && balances && (
                <LeaveBalanceCards balances={balances} />
            )}
            <section
                aria-label={title}
                className="workspace-panel overflow-hidden"
            >
                {missingEmployee ? (
                    <p className="p-6 text-sm text-muted-foreground">
                        Contact HRMO to link your account to your employee
                        record.
                    </p>
                ) : profile ? (
                    <dl className="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-3">
                        {columns.map((column, index) => (
                            <div key={column}>
                                <dt className="text-sm text-muted-foreground">
                                    {column}
                                </dt>
                                <dd className="mt-1 font-medium">
                                    {profile[index] ?? '—'}
                                </dd>
                            </div>
                        ))}
                    </dl>
                ) : (
                    <>
                        {search.toolbar}
                        <div className="overflow-x-auto">
                            <table
                                aria-label={title}
                                className="w-full text-left text-sm"
                            >
                                <thead className="workspace-table-head">
                                    <tr>
                                        {columns.map((column) => (
                                            <th
                                                key={column}
                                                scope="col"
                                                className="px-5 py-3 font-medium"
                                            >
                                                {column}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {search.rows.map((row, index) => (
                                        <tr
                                            key={index}
                                            className="border-t hover:bg-muted/60"
                                        >
                                            {row.map((value, cell) => (
                                                <td
                                                    key={columns[cell]}
                                                    className="px-5 py-4"
                                                >
                                                    {columns[cell] ===
                                                        'Application' &&
                                                    typeof value === 'number' &&
                                                    travelForms?.[value] ? (
                                                        <TravelRecordDetails
                                                            record={
                                                                travelForms[
                                                                    value
                                                                ]
                                                            }
                                                        />
                                                    ) : columns[cell] ===
                                                          'Application' &&
                                                      typeof value ===
                                                          'number' &&
                                                      leaveForms[value] ? (
                                                        <LeaveRecordDetails
                                                            id={value}
                                                            record={
                                                                leaveForms[
                                                                    value
                                                                ]
                                                            }
                                                            status={String(
                                                                row[3],
                                                            ).replaceAll(
                                                                '_',
                                                                ' ',
                                                            )}
                                                        />
                                                    ) : columns[cell] ===
                                                          'Status' &&
                                                      typeof value ===
                                                          'string' ? (
                                                        value.replaceAll(
                                                            '_',
                                                            ' ',
                                                        )
                                                    ) : (
                                                        (value ?? '—')
                                                    )}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                    {!search.rows.length && (
                                        <tr>
                                            <td
                                                colSpan={columns.length}
                                                className="px-5 py-8 text-center text-muted-foreground"
                                            >
                                                No records found.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        {(records?.prev_page_url || records?.next_page_url) && (
                            <nav
                                aria-label="Record pages"
                                className="flex gap-3 border-t p-4"
                            >
                                {records.prev_page_url && (
                                    <Link
                                        href={records.prev_page_url}
                                        className="rounded-full border px-4 py-2 text-sm hover:bg-muted"
                                    >
                                        Previous
                                    </Link>
                                )}
                                {records.next_page_url && (
                                    <Link
                                        href={records.next_page_url}
                                        className="rounded-full border px-4 py-2 text-sm hover:bg-muted"
                                    >
                                        Next
                                    </Link>
                                )}
                            </nav>
                        )}
                    </>
                )}
            </section>
        </div>
    );
}
