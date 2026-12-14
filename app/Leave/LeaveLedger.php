<?php

namespace App\Leave;

use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveApplicationDate;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveLedger
{
    public const SOURCES = ['vacation', 'sick'];

    /** @return array{vacation: int, sick: int} */
    public static function balances(int $employee): array
    {
        $balances = DB::table('leave_credit_ledger')->where('employee_id', $employee)
            ->selectRaw('source, SUM(units) as balance')->groupBy('source')->pluck('balance', 'source');

        return ['vacation' => (int) $balances->get('vacation'), 'sick' => (int) $balances->get('sick')];
    }

    /** @return array<string, int> */
    public static function undatedDebits(LeaveApplication $leave): array
    {
        return DB::table('leave_credit_ledger')->where('leave_application_id', $leave->id)
            ->whereNull('leave_application_date_id')->groupBy('source')->havingRaw('SUM(units) < 0')
            ->selectRaw('source, -SUM(units) as debit')->pluck('debit', 'source')
            ->map(fn ($units) => (int) $units)->all();
    }

    /** @return Paginator<array-key, array{string, string, string, ?string, float|int, float|int}> */
    public static function history(int $employee): Paginator
    {
        $entries = DB::table('leave_credit_ledger')->where('employee_id', $employee)
            ->select('*')->selectRaw('SUM(units) OVER (PARTITION BY source ORDER BY id) AS running_balance');

        $page = DB::query()->fromSub($entries, 'ledger')->latest('id')->simplePaginate(20);
        abort_unless($page instanceof Paginator, 500);

        return $page->through(fn ($row) => [
            (string) $row->effective_date, ucfirst($row->source), ucfirst($row->entry),
            $row->leave_application_id ? 'LR-'.str_pad((string) $row->leave_application_id, 4, '0', STR_PAD_LEFT) : null,
            $row->units / LeaveDayTypes::UNITS_PER_CREDIT, $row->running_balance / LeaveDayTypes::UNITS_PER_CREDIT,
        ]);
    }

    public static function post(
        int $employee, string $source, string $entry, int $units, ?User $actor = null,
        ?LeaveApplication $leave = null, ?LeaveApplicationDate $date = null, ?string $reason = null,
        ?string $key = null, ?string $effectiveDate = null,
    ): void {
        DB::table('leave_credit_ledger')->insert([
            'employee_id' => $employee, 'source' => $source, 'entry' => $entry, 'units' => $units,
            'user_id' => $actor?->id, 'leave_application_id' => $leave?->id,
            'leave_application_date_id' => $date?->id, 'operation_key' => $key, 'reason' => $reason,
            'effective_date' => $effectiveDate ?? now('Asia/Manila')->toDateString(), 'created_at' => now(),
        ]);
    }

    public static function adjust(Employee $employee, User $actor, string $source, int $units, string $reason): void
    {
        DB::transaction(function () use ($employee, $actor, $source, $units, $reason): void {
            Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($units < 0 && self::balances($employee->id)[$source] + $units < 0) {
                throw ValidationException::withMessages(['days' => 'The adjustment would make available credits negative.']);
            }
            self::post($employee->id, $source, 'adjustment', $units, $actor, reason: $reason);
            LeaveWorkflow::audit($actor, 'adjusted', $employee, ['source' => $source, 'units' => $units, 'reason' => $reason]);
        }, 3);
    }

    /** @param array<string, int> $rates */
    public static function accrue(Employee $employee, string $month, array $rates): int
    {
        return DB::transaction(function () use ($employee, $month, $rates): int {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (! LeaveAccrual::regularEmployees()->whereKey($locked->id)->exists()) {
                return 0;
            }
            $count = 0;
            foreach ($rates as $source => $units) {
                $key = "accrual:{$employee->id}:{$source}:{$month}";
                if ($units > 0 && ! DB::table('leave_credit_ledger')->where('operation_key', $key)->exists()) {
                    self::post($employee->id, $source, 'accrual', $units, key: $key, effectiveDate: $month.'-01');
                    $count++;
                }
            }

            return $count;
        }, 3);
    }
}
