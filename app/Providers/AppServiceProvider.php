<?php

namespace App\Providers;

use App\Attendance\Contracts\EmployeeDirectory;
use App\Attendance\Services\PunchClassifier;
use App\Attendance\Support\HrisEmployeeDirectory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EmployeeDirectory::class, HrisEmployeeDirectory::class);
        $this->app->bind(PunchClassifier::class, fn () => new PunchClassifier(
            duplicateWindowSeconds: config('attendance.duplicate_window_seconds'),
            amInHoursBefore: config('attendance.classifier.am_in_hours_before'),
            pmOutHoursAfter: config('attendance.classifier.pm_out_hours_after'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $access = [
            'Employee' => [],
            'HR Office' => ['departments', 'positions', 'plantilla-items', 'employees', 'attendance', 'leave-types', 'leave-applications', 'vacancies', 'applicants', 'evaluation-periods', 'performance-reviews', 'announcements'],
            'HRMO Head' => ['departments', 'positions', 'plantilla-items', 'employees', 'attendance', 'leave-types', 'leave-applications', 'payroll-periods', 'payrolls', 'vacancies', 'applicants', 'evaluation-periods', 'performance-reviews', 'privacy-requests', 'privacy-incidents', 'announcements', 'system-settings'],
        ];
        $manage = [
            'HR Office' => $access['HR Office'],
            'HRMO Head' => $access['HRMO Head'],
        ];

        Gate::define('view-hris-resource', fn (User $user, string $resource): bool => in_array($resource, $access[$user->role?->name] ?? [], true) || in_array('*', $access[$user->role?->name] ?? [], true));
        Gate::define('manage-attendance-schedules', fn (User $user): bool => in_array($user->role?->name, ['HR Office', 'HRMO Head'], true));
        Gate::define('manage-hris-resource', fn (User $user, string $resource): bool => ! in_array($resource, ['roles', 'departments'], true)
            && (in_array($resource, $manage[$user->role?->name] ?? [], true) || in_array('*', $manage[$user->role?->name] ?? [], true)));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
