<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLeaveRequest;
use App\Leave\LeaveCalendar;
use App\Leave\LeaveForm;
use App\Leave\LeaveLedger;
use App\Leave\LeaveSettings;
use App\Leave\LeaveWorkflow;
use App\Models\Employee;
use App\Models\LeaveApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LeaveApplicationController extends Controller
{
    public function create(Request $request): Response
    {
        $this->authorizeHead($request);

        $employees = Employee::query()
            ->when(LeaveSettings::enabled('on_behalf_unlinked_only'), fn ($query) => $query->whereNull('user_id'))
            ->with([
                'department:id,name',
                'position:id,title',
                'plantillaItem:employee_id,department_name,position_title,actual_annual_salary',
            ])
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->get()
            ->map(fn (Employee $employee): array => LeaveForm::applicant($employee) + [
                'id' => $employee->id, 'employeeNumber' => $employee->employee_number,
            ])->values();

        return Inertia::render('hris/leave-applications/create', [
            'employees' => $employees,
            'leaveTypes' => LeaveForm::types(),
            'filingDate' => now('Asia/Manila')->toDateString(),
            'independentReview' => LeaveSettings::enabled('on_behalf_independent_review'),
            'unlinkedOnly' => LeaveSettings::enabled('on_behalf_unlinked_only'),
            'demo' => config('leave.demo'),
        ]);
    }

    public function store(SubmitLeaveRequest $request, LeaveWorkflow $workflow): RedirectResponse
    {
        $this->authorizeHead($request);
        $user = $request->user();
        $data = $request->validated();
        $employee = Employee::query()->findOrFail((int) $data['employee_id']);
        $file = $request->file('paper_form');
        $path = null;
        if ($file !== null) {
            $contents = $file->get();
            abort_if($contents === false, 422);
            $path = 'leave/forms/'.Str::uuid().'.'.$file->extension().'.encrypted';
            abort_if(Storage::disk('local')->put($path, Crypt::encryptString($contents)) === false, 503);
        }
        try {
            $workflow->submit($employee, $user, $data, true, $path);
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => 'Leave application created and sent for review.']);

        return to_route('hris.resources.index', ['resource' => 'leave-applications']);
    }

    public function attachment(Request $request, LeaveApplication $leave): HttpResponse
    {
        $user = $request->user();
        abort_unless($user->is_active && in_array($user->role?->name, ['HR Office', 'HRMO Head'], true), 403);
        abort_unless($leave->attachment_path !== null && Storage::disk('local')->exists($leave->attachment_path), 404);
        $encrypted = Storage::disk('local')->get($leave->attachment_path);
        abort_if($encrypted === null, 404);
        $filename = 'signed-leave-form.'.pathinfo(pathinfo($leave->attachment_path, PATHINFO_FILENAME), PATHINFO_EXTENSION);
        LeaveWorkflow::audit($user, 'paper_form_downloaded', $leave);

        return response(Crypt::decryptString($encrypted), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->is_active && in_array($user->role?->name, ['Employee', 'HRMO Head'], true), 403);
        $data = $request->validate([
            'employee_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
            'dates' => ['nullable', 'array', 'list', 'max:366'],
            'dates.*' => ['array:date,portion'],
            'dates.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'dates.*.portion' => ['required', 'in:whole,am,pm'],
        ]);
        $head = $user->role->name === 'HRMO Head';
        $employee = $head ? Employee::query()
            ->when(LeaveSettings::enabled('on_behalf_unlinked_only'), fn ($query) => $query->whereNull('user_id'))
            ->findOrFail((int) ($data['employee_id'] ?? 0)) : $user->employee;
        abort_unless($employee && ($head || $employee->user_id === $user->id), 403);

        $rows = LeaveCalendar::ordered($data['dates'] ?? []);
        $added = [];
        $skipped = [];
        if (isset($data['from'], $data['to'])) {
            $start = Carbon::parse($data['from']);
            if ($start->diffInDays($data['to']) >= 366) {
                throw ValidationException::withMessages(['dates' => 'Choose a range of up to 366 calendar days.']);
            }
            $holidays = LeaveCalendar::holidays($data['from'], $data['to']);
            $blocked = LeaveWorkflow::blockedDates($employee, $data['from'], $data['to']);
            $selected = array_column($rows, 'portion', 'date');
            foreach ($start->daysUntil($data['to']) as $day) {
                $date = $day->toDateString();
                $reason = $holidays->get($date) ?? match (true) {
                    $day->isWeekend() => 'Weekend',
                    isset($blocked[$date]) => 'Overlaps an active application',
                    isset($selected[$date]) => 'Already added',
                    default => null,
                };
                if ($reason !== null) {
                    $skipped[$date] = $reason;
                } else {
                    $added[] = ['date' => $date, 'portion' => 'whole'];
                }
            }
        }

        $rows = LeaveCalendar::ordered([...$rows, ...$added]);
        if (count($rows) > 366) {
            throw ValidationException::withMessages(['dates' => 'An application can contain up to 366 leave dates.']);
        }
        $labels = LeaveCalendar::format($rows, LeaveSettings::enabled('bridge_nonworking_days'));

        return response()->json([
            'dates' => $rows, 'skipped' => (object) $skipped,
            'days' => array_sum(array_map(fn (array $day) => $day['portion'] === 'whole' ? 1 : 0.5, $rows)),
            'inclusive' => $labels['inclusive'], 'balances' => LeaveLedger::balances($employee->id),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function authorizeHead(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->role?->name === 'HRMO Head', 403);
    }
}
