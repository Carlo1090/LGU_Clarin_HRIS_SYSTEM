<?php

namespace App\Leave;

use App\Models\LeaveApplication;
use App\Models\LeaveApplicationDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveCalendar
{
    public static function validateDateCount(int $count): void
    {
        $maximum = LeaveSettings::maxDates();
        if ($count > $maximum) {
            throw ValidationException::withMessages(['dates' => "An application can contain up to $maximum dates. Remove dates or enter a smaller number."]);
        }
    }

    /** @return list<string> */
    public static function datesByCount(string $from, int $count): array
    {
        $workingWeekdays = LeaveSettings::workingWeekdays();
        $day = Carbon::parse($from);
        $last = Carbon::parse('9999-12-31');
        $dates = [];
        if (array_filter(range(1, 7), fn (int $weekday) => in_array($weekday, $workingWeekdays, true)) !== []) {
            while ($day->lte($last)) {
                $windowEnd = $day->copy()->addDays(365)->min($last);
                $holidays = self::holidays($day->toDateString(), $windowEnd->toDateString());
                while ($day->lte($windowEnd)) {
                    $date = $day->toDateString();
                    if (in_array($day->dayOfWeekIso, $workingWeekdays, true) && ! $holidays->has($date)) {
                        $dates[] = $date;
                        if (count($dates) === $count) {
                            return $dates;
                        }
                    }
                    $day->addDay();
                }
            }
        }

        throw ValidationException::withMessages(['dates' => 'The work calendar cannot supply that many dates from this start date.']);
    }

    /** @param list<array{date: string, counted?: array{from: string, position: int|string}}> $rows */
    public static function validateCountedDates(array $rows): void
    {
        self::validateDateCount(count($rows));
        $batches = collect($rows)->filter(fn (array $row) => isset($row['counted']))->groupBy('counted.from');
        foreach ($batches as $from => $batch) {
            $dates = self::datesByCount($from, (int) $batch->max('counted.position'));
            foreach ($batch as $row) {
                if ($dates[(int) $row['counted']['position'] - 1] !== $row['date']) {
                    throw ValidationException::withMessages([
                        'dates' => 'The working calendar no longer matches the counted date '.$row['date'].'. Remove the affected dates and add them again.',
                    ]);
                }
            }
        }
    }

    /** @return array<string, list<string>> */
    public static function countedDateRules(): array
    {
        return [
            'dates.*.counted' => ['sometimes', 'required', 'array:from,position'],
            'dates.*.counted.from' => ['required_with:dates.*.counted', 'date_format:Y-m-d'],
            'dates.*.counted.position' => ['required_with:dates.*.counted', 'integer', 'between:1,'.LeaveSettings::MAX_SUPPORTED_DATES],
        ];
    }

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
