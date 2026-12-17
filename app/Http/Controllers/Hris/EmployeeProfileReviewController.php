<?php

namespace App\Http\Controllers\Hris;

use App\Casts\EmployeeIdentifier;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeePrivacyNoticeAcceptance;
use App\Models\EmployeePrivacyNoticeVersion;
use App\Models\EmployeeProfileDraft;
use App\Models\EmployeeProfileRevision as Revision;
use App\Models\Notification;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\EmployeeImportTemplate;
use App\Support\HrisPasswordConfirmation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeProfileReviewController
{
    /** @return list<string> */
    public static function naFields(Employee $employee): array
    {
        $value = self::setting('employee_profile.na_fields');
        $settings = json_decode($value ?? '{}', true);
        $allowed = $settings[$employee->employment_status] ?? [];

        return is_array($allowed) ? array_values(array_intersect(Revision::ALLOW_NA, $allowed)) : [];
    }

    /** @return list<string> */
    public static function eligibilities(): array
    {
        $configured = self::setting('employee_profile.eligibilities');
        $options = $configured === null
            ? config('employee_eligibilities', [])
            : json_decode($configured, true);

        if (! is_array($options)) {
            $options = config()->array('employee_eligibilities');
        }

        $normalized = collect($options)
            ->filter(fn ($option): bool => is_string($option))
            ->map(fn (string $option): string => trim($option))
            ->filter(fn (string $option): bool => $option !== '')
            ->uniqueStrict(fn (string $option): string => mb_strtolower($option))
            ->values()
            ->all();

        return self::orderedEligibilities(array_values($normalized));
    }

    /**
     * @param  list<string>  $options
     * @return list<string>
     */
    private static function orderedEligibilities(array $options): array
    {
        $middle = array_filter($options, fn (string $option): bool => ! in_array(mb_strtolower($option), ['none', 'other'], true));
        natcasesort($middle);

        return ['None', ...array_values($middle), 'Other'];
    }

    private static function employeeDisplayName(Employee $employee): string
    {
        $middle = trim((string) $employee->middle_name);
        $given = implode(' ', array_filter([$employee->first_name, strtoupper($middle) === 'N/A' ? '' : $middle, $employee->suffix]));

        return $employee->last_name.', '.$given;
    }

    public function acceptNotice(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role?->name === 'Employee' && $actor->employee_id !== null, 403);
        $noticeVersionId = $request->validate([
            'privacy_notice_version_id' => ['required', 'integer', 'min:1'],
        ])['privacy_notice_version_id'];

        DB::transaction(function () use ($actor, $noticeVersionId): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($actor->employee_id);
            $notice = EmployeePrivacyNoticeVersion::query()->orderByDesc('version')->first();
            if ($notice === null || $notice->id !== (int) $noticeVersionId
                || ($notice->is_development_placeholder && ! app()->environment(['local', 'testing']))) {
                throw ValidationException::withMessages([
                    'privacy_notice_version_id' => 'Review the current privacy notice before accepting it.',
                ]);
            }

            $acceptance = EmployeePrivacyNoticeAcceptance::query()->firstOrCreate(
                ['employee_id' => $employee->id, 'notice_version_id' => $notice->id],
                ['accepted_at' => now()],
            );
            if ($acceptance->wasRecentlyCreated) {
                AuditLog::query()->create([
                    'user_id' => $actor->id,
                    'action' => 'employee.privacy_notice_accepted',
                    'model_type' => EmployeePrivacyNoticeVersion::class,
                    'model_id' => $notice->id,
                    'metadata' => json_encode(['notice_version' => $notice->version], JSON_THROW_ON_ERROR),
                ]);
            }
        }, attempts: 3);

        return to_route('hris.my-profile');
    }

    public function submit(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role?->name === 'Employee' && $actor->employee_id !== null, 403);
        $noticeVersionId = $request->validate([
            'privacy_notice_version_id' => ['required', 'integer', 'min:1'],
        ])['privacy_notice_version_id'];

        DB::transaction(function () use ($actor, $noticeVersionId): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($actor->employee_id);
            $notice = EmployeePrivacyNoticeVersion::query()->orderByDesc('version')->first();
            if ($notice === null || $notice->id !== (int) $noticeVersionId
                || ($notice->is_development_placeholder && ! app()->environment(['local', 'testing']))) {
                throw ValidationException::withMessages([
                    'privacy_notice_version_id' => 'Review and accept the current privacy notice before submitting.',
                ]);
            }
            if (! EmployeePrivacyNoticeAcceptance::query()->where('employee_id', $employee->id)
                ->where('notice_version_id', $notice->id)->exists()) {
                throw ValidationException::withMessages([
                    'privacy_notice_version_id' => 'Accept the current privacy notice before submitting.',
                ]);
            }

            $draft = EmployeeProfileDraft::query()->find($employee->id);
            $values = $draft->values ?? [];
            $existing = Revision::query()->where('employee_id', $employee->id)
                ->latest('id')->get()->unique('field')->keyBy('field');
            $allowedNa = self::naFields($employee);
            $ready = [];

            foreach (Revision::FIELDS as $field) {
                $status = $existing->get($field)?->status;
                if (! array_key_exists($field, $values) && in_array($status, ['approved', 'superseded', 'submitted'], true)) {
                    continue;
                }
                if ($status === 'submitted') {
                    throw ValidationException::withMessages([$field => 'Wait for the current review before submitting another change to this field.']);
                }
                $value = $values[$field] ?? null;
                $na = $value === 'not_applicable' && in_array($field, $allowedNa, true);
                $detailKey = Revision::DETAILS[$field] ?? null;
                $detail = $detailKey === null ? null : ($values[$detailKey] ?? null);
                if (! $na) {
                    $rules = match ($field) {
                        'birth_date' => ['date_format:Y-m-d', 'before_or_equal:today'],
                        'date_regularized', 'date_of_original_appointment', 'date_of_last_promotion_appointment' => ['date_format:Y-m-d'],
                        'pwd', 'indigenous_people', 'solo_parent' => [Rule::in(['yes', 'no'])],
                        'civil_service_eligibility' => [Rule::in(self::eligibilities())],
                        'tin' => ['string', 'max:64', Rule::notIn(['not_applicable'])],
                        default => ['string', 'max:100', Rule::notIn(['not_applicable'])],
                    };
                    Validator::make([$field => $value], [$field => ['required', ...$rules]])->validate();
                    if (($field === 'civil_service_eligibility' && $value === 'Other') || (in_array($field, ['pwd', 'solo_parent'], true) && $value === 'yes')) {
                        Validator::make([$detailKey => $detail], [$detailKey => ['required', 'string', 'max:255']])->validate();
                    }
                }
                $ready[$field] = ['value' => $value, 'detail' => $detail, 'not_applicable' => $na];
            }

            if ($ready === []) {
                throw ValidationException::withMessages(['profile' => 'There are no draft changes to submit.']);
            }
            foreach ($ready as $field => $submitted) {
                $revision = Revision::query()->create([
                    'employee_id' => $employee->id, 'field' => $field, 'status' => 'submitted',
                    'submitted' => $submitted, 'previous' => $this->current($employee, $field), 'submitted_by' => $actor->id,
                ]);
                $this->audit($actor->id, $revision, 'submitted');
            }
            $employee->forceFill(['profile_review_status' => 'submitted'])->save();
            Notification::forEmployee($employee, $employee, 'profile', 'Profile submitted',
                'Your profile changes were submitted for HR review.');
            $draft?->delete();
        }, attempts: 3);

        return to_route('hris.my-profile');
    }

    public function index(Request $request): Response
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $employees = Employee::query()
            ->whereIn('id', Revision::query()->select('employee_id')->where('status', 'submitted')->distinct())
            ->orderBy('employee_number')->simplePaginate(20)
            ->appends($request->except(['employee_id', 'page']));
        $pageEmployees = $employees->getCollection();
        $employeeIds = $pageEmployees->modelKeys();
        $pendingCounts = $employeeIds === [] ? collect() : Revision::query()
            ->selectRaw('employee_id, COUNT(*) as pending_count')
            ->whereIn('employee_id', $employeeIds)->where('status', 'submitted')
            ->groupBy('employee_id')->pluck('pending_count', 'employee_id');
        $selectedEmployee = $pageEmployees->firstWhere('id', $request->integer('employee_id'));
        $records = $selectedEmployee === null ? [] : Revision::query()->with('employee')
            ->where('employee_id', $selectedEmployee->id)->where('status', 'submitted')->oldest('id')->get()
            ->map(function (Revision $revision) use ($selectedEmployee): array {
                $current = $this->current($revision->employee, $revision->field);

                return [
                    'id' => $revision->id, 'employeeId' => $revision->employee_id, 'employeeNumber' => $selectedEmployee->employee_number,
                    'field' => $revision->field, 'submitted' => $this->display($revision->field, $revision->submitted),
                    'current' => $this->display($revision->field, $current), 'conflict' => $current['value'] !== null && $current !== $revision->submitted,
                    'version' => $this->version($revision, $current),
                ];
            })->all();
        $employees->setCollection($pageEmployees->map(fn (Employee $employee): array => [
            'id' => $employee->id,
            'employeeNumber' => $employee->employee_number,
            'name' => self::employeeDisplayName($employee),
            'pendingCount' => (int) $pendingCounts->get($employee->id, 0),
        ]));

        $auditFilter = $request->string('audit_filter')->toString();
        $auditAction = match ($auditFilter) {
            'accepted' => 'employee.privacy_notice_accepted',
            'versions' => 'employee.privacy_notice_version_created',
            default => null,
        };
        $audit = AuditLog::query()->with('user:id,name')->whereIn('action', [
            'employee.identifier_revealed', 'employee.password_reset', 'employee.sessions_revoked',
            'employee.activation_recovery_used', 'employee.account_deactivated', 'employee.account_reactivation_started',
            'employee.privacy_notice_version_created', 'employee.privacy_notice_accepted',
        ])->when($auditAction, fn ($query) => $query->where('action', $auditAction))
            ->latest('id')->simplePaginate(20, pageName: 'audit_page')->withQueryString();
        $reactivatable = User::query()->where('is_active', false)->whereHas('role', fn ($query) => $query->where('name', 'Employee'))
            ->whereKey($audit->getCollection()->where('action', 'employee.account_deactivated')->pluck('model_id')->all())
            ->pluck('employee_id', 'id');
        $audit->through(fn (AuditLog $entry): array => [
            'id' => $entry->id, 'action' => $entry->action, 'actor' => $entry->user?->name,
            'subjectId' => $entry->model_id, 'subjectType' => class_basename($entry->model_type),
            'at' => $entry->created_at?->toIso8601String(),
            'reactivateEmployeeId' => $entry->action === 'employee.account_deactivated' ? $reactivatable->get($entry->model_id) : null,
            'details' => array_intersect_key(json_decode($entry->metadata ?? '{}', true) ?: [],
                array_flip(['field', 'revision_id', 'sessions_revoked', 'reason', 'fallback', 'notice_version'])),
        ]);
        $latestNotice = EmployeePrivacyNoticeVersion::query()->orderByDesc('version')->first();
        $noticeHistory = EmployeePrivacyNoticeVersion::query()->with('creator:id,name')
            ->latest('version')->get()
            ->map(fn ($notice): array => [
                'version' => $notice->version,
                'content' => $notice->content,
                'isDevelopmentPlaceholder' => $notice->is_development_placeholder,
                'createdBy' => $notice->creator?->name,
                'createdAt' => $notice->created_at?->toIso8601String(),
            ])->all();

        return Inertia::render('hris/employee-profile-review', [
            'employees' => $employees,
            'selectedEmployee' => $selectedEmployee === null ? null : [
                'id' => $selectedEmployee->id,
                'employeeNumber' => $selectedEmployee->employee_number,
                'name' => trim(implode(' ', array_filter([
                    $selectedEmployee->first_name, $selectedEmployee->middle_name,
                    $selectedEmployee->last_name, $selectedEmployee->suffix,
                ]))),
            ],
            'records' => $records, 'audit' => $audit,
            'auditFilter' => $auditAction === null ? 'all' : $auditFilter,
            'settings' => [
                'statuses' => $this->employmentStatuses(),
                'eligibleFields' => Revision::ALLOW_NA,
                'eligibilities' => self::eligibilities(),
                'na_fields' => json_decode(self::setting('employee_profile.na_fields') ?? '{}', true) ?: [],
                'privacy_notice' => $latestNotice->content
                    ?? self::setting('employee_profile.privacy_notice') ?? '',
                'privacy_notice_version' => $latestNotice?->version,
                'privacy_notice_is_placeholder' => $latestNotice->is_development_placeholder ?? false,
                'privacy_notice_history' => $noticeHistory,
                'allow_development_placeholder' => app()->environment(['local', 'testing']),
            ],
        ]);
    }

    public function editPrivacyNotice(Request $request): Response
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);

        $latestNotice = EmployeePrivacyNoticeVersion::query()->orderByDesc('version')->first();
        $history = EmployeePrivacyNoticeVersion::query()->with('creator:id,name')
            ->latest('version')->limit(20)->get()
            ->map(fn ($notice): array => [
                'version' => $notice->version,
                'content' => $notice->content,
                'isDevelopmentPlaceholder' => $notice->is_development_placeholder,
                'createdBy' => $notice->creator?->name,
                'createdAt' => $notice->created_at?->toIso8601String(),
            ])->all();

        return Inertia::render('hris/privacy-notice-settings', [
            'notice' => [
                'content' => $latestNotice->content
                    ?? self::setting('employee_profile.privacy_notice') ?? '',
                'version' => $latestNotice?->version,
                'isPlaceholder' => $latestNotice->is_development_placeholder ?? false,
            ],
            'history' => $history,
            'allowDevelopmentPlaceholder' => app()->environment(['local', 'testing']),
        ]);
    }

    public function updatePrivacyNotice(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role?->name === 'HRMO Head', 403);

        $data = $request->validate([
            'privacy_notice' => ['required', 'string', 'max:4000'],
            'privacy_notice_is_placeholder' => ['sometimes', 'boolean'],
        ]);
        $content = trim($data['privacy_notice']);
        if ($content === '') {
            throw ValidationException::withMessages([
                'privacy_notice' => 'Enter the approved employee privacy notice before publishing.',
            ]);
        }
        $isPlaceholder = (bool) ($data['privacy_notice_is_placeholder'] ?? false);
        if ($isPlaceholder && ! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages([
                'privacy_notice_is_placeholder' => 'Development placeholders may only be published in local or test environments.',
            ]);
        }

        DB::transaction(function () use ($actor, $content, $isPlaceholder): void {
            $this->publishPrivacyNotice($actor, $content, $isPlaceholder);
            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'employee.profile_settings_updated',
            ]);
        });

        return to_route('hris.profile-review.privacy-notice');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'na_fields' => ['sometimes', 'array'],
            'na_fields.*' => ['array'],
            'na_fields.*.*' => [Rule::in(Revision::ALLOW_NA)],
            'eligibilities' => ['sometimes', 'array', 'min:2', 'max:200'],
            'eligibilities.*' => ['required', 'string', 'max:255'],
            'privacy_notice' => ['nullable', 'string', 'max:4000'],
            'privacy_notice_is_placeholder' => ['sometimes', 'boolean'],
        ]);
        if (array_diff(array_keys($data['na_fields'] ?? []), $this->employmentStatuses()) !== []) {
            throw ValidationException::withMessages(['na_fields' => 'Use an existing employment status.']);
        }
        if (isset($data['eligibilities'])) {
            $options = collect($request->array('eligibilities'))
                ->map(fn (string $option): string => trim($option))
                ->filter(fn (string $option): bool => $option !== '')
                ->values();
            $normalized = $options->map(fn (string $option): string => mb_strtolower($option));
            if ($normalized->uniqueStrict()->count() !== $options->count()) {
                throw ValidationException::withMessages(['eligibilities' => 'Eligibility options must be unique.']);
            }
            if (! $options->contains('None') || ! $options->contains('Other')) {
                throw ValidationException::withMessages(['eligibilities' => 'Keep both None and Other in the eligibility list.']);
            }
            $data['eligibilities'] = self::orderedEligibilities(array_values($options->all()));
        }
        $content = trim((string) ($data['privacy_notice'] ?? ''));
        $isPlaceholder = (bool) ($data['privacy_notice_is_placeholder'] ?? false);
        if ($isPlaceholder && $content === '') {
            throw ValidationException::withMessages([
                'privacy_notice' => 'Enter the development placeholder notice before marking it.',
            ]);
        }
        if ($isPlaceholder && ! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages([
                'privacy_notice_is_placeholder' => 'Development placeholders may only be published in local or test environments.',
            ]);
        }
        DB::transaction(function () use ($actor, $data, $content, $isPlaceholder): void {
            $settings = [];
            if (isset($data['na_fields'])) {
                $settings['employee_profile.na_fields'] = json_encode($data['na_fields'], JSON_THROW_ON_ERROR);
            }
            if (isset($data['eligibilities'])) {
                $settings['employee_profile.eligibilities'] = json_encode($data['eligibilities'], JSON_THROW_ON_ERROR);
            }
            foreach ($settings as $key => $value) {
                SystemSetting::query()->updateOrCreate(['key' => $key], [
                    'value' => $value, 'category' => 'employee_profile', 'is_active' => true,
                ]);
            }
            $this->publishPrivacyNotice($actor, $content, $isPlaceholder);
            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'employee.profile_settings_updated',
            ]);
        });

        return to_route('hris.profile-review.index');
    }

    private function publishPrivacyNotice(User $actor, string $content, bool $isPlaceholder): void
    {
        if ($content === '') {
            return;
        }

        $latest = EmployeePrivacyNoticeVersion::query()->orderByDesc('version')->first();
        if ($latest !== null && $latest->content === $content
            && $latest->is_development_placeholder === $isPlaceholder) {
            return;
        }

        $notice = EmployeePrivacyNoticeVersion::query()->create([
            'version' => ($latest->version ?? 0) + 1,
            'content' => $content,
            'is_development_placeholder' => $isPlaceholder,
            'created_by' => $actor->id,
        ]);
        SystemSetting::query()->updateOrCreate(['key' => 'employee_profile.privacy_notice'], [
            'value' => $content, 'category' => 'employee_profile', 'is_active' => true,
        ]);
        AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'employee.privacy_notice_version_created',
            'model_type' => EmployeePrivacyNoticeVersion::class,
            'model_id' => $notice->id,
            'metadata' => json_encode(['notice_version' => $notice->version], JSON_THROW_ON_ERROR),
        ]);
    }

    private static function setting(string $key): ?string
    {
        return SystemSetting::query()->where('key', $key)->where('is_active', true)->value('value');
    }

    /** @return list<string> */
    private function employmentStatuses(): array
    {
        return array_values(collect(['active', 'inactive', 'job order', 'on leave', 'terminated'])
            ->merge(app(EmployeeImportTemplate::class)->statuses())
            ->merge(Employee::query()->distinct()->pluck('employment_status'))
            ->filter(fn ($status): bool => is_string($status) && $status !== '')->unique()->all());
    }

    public function decide(Request $request, Revision $revision): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['use_submitted', 'keep_existing', 'return'])],
            'version' => ['required', 'string', 'size:64'],
            'reason' => ['required_if:decision,return', 'nullable', 'string', 'max:1000'],
        ]);
        HrisPasswordConfirmation::require($request);

        DB::transaction(function () use ($actor, $revision, $data): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($revision->employee_id);
            $revision = Revision::query()->lockForUpdate()->findOrFail($revision->id);
            $this->resolveRevision($actor, $employee, $revision, $data);
            $this->recordProfileApprovalIfComplete($actor, $employee);
        }, attempts: 3);

        return to_route('hris.profile-review.index');
    }

    public function decideBatch(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'decisions' => ['required', 'array', 'min:1', 'max:20'],
            'decisions.*.revision_id' => ['required', 'integer', 'distinct'],
            'decisions.*.decision' => ['required', Rule::in(['use_submitted', 'keep_existing', 'return'])],
            'decisions.*.version' => ['required', 'string', 'size:64'],
            'decisions.*.reason' => ['required_if:decisions.*.decision,return', 'nullable', 'string', 'max:1000'],
        ]);
        HrisPasswordConfirmation::require($request);

        DB::transaction(function () use ($actor, $data): void {
            $decisions = $data['decisions'];
            $reasons = array_map(fn (array $decision) => $decision['reason'] ?? '', $decisions);
            if (count(array_unique(array_column($decisions, 'decision'))) !== 1
                || count(array_unique($reasons)) !== 1) {
                throw ValidationException::withMessages([
                    'decisions' => 'Use one decision and one reason for a single employee batch.',
                ]);
            }
            $revisionIds = array_map(intval(...), array_column($decisions, 'revision_id'));
            $revisionCount = Revision::query()->whereIntegerInRaw('id', $revisionIds)->count();
            $employeeIds = Revision::query()->whereIntegerInRaw('id', $revisionIds)
                ->distinct()->orderBy('employee_id')->pluck('employee_id');
            abort_if($revisionCount !== count($revisionIds), 404);
            if ($employeeIds->count() !== 1) {
                throw ValidationException::withMessages([
                    'decisions' => 'Review one employee at a time.',
                ]);
            }
            $employees = Employee::query()->whereIntegerInRaw('id', $employeeIds->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $revisions = Revision::query()->whereIntegerInRaw('id', $revisionIds)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($decisions as $decision) {
                $revision = $revisions->get((int) $decision['revision_id']);
                abort_if($revision === null, 404);
                $employee = $employees->get($revision->employee_id);
                abort_if($employee === null, 404);
                $this->resolveRevision($actor, $employee, $revision, $decision);
            }

            foreach ($employees as $employee) {
                $this->recordProfileApprovalIfComplete($actor, $employee);
            }
        }, attempts: 3);

        return to_route('hris.profile-review.index');
    }

    /**
     * @param  array{decision:string, version:string, reason?:string|null}  $data
     */
    private function resolveRevision(User $actor, Employee $employee, Revision $revision, array $data): void
    {
        $current = $this->current($employee, $revision->field);
        abort_unless($revision->status === 'submitted' && hash_equals($this->version($revision, $current), $data['version']), 409, 'The employee record changed. Reload the review and try again.');
        $status = match ($data['decision']) {
            'use_submitted' => 'approved',
            'keep_existing' => 'superseded',
            'return' => 'returned',
            default => throw ValidationException::withMessages(['decision' => 'Choose a valid decision.']),
        };
        if ($status === 'superseded' && $current['value'] === null) {
            throw ValidationException::withMessages(['decision' => 'There is no existing value to keep.']);
        }
        $submitted = $revision->submitted;
        if ($status === 'approved') {
            if ($submitted['not_applicable'] && ! in_array($revision->field, self::naFields($employee), true)) {
                throw ValidationException::withMessages(['decision' => 'The current employment status does not allow N/A for this field.']);
            }
            $value = $submitted['not_applicable'] ? null : $submitted['value'];
            $attributes = match ($revision->field) {
                'pwd', 'indigenous_people' => [$revision->field => $value === 'yes' ? 'Y' : null],
                'solo_parent' => ['solo_parent_id_number' => $value === 'yes' ? $submitted['detail'] : null],
                'civil_service_eligibility' => [$revision->field => $value === 'Other' ? $submitted['detail'] : $value],
                default => [$revision->field => $value],
            };
            $employee->fill($attributes)->save();
        }
        $revision->update([
            'status' => $status, 'previous' => $current,
            'resolved' => match ($status) {
                'approved' => $submitted, 'superseded' => $current, default => null
            },
            'reviewed_by' => $actor->id, 'reviewed_at' => now(),
            'reason' => $status === 'returned' ? ($data['reason'] ?? null) : null,
        ]);
        $this->audit($actor->id, $revision, $status);
    }

    private function recordProfileApprovalIfComplete(User $actor, Employee $employee): void
    {
        $latest = Revision::query()->where('employee_id', $employee->id)
            ->latest('id')->get(['field', 'status'])->unique('field');
        $status = match (true) {
            $latest->contains('status', 'returned') => 'returned',
            $latest->contains('status', 'submitted') => 'submitted',
            count(Revision::FIELDS) === $latest->count() => 'approved',
            default => 'incomplete',
        };
        $changed = $employee->profile_review_status !== $status;
        $employee->forceFill(['profile_review_status' => $status])->save();

        if ($changed && $status === 'returned') {
            Notification::forEmployee($employee, $employee, 'profile', 'Profile changes returned',
                'HR returned one or more fields. Open My HR Profile to review the requested changes.');
        }

        if ($status === 'approved') {
            if ($changed) {
                Notification::forEmployee($employee, $employee, 'profile', 'Profile approved',
                    'HR approved your profile. Open My HR Profile to review your record.');
            }
            AuditLog::query()->firstOrCreate([
                'action' => 'employee.profile_approved',
                'model_type' => Employee::class,
                'model_id' => $employee->id,
            ], ['user_id' => $actor->id]);
        }
    }

    /** @return array{value: mixed, detail: mixed, not_applicable: bool} */
    private function current(Employee $employee, string $field): array
    {
        $value = match ($field) {
            'birth_date', 'date_regularized', 'date_of_original_appointment', 'date_of_last_promotion_appointment' => $employee->getAttribute($field)?->format('Y-m-d'),
            'pwd', 'indigenous_people' => $employee->getAttribute($field) === 'Y' ? 'yes' : null,
            'solo_parent' => $employee->solo_parent_id_number === null ? null : 'yes',
            default => $employee->getAttribute($field),
        };

        return ['value' => $value, 'detail' => $field === 'solo_parent' ? $employee->solo_parent_id_number : null, 'not_applicable' => false];
    }

    /** @param array{value: mixed, detail: mixed, not_applicable: bool} $value */
    private function display(string $field, array $value): ?string
    {
        if ($value['not_applicable']) {
            return 'N/A';
        }
        if (in_array($field, ['tin', 'gsis_bp_number'], true)) {
            return EmployeeIdentifier::mask($value['value']);
        }
        if ($value['detail'] !== null) {
            return $value['value'].' · '.(in_array($field, ['pwd', 'solo_parent'], true) ? EmployeeIdentifier::mask($value['detail']) : $value['detail']);
        }

        return $value['value'];
    }

    /** @param array<string, mixed> $current */
    private function version(Revision $revision, array $current): string
    {
        return hash_hmac('sha256', json_encode([$revision->id, $current], JSON_THROW_ON_ERROR), config('app.key'));
    }

    private function audit(int $actor, Revision $revision, string $status): void
    {
        AuditLog::query()->create([
            'user_id' => $actor, 'action' => 'employee.profile_field_'.$status,
            'model_type' => Revision::class, 'model_id' => $revision->id,
            'metadata' => json_encode(['employee_id' => $revision->employee_id, 'field' => $revision->field], JSON_THROW_ON_ERROR),
        ]);
    }
}
