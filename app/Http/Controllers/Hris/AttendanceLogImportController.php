<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Services\AttendanceRecomputer;
use App\Http\Requests\Hris\ImportAttendanceLogRequest;
use App\Jobs\ImportAttendanceLogJob;
use App\Models\AttendanceImport;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceLogImportController
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-hris-resource', 'attendance');

        return Inertia::render('hris/import-attendance-logs', $this->pageData($request));
    }

    public function store(ImportAttendanceLogRequest $request): Response|RedirectResponse
    {
        $file = $request->file('file');
        $hash = hash_file('sha256', $file->getRealPath());
        if ($hash === false) {
            throw ValidationException::withMessages(['file' => 'The log file could not be read.']);
        }
        $storedPath = $file->storeAs(
            'attendance-imports',
            Str::uuid().'.'.$file->getClientOriginalExtension(),
            'local',
        );
        if ($storedPath === false) {
            throw ValidationException::withMessages(['file' => 'The log file could not be stored for processing.']);
        }
        $batch = AttendanceImport::query()->create([
            'file_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'file_sha256' => $hash,
            'uploaded_by' => $request->user()->id,
            'status' => 'processing',
            'imported_at' => now(config('attendance.timezone', 'Asia/Manila')),
        ]);

        ImportAttendanceLogJob::dispatchSync(
            $batch->id,
            $request->user()->id,
            $storedPath,
            $file->getClientOriginalName(),
        );

        return to_route('hris.attendance-logs.index', $request->only(['month', 'assigned', 'unassigned', 'q']));
    }

    public function acknowledge(Request $request, AttendanceImport $batch): RedirectResponse
    {
        Gate::authorize('manage-hris-resource', 'attendance');
        abort_unless($batch->status === 'completed', 409);

        AttendanceImport::query()->whereKey($batch->id)->where('status', 'completed')
            ->whereNull('acknowledged_at')->update([
                'acknowledged_at' => now(),
                'acknowledged_by' => $request->user()->id,
            ]);

        return to_route('hris.attendance-logs.index', ['batch' => $batch->id] + $request->only('month'));
    }

    public function updateExclusion(Request $request, AttendanceImport $batch, AttendanceRecomputer $attendance): RedirectResponse
    {
        Gate::authorize('manage-hris-resource', 'attendance');
        $data = $request->validate([
            'excluded' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $excluded = $request->boolean('excluded');

        DB::transaction(function () use ($request, $batch, $attendance, $excluded, $data): void {
            $batch = AttendanceImport::query()->lockForUpdate()->findOrFail($batch->id);
            abort_unless($batch->status === 'completed', 409);
            if (($batch->excluded_at !== null) === $excluded) {
                return;
            }

            $batch->excluded_at = $excluded ? now() : null;
            $batch->save();

            AttendancePunch::query()->forImport($batch->id)
                ->select(['id', 'machine_user_id', 'punched_at'])
                ->chunkById(1000, fn ($punches) => $attendance->recomputeImport(array_values($punches
                    ->map(fn (AttendancePunch $punch): array => [
                        'machine_user_id' => $punch->machine_user_id,
                        'punched_at' => $punch->punched_at,
                    ])->all())));

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => $excluded ? 'attendance.logs_excluded' : 'attendance.logs_restored',
                'model_type' => AttendanceImport::class,
                'model_id' => $batch->id,
                'metadata' => json_encode(['file_name' => $batch->file_name, 'reason' => $data['reason']], JSON_THROW_ON_ERROR),
            ]);
        }, attempts: 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => $excluded ? 'Attendance import excluded.' : 'Attendance import restored.']);

        $filters = $request->only(['month', 'assigned', 'unassigned', 'q', 'batch']);

        return to_route('hris.attendance-logs.index', $request->filled('month') ? $filters : ['batch' => $batch->id] + $filters);
    }

    /** @return array<string, mixed> */
    private function pageData(Request $request): array
    {
        $filters = $request->validate([
            'batch' => ['sometimes', 'integer', 'min:1'],
            'biometric_id' => ['sometimes', 'integer', 'between:0,4294967295'],
            'unassigned' => ['sometimes', 'in:1'],
            'assigned' => ['sometimes', 'in:1'],
            'month' => ['sometimes', 'required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $id = isset($filters['biometric_id']) ? (int) $filters['biometric_id'] : null;
        $unassigned = isset($filters['unassigned']);
        $assigned = ! $unassigned && isset($filters['assigned']);
        $importId = isset($filters['batch']) ? (int) $filters['batch'] : null;
        $term = trim($filters['q'] ?? '');
        AttendanceImport::query()->where('status', 'processing')
            ->where('updated_at', '<', now()->subHour())->update([
                'status' => 'failed',
                'error_message' => 'Import processing stopped unexpectedly. Please retry the file.',
            ]);
        $latest = AttendanceImport::query()->latest('id')->first();
        $batch = $importId !== null ? AttendanceImport::query()->findOrFail($importId) : $latest;
        $canLink = in_array($request->user()->role?->name, ['HR Office', 'HRMO Head'], true);
        $month = $filters['month'] ?? null;
        if ($month === null && $importId === null) {
            $included = AttendancePunch::query()->included();
            $latestPunch = $latest?->status === 'completed' && $latest->excluded_at === null
                ? (clone $included)->forImport($latest->id)->max('punched_at')
                : null;
            $latestPunch ??= $included->max('punched_at');
            $month = $latestPunch ? substr($latestPunch, 0, 7) : now(config('attendance.timezone'))->format('Y-m');
        }

        $range = $month === null ? null : [$month.'-01 00:00:00', Date::parse($month.'-01')->endOfMonth()->toDateString().' 23:59:59'];
        $monthly = AttendancePunch::query()->included()->when($range, fn ($query) => $query->whereBetween('punched_at', $range));
        $punchQuery = $importId === null ? clone $monthly : AttendancePunch::query()->forImport($importId)
            ->when($range, fn ($query) => $query->whereBetween('punched_at', $range));
        $ownerSql = AttendancePunch::employeeIdSql();
        $matchingIds = (clone $punchQuery)->when($unassigned, fn ($query) => $query->unassigned())
            ->when($assigned, fn ($query) => $query->whereNotNull(DB::raw($ownerSql)));
        if ($term !== '') {
            $employeeSearch = Employee::query()->select('id');
            foreach (preg_split('/[\s,]+/u', $term, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
                $pattern = '%'.$part.'%';
                $employeeSearch->where(fn ($query) => $query->whereLike('first_name', $pattern)
                    ->orWhereLike('last_name', $pattern)->orWhereLike('employee_number', $pattern));
            }
            $matches = (clone $punchQuery)->whereIn(DB::raw($ownerSql), $employeeSearch)->select('machine_user_id');
            $matchingIds->where(fn ($query) => $query->whereIn('machine_user_id', $matches)
                ->orWhereRaw('CAST(machine_user_id AS CHAR) LIKE ?', ['%'.$term.'%']));
        }
        $parameters = ($month === null ? [] : ['month' => $month]) + $request->query();
        $groupIds = $matchingIds->select('machine_user_id')->distinct()->orderBy('machine_user_id')
            ->simplePaginate(20, ['machine_user_id'], 'group_page')->appends($parameters);

        $ids = $groupIds->getCollection()->pluck('machine_user_id');
        $stats = $ids->isEmpty() ? collect() : (clone $punchQuery)->whereIn('machine_user_id', $ids)
            ->selectRaw('machine_user_id, COUNT(*) as punch_count, MIN(punched_at) as first_punch, MAX(punched_at) as last_punch')
            ->selectRaw('MIN('.$ownerSql.') as owner_id, COUNT(DISTINCT '.$ownerSql.') as owner_count, COUNT(*) - COUNT('.$ownerSql.') as unlinked_count')
            ->groupBy('machine_user_id')->get()->keyBy('machine_user_id');
        $employees = $ids->isEmpty() ? collect() : Employee::query()
            ->whereKey($stats->pluck('owner_id')->filter()->values()->all())
            ->get(['id', 'employee_number', 'first_name', 'middle_name', 'last_name', 'suffix'])->keyBy('id');

        $groups = $groupIds->through(function (AttendancePunch $row) use ($stats, $employees): array {
            $group = $stats->get($row->machine_user_id);
            $multipleOwners = (int) data_get($group, 'owner_count', 0) > 1;
            $employee = $multipleOwners ? null : $employees->get((int) data_get($group, 'owner_id'));

            return [
                'biometric_id' => $row->machine_user_id,
                'employee_number' => $employee?->employee_number,
                'name' => $employee?->biometricDisplayName(),
                'multiple_owners' => $multipleOwners,
                'unlinked_count' => (int) data_get($group, 'unlinked_count', 0),
                'punch_count' => (int) data_get($group, 'punch_count', 0),
                'first_punch' => data_get($group, 'first_punch'),
                'last_punch' => data_get($group, 'last_punch'),
            ];
        });

        return [
            'batch' => $batch ? $this->batchSummary($batch) : null,
            'latestImport' => $latest ? $this->batchSummary($latest) : null,
            'completedBatches' => fn () => AttendanceImport::query()->where('status', 'completed')->latest('id')->get(['id', 'file_name', 'excluded_at']),
            'groups' => $groups,
            'canLink' => $canLink,
            'linkCandidates' => fn () => $canLink ? Employee::query()->whereNull('biometric_id')->where('biometric_locked', false)
                ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
                ->select(['id', 'employee_number', 'first_name', 'middle_name', 'last_name', 'suffix'])
                ->withMax('biometricLinks as biometric_last_end', 'effective_to')
                ->get()->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'name' => $employee->biometricDisplayName(),
                    'number' => $employee->employee_number,
                    'last_link_end' => $employee->getAttribute('biometric_last_end'),
                ]) : [],
            'unlinkedCount' => fn () => (clone $monthly)->unassigned()->distinct()->count('machine_user_id'),
            'unassigned' => $unassigned,
            'assigned' => $assigned,
            'month' => $month,
            'q' => $term,
            'selectedId' => $id,
            'punches' => $id === null ? null : (clone $punchQuery)->where('machine_user_id', $id)
                ->orderBy('punched_at')->simplePaginate(50, [
                    'id', 'punched_at', 'device_id', 'punch_state', 'raw_status', 'verify_mode',
                ], 'punch_page')->appends($parameters),
        ];
    }

    /** @return array<string, mixed> */
    private function batchSummary(AttendanceImport $batch): array
    {
        $added = $batch->inserted_count;
        $duplicate = $batch->duplicate_count;
        $invalid = $batch->invalid_count;
        $prefix = 'attendance_workspace.';
        $message = match (true) {
            $batch->status === 'failed' => __($prefix.'import_failed'),
            $batch->status !== 'completed' => __($prefix.'import_processing'),
            $added === 0 && $duplicate > 0 && $invalid === 0 => trans_choice($prefix.'all_duplicates', $duplicate),
            default => ($added > 0 ? trans_choice($prefix.'new_punch_message', $added) : __($prefix.'no_new_punches'))
                .match (true) {
                    $duplicate > 0 && $invalid > 0 => ' '.trans_choice($prefix.'duplicate_invalid', $duplicate, ['invalid' => $invalid]),
                    $duplicate > 0 => ' '.trans_choice($prefix.'duplicate_message', $duplicate),
                    $invalid > 0 => ' '.trans_choice($prefix.'invalid_message', $invalid),
                    default => '',
                },
        };

        $range = $batch->recompute_summary['date_range'] ?? null;

        return $batch->only(['id', 'file_name', 'status', 'total_lines', 'inserted_count', 'duplicate_count', 'invalid_count', 'recompute_summary', 'excluded_at', 'acknowledged_at']) + [
            'invalid_lines' => $batch->invalid_lines ?? [],
            'message' => $message,
            'daily_url' => $range ? route('hris.attendance.daily-punches.index', [
                'start_date' => $range['from'], 'end_date' => $range['to'],
            ], absolute: false) : null,
        ];
    }
}
