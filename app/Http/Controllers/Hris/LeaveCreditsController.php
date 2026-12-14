<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Leave\LeaveAccrual;
use App\Leave\LeaveDayTypes;
use App\Leave\LeaveEntitlements;
use App\Leave\LeaveLedger;
use App\Leave\LeaveSettings;
use App\Leave\LeaveWorkflow;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeaveCreditsController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeReviewer($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'office' => ['nullable', 'integer', 'exists:departments,id'],
            'year' => ['nullable', 'integer', 'between:1900,9999'],
        ]);
        $now = now('Asia/Manila');
        $year = (int) ($filters['year'] ?? $now->year);
        $threshold = (float) (LeaveSettings::value('low_vacation_balance') ?? 2);
        $regular = LeaveAccrual::regularEmployees();
        $low = (clone $regular)->whereRaw(
            "COALESCE((SELECT SUM(units) FROM leave_credit_ledger WHERE employee_id = employees.id AND source = 'vacation' AND effective_date <= ?), 0) <= ?",
            [sprintf('%04d-12-31', $year), round($threshold * LeaveDayTypes::UNITS_PER_CREDIT)],
        )->count();
        $employees = (clone $regular)->with(['department:id,name', 'position:id,title'])
            ->when($filters['office'] ?? null, fn ($query, $office) => $query->where('department_id', $office))
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $terms = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($terms as $term) {
                    $like = '%'.strtolower($term).'%';
                    $query->where(fn ($matches) => $matches->whereRaw('LOWER(first_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(last_name) LIKE ?', [$like])
                        ->orWhereHas('position', fn ($positions) => $positions->whereRaw('LOWER(title) LIKE ?', [$like])));
                }
            })
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(20)->withQueryString()
            ->through(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => trim($employee->first_name.' '.$employee->last_name),
                'position' => $employee->position?->title,
                'office' => $employee->department?->name,
                'credits' => LeaveEntitlements::rows($employee, $year),
            ]);

        return Inertia::render('hris/leave-credits/index', [
            'employees' => $employees,
            'offices' => Department::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters + ['year' => $year],
            'threshold' => $threshold,
            'regularCount' => $regular->count(),
            'lowCount' => $low,
            'accruedCount' => DB::table('leave_credit_ledger')->where('entry', 'accrual')
                ->whereBetween('created_at', [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()])
                ->whereIn('employee_id', (clone $regular)->select('id'))->distinct()->count('employee_id'),
            'accrualMonth' => $now->copy()->subMonthNoOverflow()->format('Y-m'),
            'pendingAdjustments' => 0,
        ]);
    }

    public function show(Request $request, Employee $employee): Response
    {
        $this->authorizeReviewer($request);
        $data = $request->validate(['year' => ['nullable', 'integer', 'between:1900,9999']]);
        $year = (int) ($data['year'] ?? now('Asia/Manila')->year);

        return Inertia::render('hris/leave-credits/show', [
            'employee' => [
                'id' => $employee->id,
                'name' => trim($employee->first_name.' '.$employee->last_name),
                'regular' => LeaveAccrual::regularEmployees()->whereKey($employee->id)->exists(),
                'soloParent' => (bool) $employee->leave_solo_parent_eligible,
                'maternity' => (bool) $employee->leave_maternity_eligible,
            ],
            'year' => $year,
            'credits' => LeaveEntitlements::rows($employee, $year),
            'history' => LeaveLedger::history($employee->id)->withQueryString(),
        ]);
    }

    public function accrue(Request $request): RedirectResponse
    {
        $this->authorizeReviewer($request);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $count = LeaveAccrual::run($data['month']);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Posted {$count} accrual entries."]);

        return back();
    }

    public function eligibility(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeReviewer($request);
        $data = $request->validate([
            'regular' => ['required', 'boolean'],
            'soloParent' => ['required', 'boolean'],
            'maternity' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($employee, $data, $request): void {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $locked->forceFill([
                'leave_regular_eligible' => $data['regular'],
                'leave_solo_parent_eligible' => $data['soloParent'],
                'leave_maternity_eligible' => $data['maternity'],
            ])->save();
            LeaveWorkflow::audit($request->user(), 'eligibility_updated', $locked, $data);
        }, 3);

        return back();
    }

    public function adjust(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeReviewer($request);
        $data = $request->validate([
            'source' => ['required', Rule::exists('leave_credit_entitlements', 'code')],
            'days' => ['required', 'numeric', 'decimal:0,3', 'between:-10000,10000'],
            'reason' => ['required', 'string', 'max:1000'],
            'year' => ['required', 'integer', 'between:1900,9999'],
        ]);
        $units = (int) round($data['days'] * LeaveDayTypes::UNITS_PER_CREDIT);
        DB::transaction(function () use ($employee, $request, $data, $units): void {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $row = collect(LeaveEntitlements::rows($locked, (int) $data['year']))->firstWhere('code', $data['source']);
            if ($row === null || ! $row['eligible'] || $units === 0
                || round($row['balance'] * LeaveDayTypes::UNITS_PER_CREDIT) + $units < 0) {
                throw ValidationException::withMessages(['days' => 'Enter a nonzero adjustment for an eligible credit type with sufficient balance.']);
            }
            $today = now('Asia/Manila');
            $date = (int) $data['year'] === $today->year ? $today->toDateString() : sprintf('%04d-01-01', (int) $data['year']);
            LeaveLedger::post($locked->id, $data['source'], 'adjustment', $units, $request->user(), reason: $data['reason'], effectiveDate: $date);
            LeaveWorkflow::audit($request->user(), 'adjusted', $locked, ['source' => $data['source'], 'units' => $units]);
        }, 3);

        return back();
    }

    private function authorizeReviewer(Request $request): void
    {
        abort_unless(LeaveWorkflow::canReview($request->user()), 403);
    }
}
