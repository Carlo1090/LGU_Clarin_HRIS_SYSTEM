<?php

use App\Leave\LeaveAccrual;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('leave:accrue {month? : Completed Manila month in YYYY-MM format}', function () {
    $month = $this->argument('month') ?? now('Asia/Manila')->subMonthNoOverflow()->format('Y-m');
    if (! is_string($month)) {
        $this->error('Choose a completed month in YYYY-MM format.');

        return 1;
    }
    try {
        $count = LeaveAccrual::run($month);
    } catch (ValidationException $error) {
        $this->error($error->getMessage());

        return 1;
    }
    $this->info("Posted {$count} credit entries for {$month}.");

    return 0;
})->purpose('Post monthly Vacation and Sick leave credits once per employee and source');
