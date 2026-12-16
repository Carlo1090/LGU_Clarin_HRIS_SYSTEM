<?php

namespace App\Leave;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class LeaveEntitlements
{
    public static function code(string $name): ?string
    {
        return match (strtolower(trim($name))) {
            'vacation leave' => 'vacation',
            'sick leave' => 'sick',
            'wellness leave' => 'wellness',
            'special privilege leave' => 'special_privilege',
            'solo parent leave' => 'solo_parent',
            'maternity leave' => 'maternity',
            'mandatory/forced leave', 'forced leave' => 'forced',
            default => null,
        };
    }

    public static function isEligible(Employee $employee, string $code): bool
    {
        if (! LeaveAccrual::regularEmployees()->whereKey($employee->id)->exists()) {
            return false;
        }

        return match ($code) {
            'solo_parent' => (bool) $employee->leave_solo_parent_eligible,
            'maternity' => (bool) $employee->leave_maternity_eligible,
            default => true,
        };
    }

    /** @return list<int> */
    public static function unavailableLeaveTypes(Employee $employee): array
    {
        $regular = LeaveAccrual::regularEmployees()->whereKey($employee->id)->exists();

        return array_values(DB::table('leave_types')->where('is_active', true)->get(['id', 'name'])
            ->filter(function ($type) use ($employee, $regular): bool {
                $code = self::code($type->name);

                return $code !== null && (! $regular || match ($code) {
                    'solo_parent' => ! $employee->leave_solo_parent_eligible,
                    'maternity' => ! $employee->leave_maternity_eligible,
                    default => false,
                });
            })->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    /**
     * @param  array{vacation:int,sick:int}  $balances
     * @return list<array{code:string,label:string,basis:string,eligible:bool,entitled:float,used:float|int,held:float|int,balance:float|int,typeIds:list<int>}>
     */
    public static function formRows(Employee $employee, int $year, array $balances): array
    {
        $types = DB::table('leave_types')->where('is_active', true)->get(['id', 'name'])
            ->groupBy(fn ($type) => self::code($type->name) ?? '');
        $holds = DB::table('leave_credit_ledger')->where('employee_id', $employee->id)
            ->whereIn('source', LeaveLedger::SOURCES)->whereIn('entry', ['hold', 'release'])
            ->selectRaw('source, -SUM(units) as held')->groupBy('source')->pluck('held', 'source');

        return array_map(function (array $row) use ($balances, $holds, $types): array {
            $code = $row['code'];
            if (isset($balances[$code])) {
                $row['balance'] = $balances[$code] / LeaveDayTypes::UNITS_PER_CREDIT;
                $row['held'] = (int) $holds->get($code) / LeaveDayTypes::UNITS_PER_CREDIT;
            }

            return $row + ['typeIds' => array_values($types->get($code, collect())->map(fn ($type) => (int) $type->id)->all())];
        }, self::rows($employee, $year));
    }

    /** @return list<array{code:string,label:string,basis:string,eligible:bool,entitled:float,used:float|int,held:float|int,balance:float|int}> */
    public static function rows(Employee $employee, int $year): array
    {
        $regular = LeaveAccrual::regularEmployees()->whereKey($employee->id)->exists();
        $start = sprintf('%04d-01-01', $year);
        $end = sprintf('%04d-12-31', $year);
        $entries = DB::table('leave_credit_ledger as ledger')
            ->leftJoin('leave_application_dates as dates', 'dates.id', '=', 'ledger.leave_application_date_id')
            ->leftJoin('leave_applications as applications', 'applications.id', '=', 'ledger.leave_application_id')
            ->leftJoin('leave_types as types', 'types.id', '=', 'applications.leave_type_id')
            ->where('ledger.employee_id', $employee->id)
            ->where(fn ($query) => $query->where('ledger.source', 'maternity')
                ->orWhereRaw('COALESCE(dates.date, ledger.effective_date) <= ?', [$end]))
            ->select(['ledger.source', 'ledger.entry', 'ledger.units', 'types.name as leave_type'])
            ->selectRaw('COALESCE(dates.date, ledger.effective_date) AS credit_date')
            ->get();

        return array_values(DB::table('leave_credit_entitlements')->orderBy('sort_order')->get()->map(function ($setting) use ($employee, $regular, $start, $entries): array {
            $code = (string) $setting->code;
            $account = $entries->filter(fn ($row) => $row->source === $code
                || ($code === 'forced' && $row->leave_type !== null && self::code($row->leave_type) === 'forced'));
            $period = $code === 'maternity' ? $account : $account->filter(fn ($row) => $row->credit_date >= $start);
            $held = -$period->whereIn('entry', ['hold', 'release'])->sum('units');
            $used = -$period->whereIn('entry', ['deduction', 'reversal'])->sum('units');
            $entitled = (float) $setting->entitlement;
            $units = LeaveDayTypes::UNITS_PER_CREDIT;
            $balance = $setting->basis === 'monthly'
                ? $account->sum('units') / $units
                : $entitled + $period->sum('units') / $units;

            return [
                'code' => $code, 'label' => (string) $setting->label, 'basis' => (string) $setting->basis,
                'eligible' => $regular && match ($code) {
                    'solo_parent' => (bool) $employee->leave_solo_parent_eligible,
                    'maternity' => (bool) $employee->leave_maternity_eligible,
                    default => true,
                },
                'entitled' => $entitled, 'used' => $used / $units, 'held' => $held / $units, 'balance' => $balance,
            ];
        })->all());
    }
}
