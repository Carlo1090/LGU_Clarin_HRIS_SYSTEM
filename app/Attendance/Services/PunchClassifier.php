<?php

namespace App\Attendance\Services;

use Illuminate\Support\Carbon;

class PunchClassifier
{
    public const DAYTIME_REFERENCE = ['am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00'];

    public function __construct(
        private int $duplicateWindowSeconds = 120,
        private int $amInHoursBefore = 4,
        private int $pmOutHoursAfter = 6,
    ) {}

    /**
     * @param  list<array{punched_at:string, raw_status?:int|null}>  $rawPunches
     * @param  array{am_in:string, am_out:string, pm_in:string, pm_out:string, grace_minutes?:int, crosses_midnight?:bool, schedule_source?:string, schedule_id?:int}|null  $schedule
     * @param  array<string, string>  $overrides
     * @param  array<string, string>  $recordedSlots
     * @return array{
     *     am_in_at:string|null,
     *     am_out_at:string|null,
     *     pm_in_at:string|null,
     *     pm_out_at:string|null,
     *     late_minutes_am:int,
     *     late_minutes_pm:int,
     *     undertime_minutes:int,
     *     status:'complete'|'incomplete'|'absent'|'no_schedule',
     *     flags:array<string,mixed>,
     *     slots:array<string,string|null>,
     *     punches:list<array{punched_at:string,slot:string|null,duplicate_merged:bool}>
     * }
     */
    public function classify(array $rawPunches, ?array $schedule, string $workDate, array $overrides = [], array $recordedSlots = []): array
    {
        if ($schedule === null) {
            $slots = array_replace(array_fill_keys(['am_in', 'am_out', 'pm_in', 'pm_out'], null), $recordedSlots, $overrides);

            return [
                'am_in_at' => $slots['am_in'],
                'am_out_at' => $slots['am_out'],
                'pm_in_at' => $slots['pm_in'],
                'pm_out_at' => $slots['pm_out'],
                'late_minutes_am' => 0,
                'late_minutes_pm' => 0,
                'undertime_minutes' => 0,
                'status' => 'no_schedule',
                'flags' => ['no_schedule' => true],
                'slots' => $slots,
                'punches' => array_map(
                    fn (array $punch): array => [
                        'punched_at' => (string) $punch['punched_at'],
                        'slot' => null,
                        'duplicate_merged' => false,
                    ],
                    $rawPunches,
                ),
            ];
        }

        $punches = $rawPunches;
        usort($punches, fn (array $first, array $second): int => strcmp((string) $first['punched_at'], (string) $second['punched_at']));

        $windowSeconds = max(0, $this->duplicateWindowSeconds);
        /** @var list<array{punched_at:string,slot:string|null,duplicate_merged:bool}> $merged */
        $merged = [];
        $flags = [];
        foreach ($punches as $punch) {
            $time = Carbon::parse($punch['punched_at']);
            /** @var array{punched_at:string,slot:string|null,duplicate_merged:bool}|null $previous */
            $previous = $merged === [] ? null : end($merged);
            if ($previous !== null) {
                $previousTime = Carbon::parse($previous['punched_at']);
                if (abs($time->getTimestamp() - $previousTime->getTimestamp()) <= $windowSeconds) {
                    $keeperIndex = count($merged) - 1;
                    $merged[$keeperIndex] = [
                        'punched_at' => (string) $merged[$keeperIndex]['punched_at'],
                        'slot' => null,
                        'duplicate_merged' => true,
                    ];
                    $flags['duplicate_merged'] = true;

                    continue;
                }
            }
            $merged[] = [
                'punched_at' => $time->format('Y-m-d H:i:s'),
                'slot' => null,
                'duplicate_merged' => false,
            ];
        }

        $boundaries = $this->boundaries($workDate, $schedule);
        /** @var array<string,string|null> $assigned */
        $assigned = [
            'am_in' => null,
            'am_out' => null,
            'pm_in' => null,
            'pm_out' => null,
        ];
        foreach ($merged as $index => $punch) {
            $slot = $this->slotForTimestamp($punch['punched_at'], $boundaries);
            $merged[$index]['slot'] = $slot;
            if ($slot === 'am_in' || $slot === 'pm_in') {
                $assigned[$slot] ??= $punch['punched_at'];
            } elseif ($slot !== null) {
                $assigned[$slot] = $punch['punched_at'];
            }
        }
        $assigned = array_replace($assigned, array_diff_key($recordedSlots, array_filter($assigned)), $overrides);
        foreach (['am_in', 'am_out', 'pm_in', 'pm_out'] as $slot) {
            if ($assigned[$slot] === null) {
                $flags['missing_'.$slot] = true;
            }
        }

        $grace = (int) ($schedule['grace_minutes'] ?? 0);
        $lateAm = $assigned['am_in'] === null
            ? 0
            : max(0, (int) floor((Carbon::parse($assigned['am_in'])->getTimestamp() - $boundaries['am_in_scheduled']->getTimestamp()) / 60) - $grace);
        $latePm = $assigned['pm_in'] === null
            ? 0
            : max(0, (int) floor((Carbon::parse($assigned['pm_in'])->getTimestamp() - $boundaries['pm_in_scheduled']->getTimestamp()) / 60) - $grace);

        $undertime = 0;
        if ($assigned['am_out'] !== null) {
            $amOut = Carbon::parse($assigned['am_out']);
            $undertime += max(0, (int) floor(($boundaries['am_out_scheduled']->getTimestamp() - $amOut->getTimestamp()) / 60));
        }
        if ($assigned['pm_out'] !== null) {
            $pmOut = Carbon::parse($assigned['pm_out']);
            $undertime += max(0, (int) floor(($boundaries['pm_out_scheduled']->getTimestamp() - $pmOut->getTimestamp()) / 60));
        }

        $slotCount = count(array_filter($assigned));
        $status = $slotCount === 4
            ? 'complete'
            : ($slotCount === 0 ? 'absent' : 'incomplete');
        if ($rawPunches !== [] && $slotCount === 0) {
            $status = 'incomplete';
        }

        return [
            'am_in_at' => $assigned['am_in'],
            'am_out_at' => $assigned['am_out'],
            'pm_in_at' => $assigned['pm_in'],
            'pm_out_at' => $assigned['pm_out'],
            'late_minutes_am' => $lateAm,
            'late_minutes_pm' => $latePm,
            'undertime_minutes' => $undertime,
            'status' => $status,
            'flags' => $flags,
            'slots' => $assigned,
            'punches' => $merged,
        ];
    }

    /** @param array<string, Carbon> $boundaries */
    public function slotForTimestamp(string $timestamp, array $boundaries): ?string
    {
        $time = Carbon::parse($timestamp);

        return match (true) {
            $time->lt($boundaries['am_in_window_start']) => null,
            $time->lt($boundaries['am_mid']) => 'am_in',
            $time->lt($boundaries['pm_mid_lunch']) => 'am_out',
            $time->lt($boundaries['pm_mid_out']) => 'pm_in',
            $time->lte($boundaries['pm_out_window_end']) => 'pm_out',
            default => null,
        };
    }

    /**
     * @param  array{am_in:string, am_out:string, pm_in:string, pm_out:string, crosses_midnight?:bool}  $schedule
     * @return array<string,Carbon>
     */
    public function boundaries(string $workDate, array $schedule): array
    {
        $base = Carbon::parse($workDate.' 00:00:00');
        $crosses = (bool) ($schedule['crosses_midnight'] ?? false);

        $amIn = $this->at($base, $schedule['am_in']);
        $amOut = $this->at($base, $schedule['am_out']);
        $pmIn = $this->at($base, $schedule['pm_in']);
        $pmOut = $this->at($base, $schedule['pm_out']);

        if ($crosses) {
            if ($amOut->lt($amIn)) {
                $amOut->addDay();
            }
            if ($pmIn->lt($amOut)) {
                $pmIn->addDay();
            }
            if ($pmOut->lt($pmIn)) {
                $pmOut->addDay();
            }
        }

        $amMid = $this->midpoint($amIn, $amOut);
        $pmLunchMid = $this->midpoint($amOut, $pmIn);
        $pmOutMid = $this->midpoint($pmIn, $pmOut);

        return [
            'am_in_window_start' => $amIn->copy()->subHours($this->amInHoursBefore),
            'am_mid' => $amMid,
            'pm_mid_lunch' => $pmLunchMid,
            'pm_mid_out' => $pmOutMid,
            'pm_out_window_end' => $pmOut->copy()->addHours($this->pmOutHoursAfter),
            'am_in_scheduled' => $amIn,
            'am_out_scheduled' => $amOut,
            'pm_in_scheduled' => $pmIn,
            'pm_out_scheduled' => $pmOut,
        ];
    }

    private function at(Carbon $base, string $time): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $base->copy()->setTime($hour, $minute, 0);
    }

    private function midpoint(Carbon $first, Carbon $second): Carbon
    {
        return $first->copy()->addSeconds((int) round(abs($second->getTimestamp() - $first->getTimestamp()) / 2));
    }
}
