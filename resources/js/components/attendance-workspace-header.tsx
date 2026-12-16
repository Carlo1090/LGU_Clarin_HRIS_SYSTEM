import { useAttendanceCopy } from '@/components/attendance-workspace-controls';
import WorkspaceHeader from '@/components/workspace-header';
import { Link, usePage } from '@inertiajs/react';

type Props = {
    active: 'records' | 'daily' | 'report' | 'corrections';
    month?: string | null;
    canManage: boolean;
    pendingCount?: number;
};

export function AttendanceWorkspaceTabs({
    active,
    month,
    canManage,
    pendingCount,
}: Props) {
    const { t } = useAttendanceCopy();
    const { canViewAttendanceCorrections } = usePage().props;
    const views = [
        { id: 'records', label: 'overview', href: '/hris/attendance' },
        ...(canViewAttendanceCorrections
            ? [
                  {
                      id: 'corrections',
                      label: 'corrections_ob',
                      href: '/hris/attendance/corrections',
                  },
              ]
            : []),
        ...(canManage
            ? [
                  {
                      id: 'report',
                      label: 'reports',
                      href: '/hris/attendance/monthly-report',
                  },
              ]
            : []),
    ];

    return (
        <nav
            aria-label={t('attendance_views')}
            className="flex flex-wrap gap-x-4 gap-y-1 border-b"
        >
            {views.map(({ id, label, href }) => (
                <Link
                    key={id}
                    href={href}
                    data={month ? { month } : {}}
                    aria-current={active === id ? 'page' : undefined}
                    className="inline-flex items-center gap-2 border-b-2 border-transparent px-2 py-2 text-sm font-medium text-foreground hover:bg-accent focus-visible:outline-2 focus-visible:outline-ring aria-[current=page]:border-primary aria-[current=page]:font-semibold"
                >
                    {t(label)}
                    {id === 'corrections' && pendingCount !== undefined && (
                        <span className="rounded-full bg-secondary px-2 py-0.5 text-xs tabular-nums">
                            {t('pending_count', { count: pendingCount })}
                        </span>
                    )}
                </Link>
            ))}
        </nav>
    );
}

export default function AttendanceWorkspaceHeader(props: Props) {
    const { t } = useAttendanceCopy();
    return (
        <div className="space-y-5">
            <WorkspaceHeader
                title={t('records')}
                description={
                    props.active === 'records'
                        ? t('records_description')
                        : undefined
                }
            />
            <AttendanceWorkspaceTabs {...props} />
        </div>
    );
}
