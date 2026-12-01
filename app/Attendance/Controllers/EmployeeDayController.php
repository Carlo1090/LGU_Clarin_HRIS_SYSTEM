<?php

namespace App\Attendance\Controllers;

use App\Attendance\Services\AttendanceRecomputer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class EmployeeDayController
{
    public function __invoke(Request $request, int $employee, string $date, AttendanceRecomputer $attendance): JsonResponse
    {
        Gate::authorize('view-hris-resource', 'attendance');
        Validator::validate(['date' => $date], ['date' => 'required|date_format:Y-m-d']);

        return response()->json(['employee_id' => $employee, 'work_date' => $date] + $attendance->employeeDay($employee, $date));
    }
}
