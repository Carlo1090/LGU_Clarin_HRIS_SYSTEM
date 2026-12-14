<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Leave\LeaveLedger;
use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeaveAdministrationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeHead($request);
        $employee = Employee::query()->find($request->integer('employee'));

        return Inertia::render('hris/leave-applications/administration', [
            'holidays' => DB::table('attendance_holidays')->orderByDesc('date')->paginate(20)->withQueryString(),
            'employees' => Employee::query()->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'employee_number']),
            'employee' => $employee?->id,
            'balances' => $employee ? LeaveLedger::balances($employee->id) : null,
        ]);
    }

    public function saveHoliday(Request $request): RedirectResponse
    {
        $this->authorizeHead($request);
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:attendance_holidays,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $calendar = DB::table('attendance_holidays');
        $day = ['date' => $data['date'], 'name' => $data['name'], 'updated_at' => now()];
        if (isset($data['id'])) {
            try {
                $calendar->where('id', $data['id'])->update($day);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['date' => 'A holiday is already configured for this date.']);
            }
        } else {
            $calendar->upsert([$day + ['created_at' => now()]], ['date'], ['name', 'updated_at']);
        }

        return back();
    }

    public function removeHoliday(Request $request, int $holiday): RedirectResponse
    {
        $this->authorizeHead($request);
        DB::table('attendance_holidays')->where('id', $holiday)->delete();

        return back();
    }

    public function adjust(Request $request): RedirectResponse
    {
        $this->authorizeHead($request);
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'source' => ['required', 'in:vacation,sick'],
            'days' => ['required', 'numeric', 'decimal:0,2', 'between:-10000,10000', 'not_in:0,0.0,0.00,-0,-0.0,-0.00'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        LeaveLedger::adjust(Employee::query()->findOrFail((int) $data['employee_id']), $request->user(), $data['source'], (int) round($data['days'] * 100), $data['reason']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Leave credit adjustment posted.']);

        return back();
    }

    private function authorizeHead(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->role?->name === 'HRMO Head', 403);
    }
}
