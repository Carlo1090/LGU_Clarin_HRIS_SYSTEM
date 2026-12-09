<?php

use App\Attendance\Services\DailyPunchDisplay;

test('four ordered punches fill the four slots and exclude lunch from worked time', function () {
    $times = ['07:32:10', '12:00:00', '12:58:00', '16:23:00'];

    expect(DailyPunchDisplay::slots($times))->toBe([
        'amIn' => '07:32:10',
        'amOut' => '12:00:00',
        'pmIn' => '12:58:00',
        'pmOut' => '16:23:00',
    ])->and(DailyPunchDisplay::workedMinutes($times))->toBe(472);
});

test('only nonempty days with a punch count other than four need review', function () {
    expect(DailyPunchDisplay::isProblem(0))->toBeFalse()
        ->and(DailyPunchDisplay::isProblem(4))->toBeFalse()
        ->and(DailyPunchDisplay::isProblem(3))->toBeTrue()
        ->and(DailyPunchDisplay::isProblem(5))->toBeTrue();
});

test('three and five punches cannot fill slots or produce worked time', function () {
    foreach ([['07:32:00', '12:00:00', '12:58:00'], ['07:32:00', '11:58:00', '12:00:00', '12:58:00', '17:00:00']] as $times) {
        expect(DailyPunchDisplay::slots($times))->toBe([])
            ->and(DailyPunchDisplay::workedMinutes($times))->toBeNull();
    }
});
