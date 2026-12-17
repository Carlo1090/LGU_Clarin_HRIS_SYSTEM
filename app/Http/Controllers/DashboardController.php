<?php

namespace App\Http\Controllers;

use App\Leave\LeaveDayTypes;
use App\Leave\LeaveLedger;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\Payslip;
use App\Models\User;
use App\Models\Vacancy;
use App\Support\DashboardInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardInsights $insights): Response
    {
        $validated = $request->validate(['months' => ['sometimes', 'integer', 'in:3,6,12']]);
        $months = (int) ($validated['months'] ?? 6);
        $user = $request->user();
        $role = $user->role?->name;
        $employee = $user->employee;
        if ($employee && (int) $employee->user_id !== $user->id) {
            $employee = null;
        }
        $pendingLeave = LeaveApplication::query()->whereIn('status', LeaveApplication::PENDING_STATUSES);
        $cards = match ($role) {
            'Employee' => [
                $this->card('Attendance this month', $employee ? AttendanceRecord::query()->where('employee_id', $employee->id)->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->count() : 0),
                $this->card('Available leave days', $employee ? array_sum(LeaveLedger::balances($employee->id)) / LeaveDayTypes::UNITS_PER_CREDIT : 0, decimals: 3),
                $this->card('Payslips', $employee ? Payslip::query()->releasedForEmployee($employee->id)->count() : 0),
                $this->card('Pending leave requests', $employee ? $pendingLeave->where('employee_id', $employee->id)->count() : 0),
            ],
            'HR Office' => [
                $this->card('Total employees', Employee::query()->count()),
                $this->card('Incomplete 201 files', Employee::query()->whereDoesntHave('educations')->orWhereDoesntHave('documents')->count()),
                $this->card('Attendance issues', AttendanceRecord::query()->whereIn('status', ['absent', 'late', 'incomplete'])->count()),
                $this->card('Pending leave requests', $pendingLeave->count()),
            ],
            'HRMO Head' => [
                $this->card('Total employees', Employee::query()->count()),
                $this->card('Departments', Department::query()->whereIn('code', array_keys(Department::PLANTILLA_OFFICES))->count()),
                $this->card('Pending leave requests', $pendingLeave->count()),
                $this->card('Open vacancies', Vacancy::query()->where('status', 'open')->count()),
            ],
            default => [],
        };

        $now = now();
        $announcements = Announcement::query()
            ->visible()
            ->withVisibleAt()
            ->addSelect('ends_at')
            ->addSelect(['author_name' => User::select('name')->whereColumn('users.id', 'announcements.posted_by')->limit(1)])
            ->addSelect(['author_avatar' => User::select('avatar')->whereColumn('users.id', 'announcements.posted_by')->limit(1)])
            ->orderByDesc('visible_at')
            ->orderByDesc('id')
            ->get();

        $canManage = Gate::allows('manage-hris-resource', 'announcements');

        return Inertia::render('dashboard', [
            'scheduledAnnouncements' => $canManage
                ? Announcement::query()->where('audience', 'all')->where('is_published', true)
                    ->where('starts_at', '>', $now)->orderBy('starts_at')->orderBy('id')
                    ->limit(5)->get(['id', 'title', 'starts_at'])
                : [],
            'announcements' => $announcements,
            'canManageAnnouncements' => $canManage,
            'role' => $role ?? 'Unassigned',
            'office' => $employee?->department?->name,
            'cards' => $cards,
            'analytics' => fn () => $insights->for($user, $months),
            'employeeLockouts' => in_array($role, ['HR Office', 'HRMO Head'], true) ? $this->employeeLockouts() : [],
        ]);
    }

    /** @return list<array{employeeNumber: string, name: string, lockedAt: string}> */
    private function employeeLockouts(): array
    {
        $accounts = User::query()->with('employee:id,employee_number')
            ->whereHas('role', fn ($role) => $role->where('name', 'Employee'))
            ->whereHas('employee')->where('is_active', true)->whereNotNull('locked_at')->latest('locked_at')
            ->get(['id', 'name', 'employee_id', 'locked_at']);
        $lockouts = [];
        foreach ($accounts as $account) {
            $employee = $account->employee;
            if ($employee === null || $account->locked_at === null) {
                continue;
            }
            $lockouts[] = [
                'employeeNumber' => $employee->employee_number,
                'name' => $account->name,
                'lockedAt' => $account->locked_at->toIso8601String(),
            ];
        }

        return $lockouts;
    }

    /** @return array{label: string, value: string} */
    private function card(string $label, int|float $value, int $decimals = 0): array
    {
        $formatted = number_format($value, $decimals);

        return [
            'label' => $label,
            'value' => $decimals === 0 ? $formatted : rtrim(rtrim($formatted, '0'), '.'),
        ];
    }
}
