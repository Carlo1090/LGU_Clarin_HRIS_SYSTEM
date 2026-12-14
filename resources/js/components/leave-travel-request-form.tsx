import { useState, type ComponentProps, type ReactNode } from 'react';
import LeaveRequestForm from '@/components/leave-request-form';
import TravelRequestForm from '@/components/travel-request-form';

export default function LeaveTravelRequestForm({
    leaveAllowed = true,
    employeePicker,
    initialRequestType = 'leave',
    onRequestTypeChange,
    ...props
}: ComponentProps<typeof LeaveRequestForm> & {
    leaveAllowed?: boolean;
    employeePicker?: ReactNode;
    initialRequestType?: 'leave' | 'travel';
    onRequestTypeChange?: (type: 'leave' | 'travel') => void;
}) {
    const [type, setType] = useState(initialRequestType);

    return (
        <div className="space-y-5">
            <label className="grid max-w-xs gap-1 text-sm font-medium">
                Request type
                <select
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
            {employeePicker}
            <div hidden={type !== 'leave'}>
                {leaveAllowed ? (
                    <LeaveRequestForm key={props.employeeId} {...props} />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        Select Travel to file a travel request on behalf of an
                        employee.
                    </p>
                )}
            </div>
            <div hidden={type !== 'travel'}>
                <TravelRequestForm
                    key={props.employeeId}
                    applicant={props.applicant}
                    employeeId={props.employeeId}
                    onBehalf={props.onBehalf ?? false}
                    independentReview={props.independentReview ?? false}
                />
            </div>
        </div>
    );
}
