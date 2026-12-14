<?php

namespace App\Attendance\Services;

use App\Leave\LeaveCalendar;
use App\Leave\LeavePunctualityCredits;
use App\Leave\LeaveSettings;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\LeaveApplicationDate;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @phpstan-type DayApprovals array{leave?: array{portion: string, source: string}, travel?: list<array{portion: string, source: string}>} */
class DtrRemarks
{
    /** @return array<string, DayApprovals> */
    public static function approvals(Employee $employee, string $from, string $to): array
    {
        $remarks = [];
        $dates = LeaveApplicationDate::query()->where('status', 'approved')->whereBetween('date', [$from, $to])
            ->whereHas('application', fn ($query) => $query->where('employee_id', $employee->id)->where('status', 'approved'))
            ->orderBy('id')->get();
        foreach ($dates as $date) {
            $previous = $remarks[$date->date]['leave'] ?? null;
            $source = sprintf('LR-%04d', $date->leave_application_id);
            $remarks[$date->date]['leave'] = [
                'portion' => $previous && $previous['portion'] !== $date->portion ? 'whole' : $date->portion,
                'source' => $previous ? $previous['source'].' / '.$source : $source,
            ];
        }
        $historical = $employee->leaveApplications()->whereNull('filing_date')->where('status', 'approved')
            ->where('start_date', '<=', $to)->where('end_date', '>=', $from)->orderByDesc('id')->get();
        foreach ($historical as $leave) {
            foreach (LeaveCalendar::legacyDates($leave, $from, $to) as $date) {
                $remarks[$date]['leave'] ??= ['portion' => 'whole', 'source' => sprintf('LR-%04d', $leave->id)];
            }
        }
        $orders = $employee->travelOrders()->with('dates')->where('status', 'approved')
            ->where('departure_date', '<=', $to)->where('return_date', '>=', $from)->orderBy('id')->get();
        foreach ($orders as $order) {
            foreach ($order->portionsBetween($from, $to) as $date => $portion) {
                $remarks[$date]['travel'][] = ['source' => $order->travel_order_no, 'portion' => $portion];
            }
        }

        return $remarks;
    }

    /** @return array<string, true> */
    public static function coverage(string $from, string $to): array
    {
        $covered = [];
        $imports = AttendanceImport::query()->where('status', 'completed')->whereNull('excluded_at')
            ->cursor();
        foreach ($imports as $import) {
            $summary = $import->recompute_summary ?? [];
            $recomputed = $summary['date_range'] ?? null;
            if ($recomputed !== null && ($recomputed['to'] < $from || $recomputed['from'] > $to)) {
                continue;
            }
            $range = array_key_exists('coverage', $summary) ? $summary['coverage'] : self::legacyCoverage($import);
            if ($range === null) {
                continue;
            }
            for ($date = max($from, $range['from']); $date <= min($to, $range['to']); $date = Carbon::parse($date)->addDay()->toDateString()) {
                $covered[$date] = true;
            }
        }

        return $covered;
    }

    /** @return array{from: string, to: string}|null */
    private static function legacyCoverage(AttendanceImport $batch): ?array
    {
        $bounds = AttendancePunch::query()->forImport($batch->id)->included()
            ->toBase()->selectRaw('MIN(punched_at) AS first_punch, MAX(punched_at) AS last_punch')->first();

        return $bounds?->first_punch === null ? null : [
            'from' => substr($bounds->first_punch, 0, 10),
            'to' => substr($bounds->last_punch, 0, 10),
        ];
    }

    public static function reviewLeavePunches(): bool
    {
        $value = SystemSetting::query()->where('key', 'attendance.dtr_flag_leave_with_punches')
            ->where('is_active', true)->value('value');

        return $value === null || filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  DayApprovals  $approvals
     * @return list<string>
     */
    public static function labels(string $date, ?string $holiday, array $approvals, ?bool $workingDay = null): array
    {
        if ($holiday !== null) {
            return ['Holiday'];
        }
        if (! ($workingDay ?? LeaveSettings::isWorkingDay(Carbon::parse($date)))) {
            return [];
        }
        $labels = [];
        if (isset($approvals['leave'])) {
            $portion = $approvals['leave']['portion'];
            $labels[] = $portion === 'whole' ? 'Leave' : 'Leave ('.strtoupper($portion).')';
        }
        if (isset($approvals['travel'][0]) && ! self::hasApprovalConflict($approvals)) {
            $travelPortions = array_unique(array_column($approvals['travel'], 'portion'));
            $portion = count($travelPortions) > 1 ? 'whole' : $approvals['travel'][0]['portion'];
            $labels[] = $portion === 'whole' ? 'Travel' : 'Travel ('.strtoupper($portion).')';
        }

        return $labels;
    }

    /** @param DayApprovals $approvals */
    public static function hasApprovalConflict(array $approvals): bool
    {
        $leave = $approvals['leave']['portion'] ?? null;
        foreach ($approvals['travel'] ?? [] as $travel) {
            if ($leave !== null && ($leave === 'whole' || $travel['portion'] === 'whole' || $leave === $travel['portion'])) {
                return true;
            }
        }

        return false;
    }

    /** @param DayApprovals $approvals */
    public static function approvedPortion(array $approvals): ?string
    {
        $portions = array_column($approvals['travel'] ?? [], 'portion');
        if (isset($approvals['leave'])) {
            if (self::hasApprovalConflict($approvals)) {
                return $approvals['leave']['portion'];
            }
            $portions[] = $approvals['leave']['portion'];
        }

        return count(array_unique($portions)) > 1 ? 'whole' : ($portions[0] ?? null);
    }

    /** @return array<string, list<string>> */
    public static function approvedLabels(Employee $employee, string $from, string $to): array
    {
        $holidays = LeaveCalendar::holidays($from, $to);
        $labels = [];
        foreach (self::approvals($employee, $from, $to) as $date => $approvals) {
            $remarks = self::labels($date, $holidays->get($date), $approvals);
            if ($remarks !== [] && $remarks !== ['Holiday']) {
                $labels[$date] = $remarks;
            }
        }

        return $labels;
    }

    /**
     * @param  array<string, list<string>>  $before
     * @param  array<string, list<string>>  $after
     */
    public static function auditChanges(Model $source, int $employee, ?int $actor, array $before, array $after): void
    {
        foreach (array_keys($before + $after) as $date) {
            $previous = $before[$date] ?? [];
            $current = $after[$date] ?? [];
            if ($previous === $current) {
                continue;
            }
            AuditLog::query()->create([
                'user_id' => $actor,
                'action' => 'attendance.dtr_remark_changed',
                'model_type' => $source::class,
                'model_id' => $source->getKey(),
                'metadata' => json_encode([
                    'employee_id' => $employee,
                    'work_date' => $date,
                    'previous_approved_remarks' => $previous,
                    'approved_remarks' => $current,
                ], JSON_THROW_ON_ERROR),
            ]);
            if (LeavePunctualityCredits::enabled()) {
                app(AttendanceRecomputer::class)->recomputeEmployeeDay($employee, $date);
            }
        }
    }
}
