import WorkScheduleDialog from '@/components/work-schedule-dialog';

export default function AttendanceScheduleBanner({
    employeeId,
    name,
}: {
    employeeId?: number | null;
    name: string;
}) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-md border bg-muted/50 p-3 text-sm print:hidden">
            <p>No schedule assigned. Lateness can't be calculated.</p>
            {employeeId != null && (
                <WorkScheduleDialog
                    id={employeeId}
                    name={name}
                    override
                    triggerLabel="Assign schedule"
                />
            )}
        </div>
    );
}
