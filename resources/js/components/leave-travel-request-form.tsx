import { useState, type ComponentProps, type ReactNode } from 'react';
import LeaveRequestForm from '@/components/leave-request-form';
import TravelRequestForm from '@/components/travel-request-form';

export default function LeaveTravelRequestForm({
    leaveAllowed = true,
    travelAllowed = false,
    travelApplicant,
    employeePicker,
    initialRequestType = 'leave',
    onRequestTypeChange,
    ...props
}: ComponentProps<typeof LeaveRequestForm> & {
    leaveAllowed?: boolean;
    travelAllowed?: boolean;
    travelApplicant?: ComponentProps<typeof LeaveRequestForm>['applicant'];
    travelEmployeeId?: number;
    employeePicker?: ReactNode;
    initialRequestType?: 'leave' | 'travel';
    onRequestTypeChange?: (type: 'leave' | 'travel') => void;
}) {
    const [type, setType] = useState(initialRequestType);
    const { travelEmployeeId, ...leaveProps } = props;

    return (
        <div className="space-y-5">
            {travelAllowed && (
                <label className="grid max-w-xs gap-1 text-sm font-medium">
                    Request type
                    <select
                        aria-label="Request type"
                        className="rounded-xl border border-input bg-background px-3 py-2"
                        value={type}
                        onChange={(event) => {
                            const next =
                                event.target.value === 'travel'
                                    ? 'travel'
                                    : 'leave';
                            setType(next);
                            onRequestTypeChange?.(next);
                        }}
                    >
                        <option value="leave">Leave</option>
                        <option value="travel">Travel</option>
                    </select>
                </label>
            )}
            {employeePicker}
            <div hidden={type !== 'leave'}>
                {leaveAllowed ? (
                    <LeaveRequestForm
                        key={leaveProps.employeeId}
                        {...leaveProps}
                    />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Select Travel to file a travel request on behalf of an
                        employee.
                    </p>
                )}
            </div>
            {travelAllowed && (
                <div hidden={type !== 'travel'}>
                    <TravelRequestForm
                        key={travelEmployeeId}
                        applicant={travelApplicant ?? null}
                        employeeId={travelEmployeeId}
                    />
                </div>
            )}
        </div>
    );
}
