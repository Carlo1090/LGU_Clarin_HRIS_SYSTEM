<?php

namespace App\Attendance\Controllers;

use App\Attendance\Contracts\EmployeeDirectory;
use App\Attendance\Models\AttendanceDaily;
use App\Attendance\Models\AttendanceScheduleDraft;
use App\Attendance\Models\DepartmentSchedule;
use App\Attendance\Models\EmployeeScheduleOverride;
use App\Attendance\Services\AttendanceRecomputer;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleController
{
    public function __construct(
        private EmployeeDirectory $employees,
        private AttendanceRecomputer $attendance,
    ) {}

    public function index(Request $request, string $kind, int $owner): JsonResponse
    {
        return response()->json([
            'published' => $this->schedules($kind, $owner)->latest('effective_from')->latest('id')->get(),
            'drafts' => $this->drafts($kind, $owner)->where('status', 'pending')->latest('id')->get()
                ->map(fn (AttendanceScheduleDraft $draft) => $draft->toArray() + [
                    'can_publish' => $this->canPublish($request, $draft),
                    'can_discard' => $draft->filed_by === $request->user()->id || $this->canPublish($request, $draft),
                ]),
        ]);
    }

    public function store(Request $request, string $kind, int $owner): JsonResponse|RedirectResponse
    {
        return $this->save($request, $kind, $owner);
    }

    public function update(Request $request, string $kind, int $owner, int $schedule): JsonResponse|RedirectResponse
    {
        return $this->save($request, $kind, $owner, $schedule);
    }

    public function destroy(Request $request, string $kind, int $owner, int $schedule): JsonResponse|RedirectResponse
    {
        return $this->save($request, $kind, $owner, $schedule, delete: true);
    }

    /** @return Builder<DepartmentSchedule>|Builder<EmployeeScheduleOverride> */
    private function schedules(string $kind, int $owner): Builder
    {
        if ($kind === 'department-schedules') {
            abort_unless($this->employees->departmentExists($owner), 404);

            return DepartmentSchedule::query()->withAttributes(['department_id' => $owner]);
        }

        abort_unless($this->employees->find($owner) !== null, 404);

        return EmployeeScheduleOverride::query()->withAttributes(['employee_id' => $owner]);
    }

    private function save(Request $request, string $kind, int $owner, ?int $id = null, bool $delete = false): JsonResponse|RedirectResponse
    {
        $query = $this->schedules($kind, $owner);
        $data = $delete ? null : $this->validated($request, $kind === 'employee-overrides');
        $draft = AttendanceScheduleDraft::query()->create([
            'kind' => $kind,
            'owner_id' => $owner,
            'schedule_id' => $id,
            'filed_by' => $request->user()->id,
            'status' => 'pending',
            'previous' => $id === null ? null : $query->findOrFail($id)->attributesToArray(),
            'proposed' => $data,
        ]);

        return $request->expectsJson() ? response()->json($draft, 201) : back();
    }

    public function preview(Request $request, string $kind, int $owner, int $draft): JsonResponse
    {
        return response()->json($this->apply($request, $kind, $owner, $draft))->header('Cache-Control', 'no-store');
    }

    public function publish(Request $request, string $kind, int $owner, int $draft): Response|RedirectResponse
    {
        $data = $request->validate(['preview' => ['required', 'string', 'size:64']]);
        $this->apply($request, $kind, $owner, $draft, $data['preview']);

        return $request->expectsJson() ? response()->noContent() : back();
    }

    public function discard(Request $request, string $kind, int $owner, int $draft): Response|RedirectResponse
    {
        $entry = $this->drafts($kind, $owner)->findOrFail($draft);
        abort_unless($entry->filed_by === $request->user()->id || $this->canPublish($request, $entry), 403);
        abort_unless($this->drafts($kind, $owner)->whereKey($draft)->where('status', 'pending')->update(['status' => 'discarded']) === 1, 409);

        return $request->expectsJson() ? response()->noContent() : back();
    }

    /** @return Builder<AttendanceScheduleDraft> */
    private function drafts(string $kind, int $owner): Builder
    {
        return AttendanceScheduleDraft::query()->where('kind', $kind)->where('owner_id', $owner);
    }

    private function canPublish(Request $request, AttendanceScheduleDraft $draft): bool
    {
        return $request->user()->role?->name === 'HRMO Head' && $draft->filed_by !== $request->user()->id;
    }

    /** @return array<string, mixed> */
    private function apply(Request $request, string $kind, int $owner, int $draft, ?string $preview = null): array
    {
        return DB::transaction(function () use ($request, $kind, $owner, $draft, $preview): array {
            $entry = $this->drafts($kind, $owner)->lockForUpdate()->findOrFail($draft);
            if ($preview !== null) {
                abort_unless($this->canPublish($request, $entry), 403);
            }
            abort_unless($entry->status === 'pending', 409, 'This draft has already been resolved.');

            $query = $this->schedules($kind, $owner);
            if ($kind === 'department-schedules') {
                abort_if(DB::table('departments')->where('id', $owner)->lockForUpdate()->first() === null, 404);
            }
            $employees = $kind === 'department-schedules'
                ? $this->employees->list(departmentId: $owner, forUpdate: true)
                : array_filter([$this->employees->find($owner, forUpdate: true)]);
            $schedule = $entry->schedule_id === null
                ? $query->newModelInstance()
                : $query->lockForUpdate()->find($entry->schedule_id);
            $previous = $schedule?->exists ? $schedule->attributesToArray() : null;
            abort_if($schedule === null || $previous != $entry->previous, 409, 'The published schedule changed. Create a fresh draft.');

            $proposed = $entry->proposed;
            $oldFrom = $entry->previous['effective_from'] ?? null;
            $newFrom = $proposed['effective_from'] ?? null;
            $from = Carbon::parse(min($oldFrom ?? $newFrom, $newFrom ?? $oldFrom))->subDay()->toDateString();
            $employeeIds = array_column($employees, 'id');
            sort($employeeIds);
            $daily = AttendanceDaily::query()->whereIntegerInRaw('employee_id', $employeeIds)
                ->where('work_date', '>=', $from)->orderBy('employee_id')->orderBy('work_date');
            $snapshot = fn () => (clone $daily)->get([
                'employee_id', 'work_date', 'status', 'schedule_source', 'am_in_at', 'am_out_at',
                'pm_in_at', 'pm_out_at', 'late_minutes_am', 'late_minutes_pm', 'undertime_minutes',
            ])->mapWithKeys(fn (AttendanceDaily $row) => [
                $row->employee_id.'@'.$row->work_date->toDateString() => [
                    'employee_id' => $row->employee_id,
                    'work_date' => $row->work_date->toDateString(),
                    'status' => $row->status,
                    'schedule_source' => $row->schedule_source,
                    'am_in_at' => $row->am_in_at?->toDateTimeString(),
                    'am_out_at' => $row->am_out_at?->toDateTimeString(),
                    'pm_in_at' => $row->pm_in_at?->toDateTimeString(),
                    'pm_out_at' => $row->pm_out_at?->toDateTimeString(),
                    'late_minutes_am' => $row->late_minutes_am,
                    'late_minutes_pm' => $row->late_minutes_pm,
                    'undertime_minutes' => $row->undertime_minutes,
                ],
            ])->all();
            $before = $snapshot();

            // Preview runs the same calculation inside a savepoint, so its writes are rolled back.
            if ($preview === null) {
                DB::beginTransaction();
            }
            try {
                if ($proposed === null) {
                    $schedule->delete();
                } else {
                    $schedule->fill($proposed)->save();
                }
                foreach ($employeeIds as $employeeId) {
                    $this->attendance->recompute($employeeId, $from);
                }
                $after = $snapshot();
                $changes = [];
                foreach ($after as $key => $row) {
                    if ($row !== ($before[$key] ?? null)) {
                        $changes[$key] = ['before' => $before[$key] ?? null, 'after' => $row];
                    }
                }
                $impact = [
                    'employees_in_scope' => count($employeeIds),
                    'days_changed' => count($changes),
                    'from' => $from,
                    'status_changes' => array_count_values(array_map(
                        fn ($change) => ($change['before']['status'] ?? 'unrecorded').' to '.$change['after']['status'],
                        array_values(array_filter($changes, fn ($change) => ($change['before']['status'] ?? null) !== $change['after']['status'])),
                    )),
                    'examples' => array_values(array_slice($changes, 0, 10)),
                    'preview' => hash('sha256', json_encode([$entry->id, $employeeIds, $changes], JSON_THROW_ON_ERROR)),
                ];
                if ($preview === null) {
                    return $impact;
                }
                abort_unless(hash_equals($impact['preview'], $preview), 409, 'Attendance impact changed. Preview again before publishing.');
                $entry->update(['status' => 'published']);
                AuditLog::query()->create([
                    'user_id' => $request->user()->id,
                    'action' => 'attendance.schedule.'.($proposed === null ? 'deleted' : ($previous ? 'updated' : 'created')),
                    'model_type' => $schedule::class,
                    'model_id' => $schedule->id,
                    'metadata' => json_encode([
                        'draft_id' => $entry->id,
                        'filed_by' => $entry->filed_by,
                        'old' => $previous,
                        'new' => $proposed === null ? null : $schedule->refresh()->attributesToArray(),
                        'days_changed' => $impact['days_changed'],
                    ], JSON_THROW_ON_ERROR),
                ]);

                return $impact;
            } finally {
                if ($preview === null) {
                    DB::rollBack();
                }
            }
        }, attempts: 3);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $override): array
    {
        $fields = ['am_in', 'am_out', 'pm_in', 'pm_out'];
        $data = $request->validate(array_fill_keys($fields, 'required|date_format:H:i') + [
            'grace_minutes' => 'required|integer|min:0|max:1440',
            'crosses_midnight' => 'required|boolean',
            'effective_from' => 'required|date_format:Y-m-d',
            'effective_to' => 'nullable|date_format:Y-m-d|after_or_equal:effective_from',
        ] + ($override ? ['reason' => 'required|string|max:255'] : []));

        $times = array_map(function (string $field) use ($data): int {
            [$hour, $minute] = explode(':', $data[$field]);

            return (int) $hour * 60 + (int) $minute;
        }, $fields);

        foreach ($times as $index => $time) {
            if ($index === 0) {
                continue;
            }
            $clockTime = $time + ($data['crosses_midnight'] && $time < $times[0] ? 1440 : 0);
            if ($clockTime <= $times[$index - 1]) {
                throw ValidationException::withMessages([$fields[$index] => 'Enter work times in shift order.']);
            }
            $times[$index] = $clockTime;
        }
        if ($data['crosses_midnight'] && $times[3] < 1440) {
            throw ValidationException::withMessages(['crosses_midnight' => 'At least one work time must fall after midnight.']);
        }

        return $data + ['effective_to' => null];
    }
}
