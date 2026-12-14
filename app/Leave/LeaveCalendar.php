<?php

namespace App\Leave;

use App\Models\LeaveApplication;
use App\Models\LeaveApplicationDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeaveCalendar
{
    /** @return Collection<string, string> */
    public static function holidays(string $from, string $to): Collection
    {
        return DB::table('attendance_holidays')->whereBetween('date', [$from, $to])->pluck('name', 'date');
    }

    /** @return array<string, string> */
    public static function approved(int $employee, string $from, string $to): array
    {
        return self::approvedForEmployees([$employee], $from, $to)[$employee] ?? [];
    }

    /**
     * @param  iterable<int>  $employees
     * @return array<int, array<string, string>>
     */
    public static function approvedForEmployees(iterable $employees, string $from, string $to): array
    {
        $dates = [];
        $rows = LeaveApplicationDate::query()->with('application:id,employee_id')
            ->where('status', 'approved')->whereBetween('date', [$from, $to])
            ->whereHas('application', fn ($query) => $query->whereIn('employee_id', $employees))->get();
        foreach ($rows as $row) {
            $employeeId = $row->application->employee_id;
            $previous = $dates[$employeeId][$row->date] ?? $row->portion;
            $dates[$employeeId][$row->date] = $previous === $row->portion ? $row->portion : 'whole';
        }

        foreach (LeaveApplication::query()->whereIn('employee_id', $employees)->whereNull('filing_date')
            ->where('status', 'approved')->where('start_date', '<=', $to)->where('end_date', '>=', $from)->get() as $legacy) {
            foreach (self::legacyDates($legacy, $from, $to) as $date) {
                $dates[$legacy->employee_id][$date] ??= 'whole';
            }
        }

        return $dates;
    }

    /** @return list<string> */
    public static function legacyDates(LeaveApplication $leave, string $from, string $to): array
    {
        if ($leave->working_dates !== null) {
            return array_values(array_filter($leave->working_dates, fn (string $day) => $day >= $from && $day <= $to));
        }

        $dates = [];
        foreach (Carbon::parse(max($leave->start_date, $from))->daysUntil(min($leave->end_date, $to)) as $day) {
            $dates[] = $day->toDateString();
        }

        return $dates;
    }

    /**
     * @param  list<array{date: string, portion: string}>  $rows
     * @return list<array{date: string, portion: string}>
     */
    public static function ordered(array $rows): array
    {
        usort($rows, fn (array $left, array $right) => $left['date'] <=> $right['date']);

        return $rows;
    }

    /**
     * @param  list<array{date: string, portion: string}>  $rows
     * @return array{inclusive: string, short: string}
     */
    public static function format(array $rows, bool $bridge): array
    {
        if ($rows === []) {
            return ['inclusive' => '', 'short' => ''];
        }

        $holidays = $bridge ? self::holidays($rows[0]['date'], $rows[array_key_last($rows)]['date']) : collect();
        $workingWeekdays = $bridge ? LeaveSettings::workingWeekdays() : [];
        $runs = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row['date']);
            $key = array_key_last($runs);
            $run = $key === null ? null : $runs[$key];
            if ($row['portion'] === 'whole' && $run !== null && $run['portion'] === 'whole'
                && self::nextDay($run['end'], $holidays, $workingWeekdays)->eq($date)) {
                $runs[$key]['end'] = $date;

                continue;
            }
            $runs[] = ['start' => $date, 'end' => $date, 'portion' => $row['portion']];
        }

        $labels = fn (string $month) => array_map(function (array $run) use ($month): string {
            $label = $run['start']->format($month.' j');
            if (! $run['start']->eq($run['end'])) {
                $label .= $run['start']->format('Y-m') === $run['end']->format('Y-m')
                    ? '-'.$run['end']->day
                    : '–'.$run['end']->format($month.' j');
            }
            if ($run['portion'] !== 'whole') {
                $label .= ' ('.strtoupper($run['portion']).')';
            }

            return $label;
        }, $runs);

        $full = $labels('F');
        foreach ($runs as $index => $run) {
            $next = $runs[$index + 1]['start'] ?? null;
            $end = $run['end'];
            if ($next === null || $next->year > $end->year + 1
                || ($next->year > $end->year && $next->month >= $end->month)) {
                $full[$index] .= ', '.$run['end']->year;
            }
        }
        $short = $labels('M');

        return [
            'inclusive' => implode(', ', $full),
            'short' => implode(', ', array_slice($short, 0, 2)).(count($short) > 2 ? ' +'.(count($short) - 2).' more' : ''),
        ];
    }

    /** @param Collection<string, string> $holidays
     * @param  list<int>  $workingWeekdays
     */
    private static function nextDay(Carbon $day, Collection $holidays, array $workingWeekdays): Carbon
    {
        $next = $day->copy()->addDay();
        while ($workingWeekdays !== [] && (! in_array($next->dayOfWeekIso, $workingWeekdays, true) || $holidays->has($next->toDateString()))) {
            $next->addDay();
        }

        return $next;
    }
}
