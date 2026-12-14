<?php

namespace App\Leave;

use App\Models\Employee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeavePunctualityCredits
{
    public static function enabled(): bool
    {
        return LeaveSettings::value('charge_late_and_undertime') === 'true';
    }

    public static function reconcile(int $employeeId, string $date, int $late, int $undertime): void
    {
        if (! self::enabled()) {
            return;
        }

        DB::transaction(function () use ($employeeId, $date, $late, $undertime): void {
            Employee::query()->lockForUpdate()->findOrFail($employeeId);
            $workdayMinutes = max(60, (int) round((float) (LeaveSettings::value('hours_per_workday') ?? '8') * 60));
            $minutes = LeaveAccrual::regularEmployees()->whereKey($employeeId)->exists()
                && LeaveSettings::isWorkingDay(Carbon::parse($date))
                && ! LeaveCalendar::holidays($date, $date)->has($date)
                ? $late + $undertime : 0;
            $units = LeaveCreditConversion::time(intdiv($minutes, 60), $minutes % 60, $workdayMinutes);
            $reference = "dtr:{$employeeId}:{$date}";
            $posted = (int) -DB::table('leave_credit_ledger')->where('employee_id', $employeeId)
                ->where('source', 'vacation')->where('operation_key', 'like', $reference.':%')->sum('units');
            if ($posted === $units) {
                return;
            }
            $version = DB::table('leave_credit_ledger')->where('operation_key', 'like', $reference.':%')->count();
            if ($posted !== 0) {
                LeaveLedger::post($employeeId, 'vacation', 'reversal', $posted, reason: 'DTR punctuality changed',
                    key: $reference.':'.++$version, effectiveDate: $date);
            }
            if ($units > 0) {
                LeaveLedger::post($employeeId, 'vacation', 'deduction', -$units, reason: 'DTR late and undertime',
                    key: $reference.':'.++$version, effectiveDate: $date);
            }
        }, 3);
    }
}
