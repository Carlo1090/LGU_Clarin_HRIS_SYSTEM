<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveCredit;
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
        $cards = match ($role) {
            'Employee' => [
                $this->card('Attendance this month', $employee ? AttendanceRecord::query()->where('employee_id', $employee->id)->whereBetween('attendance_date', [now()->startOfMonth(), now()->endOfMonth()])->count() : 0),
                $this->card('Available leave days', $employee ? LeaveCredit::query()->where('employee_id', $employee->id)->sum('remaining_days') : 0),
                $this->card('Payslips', $employee ? Payslip::query()->releasedForEmployee($employee->id)->count() : 0),
                $this->card('Pending leave requests', $employee ? LeaveApplication::query()->where('employee_id', $employee->id)->where('status', 'pending')->count() : 0),
            ],
            'HR Office' => [
                $this->card('Total employees', Employee::query()->count()),
                $this->card('Incomplete 201 files', Employee::query()->whereDoesntHave('educations')->orWhereDoesntHave('documents')->count()),
                $this->card('Attendance issues', AttendanceRecord::query()->whereIn('status', ['absent', 'late', 'incomplete'])->count()),
                $this->card('Pending leave requests', LeaveApplication::query()->where('status', 'pending')->count()),
            ],
            'HRMO Head' => [
                $this->card('Total employees', Employee::query()->count()),
                $this->card('Departments', Department::query()->whereIn('code', array_keys(Department::PLANTILLA_OFFICES))->count()),
                $this->card('Pending HR transactions', LeaveApplication::query()->where('status', 'pending')->count()),
                $this->card('Open vacancies', Vacancy::query()->where('status', 'open')->count()),
            ],
            default => [],
        };

        $announcements = Announcement::query()
            ->visible()
            ->withVisibleAt()
            ->orderByDesc('visible_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return Inertia::render('dashboard', [
            'announcements' => $announcements,
            'canManageAnnouncements' => Gate::allows('manage-hris-resource', 'announcements'),
            'role' => $role ?? 'Unassigned',
            'office' => $employee?->department?->name,
            'cards' => $cards,
            'analytics' => fn () => $insights->for($user, $months),
            'employeeLockouts' => in_array($role, ['HR Office', 'HRMO Head'], true) ? $this->employeeLockouts() : [],
        ]);
    }

    /** @return list<array{employeeNumber: string, name: string, kind: string, expiresAt: string}> */
    private function employeeLockouts(): array
    {
        return User::query()->with('employee:id,employee_number')
            ->whereHas('role', fn ($role) => $role->where('name', 'Employee'))
            ->whereHas('employee')->where('is_active', true)->whereNotNull('locked_at')->latest('locked_at')
            ->get(['id', 'name', 'employee_id', 'locked_at'])
            ->map(fn (User $account) => [
                'employeeNumber' => $account->employee->employee_number,
                'name' => $account->name,
                'lockedAt' => $account->locked_at->toIso8601String(),
            ])->all();
    }

    /** @return array{label: string, value: string} */
    private function card(string $label, int|float|string $value, bool $currency = false): array
    {
        return [
            'label' => $label,
            'value' => $currency ? 'PHP '.number_format((float) $value, 2) : number_format((float) $value),
        ];
    }
}
