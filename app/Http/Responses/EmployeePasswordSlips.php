<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EmployeePasswordSlips
{
    /**
     * @param  list<array{employee_number: string, name: string, department: string, temporary_password: string, expires_at: string}>  $slips
     * @param  list<array{row: int, errors: list<string>}>  $rejected
     * @param  list<int>  $skipped
     */
    public static function respond(Request $request, array $slips, array $rejected = [], bool $imported = false, bool $reissued = false, array $skipped = []): Response
    {
        $response = Inertia::render('hris/employee-onboarding-result', [
            'imported' => $imported,
            'created' => $reissued ? 0 : count($slips),
            'reissued' => $reissued,
            'rejected' => $rejected,
            'skipped' => $skipped,
        ])->flash('temporaryPasswordSlips', $slips)->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
