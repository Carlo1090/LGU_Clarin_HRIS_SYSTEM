<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Leave\LeaveLedger;
use App\Leave\LeaveSettings;
use App\Models\Employee;
use App\Models\SystemSetting;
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
            'dayTypes' => DB::table('leave_day_types')->get(['code', 'label', 'credit_value']),
            'entitlements' => DB::table('leave_credit_entitlements')->orderBy('sort_order')->get(['code', 'label', 'entitlement']),
            'workweek' => [
                'weekdays' => LeaveSettings::workingWeekdays(),
                'max_dates_per_application' => LeaveSettings::maxDates(),
                'hours' => (float) (LeaveSettings::value('hours_per_workday') ?? '8'),
                'charge_late' => LeaveSettings::value('charge_late_and_undertime') === 'true',
                'low_vacation' => (float) (LeaveSettings::value('low_vacation_balance') ?? '2'),
            ],
        ]);
    }

    public function saveDayType(Request $request, string $code): RedirectResponse
    {
        $this->authorizeHead($request);
        $data = $request->validate(['credit_value' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,999.999']]);
        $dayType = DB::table('leave_day_types')->where('code', $code);
        abort_unless($dayType->exists(), 404);
        $dayType->update($data);

        return back();
    }

    public function saveWorkweek(Request $request): RedirectResponse
    {
        $this->authorizeHead($request);
        $data = $request->validate([
            'weekdays' => ['required', 'array', 'list', 'min:1', 'max:7'],
            'weekdays.*' => ['required', 'integer', 'distinct', 'between:1,7'],
            'max_dates_per_application' => ['sometimes', 'required', 'integer', 'between:1,'.LeaveSettings::MAX_SUPPORTED_DATES],
            'hours' => ['required', 'numeric', 'decimal:0,2', 'between:1,24'],
            'charge_late' => ['required', 'boolean'],
            'low_vacation' => ['required', 'numeric', 'decimal:0,3', 'between:0,999.999'],
        ]);
        $values = [
            'working_weekdays' => json_encode(array_map('intval', $data['weekdays']), JSON_THROW_ON_ERROR),
            'hours_per_workday' => (string) $data['hours'],
            'charge_late_and_undertime' => $data['charge_late'] ? 'true' : 'false',
            'low_vacation_balance' => (string) $data['low_vacation'],
        ];
        DB::transaction(function () use ($values, $data): void {
            foreach ($values as $key => $value) {
                DB::table('system_settings')->where('key', 'leave.'.$key)->update(['value' => $value, 'updated_at' => now()]);
            }
            if (isset($data['max_dates_per_application'])) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => 'leave.max_dates_per_application'],
                    ['value' => (string) $data['max_dates_per_application'], 'category' => 'leave', 'is_active' => true],
                );
            }
        });

        return back();
    }

    public function saveEntitlement(Request $request, string $code): RedirectResponse
    {
        $this->authorizeHead($request);
        $data = $request->validate(['entitlement' => ['required', 'numeric', 'decimal:0,3', 'between:0,9999.999']]);
        $entitlement = DB::table('leave_credit_entitlements')->where('code', $code);
        abort_unless($entitlement->exists(), 404);
        $entitlement->update($data);

        return back();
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
            'days' => ['required', 'numeric', 'decimal:0,3', 'between:-10000,10000', 'not_in:0,0.0,0.00,-0,-0.0,-0.00'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        LeaveLedger::adjust(Employee::query()->findOrFail((int) $data['employee_id']), $request->user(), $data['source'], (int) round($data['days'] * 1000), $data['reason']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Leave credit adjustment posted.']);

        return back();
    }

    private function authorizeHead(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->role?->name === 'HRMO Head', 403);
    }
}
