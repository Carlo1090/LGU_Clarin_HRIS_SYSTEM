<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Hris\AccountInvitationController;
use App\Http\Controllers\Hris\AttendanceCorrectionController;
use App\Http\Controllers\Hris\AttendanceLogImportController;
use App\Http\Controllers\Hris\BiometricLinkController;
use App\Http\Controllers\Hris\DailyPunchController;
use App\Http\Controllers\Hris\DailyTimeRecordController;
use App\Http\Controllers\Hris\EmployeeCredentialController;
use App\Http\Controllers\Hris\EmployeeIdentifierRevealController;
use App\Http\Controllers\Hris\EmployeeImportController;
use App\Http\Controllers\Hris\EmployeeProfileDraftController;
use App\Http\Controllers\Hris\EmployeeProfileReviewController;
use App\Http\Controllers\Hris\HrisResourceController;
use App\Http\Controllers\Hris\LeaveAdministrationController;
use App\Http\Controllers\Hris\LeaveApplicationController;
use App\Http\Controllers\Hris\LeaveCreditsController;
use App\Http\Controllers\Hris\LeaveReviewController;
use App\Http\Controllers\Hris\MonthlyAttendanceReportController;
use App\Http\Controllers\Hris\PortalController;
use App\Http\Controllers\Hris\RolePermissionsController;
use App\Http\Controllers\Hris\TravelRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Middleware\EnsureHrisAccountReady;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');
Route::post('/assistant', AssistantController::class)->middleware('throttle:10,1')->name('assistant');

Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('auth/google', [GoogleLoginController::class, 'redirect'])->name('google.redirect');
    Route::get('auth/google/callback', [GoogleLoginController::class, 'callback'])->name('google.callback');
});

Route::get('hris/my-profile', [HrisResourceController::class, 'myProfile'])
    ->middleware(['auth', EnsureHrisAccountReady::class.':verify-legacy'])->name('hris.my-profile');
Route::patch('hris/my-profile/draft', [EmployeeProfileDraftController::class, 'update'])
    ->middleware(['auth', EnsureHrisAccountReady::class])->name('hris.my-profile.draft');
Route::delete('hris/my-profile/draft/{field}', [EmployeeProfileDraftController::class, 'destroy'])
    ->middleware(['auth', EnsureHrisAccountReady::class])->name('hris.my-profile.draft.discard');
Route::post('hris/my-profile/privacy-notice', [EmployeeProfileReviewController::class, 'acceptNotice'])
    ->middleware(['auth', EnsureHrisAccountReady::class])->name('hris.my-profile.privacy-notice');
Route::post('hris/my-profile/submit', [EmployeeProfileReviewController::class, 'submit'])
    ->middleware(['auth', EnsureHrisAccountReady::class])->name('hris.my-profile.submit');
Route::post('hris/employees/{employee}/identifiers/{field}', EmployeeIdentifierRevealController::class)
    ->whereNumber('employee')->whereIn('field', ['tin', 'gsis_bp_number'])
    ->middleware(['auth', EnsureHrisAccountReady::class, 'throttle:10,1'])->name('hris.employee.identifier.reveal');

Route::middleware(['auth', EnsureHrisAccountReady::class.':verify-legacy'])->group(function () {
    Route::get('hris/profile-review', [EmployeeProfileReviewController::class, 'index'])->name('hris.profile-review.index');
    Route::put('hris/profile-review/settings', [EmployeeProfileReviewController::class, 'updateSettings'])->name('hris.profile-review.settings');
    Route::get('hris/profile-review/privacy-notice', [EmployeeProfileReviewController::class, 'editPrivacyNotice'])
        ->name('hris.profile-review.privacy-notice');
    Route::put('hris/profile-review/privacy-notice', [EmployeeProfileReviewController::class, 'updatePrivacyNotice'])
        ->name('hris.profile-review.privacy-notice.update');
    Route::post('hris/profile-review/{revision}', [EmployeeProfileReviewController::class, 'decide'])
        ->whereNumber('revision')->middleware('throttle:20,1')->name('hris.profile-review.decide');
    Route::post('hris/profile-review/batch', [EmployeeProfileReviewController::class, 'decideBatch'])
        ->middleware('throttle:20,1')->name('hris.profile-review.batch');
    Route::post('hris/profile-review/{revision}/reveal', [EmployeeIdentifierRevealController::class, 'submitted'])
        ->whereNumber('revision')->middleware('throttle:10,1')->name('hris.profile-review.reveal');
    Route::post('hris/employees/{employee}/deactivate', [EmployeeCredentialController::class, 'deactivate'])
        ->whereNumber('employee')->middleware('throttle:10,1')->name('hris.employees.deactivate');
    Route::post('hris/employees/{employee}/reactivate', [EmployeeCredentialController::class, 'reactivate'])
        ->whereNumber('employee')->middleware('throttle:10,1')->name('hris.employees.reactivate');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('hris/plantilla-items/template', [HrisResourceController::class, 'downloadPlantillaWorkbook'])->name('hris.plantilla.template');

    Route::post('hris/account-invitations', [AccountInvitationController::class, 'store'])
        ->middleware(['password.confirm', 'throttle:6,1'])->name('hris.invitations.store');
    Route::get('hris/employees/import', [EmployeeImportController::class, 'create'])->name('hris.employees.import');
    Route::get('hris/employees/import/template', [EmployeeImportController::class, 'downloadTemplate'])->name('hris.employees.import.template');
    Route::put('hris/employees/import/template', [EmployeeImportController::class, 'updateTemplate'])->name('hris.employees.import.template.update');
    Route::post('hris/employees/import/preview', [EmployeeImportController::class, 'preview'])->name('hris.employees.import.preview');
    Route::post('hris/employees/import', [EmployeeImportController::class, 'store'])->name('hris.employees.import.store');
    Route::post('hris/employees/{employee}/reset-password', [EmployeeCredentialController::class, 'resetPassword'])
        ->middleware('throttle:10,1')->whereNumber('employee')->name('hris.employees.password.reset');

    Route::prefix('hris')->name('hris.')->group(function () {
        require app_path('Attendance/routes.php');

        Route::get('portal/{page}', PortalController::class)
            ->whereIn('page', ['my-profile', 'my-attendance', 'my-leave-credits', 'my-leave-requests', 'my-travel-requests', 'my-payslips', 'staffing', 'plantilla-summary'])
            ->name('portal');
        Route::post('portal/my-leave-requests', [PortalController::class, 'submitLeave'])
            ->name('portal.leave.store');
        Route::get('leave-applications/create', [LeaveApplicationController::class, 'create'])
            ->name('leave-applications.create');
        Route::post('leave-applications/on-behalf', [LeaveApplicationController::class, 'store'])
            ->name('leave-applications.on-behalf');
        Route::post('leave-applications/quote', [LeaveApplicationController::class, 'quote'])->name('leave.quote');
        Route::post('portal/my-travel-requests', [TravelRequestController::class, 'store'])->name('portal.travel.store');
        Route::post('travel-requests/on-behalf', [TravelRequestController::class, 'store'])->name('travel-requests.on-behalf');
        Route::post('travel-requests/{travel}/recommend', [TravelRequestController::class, 'recommend'])->name('travel-requests.recommend');
        Route::post('travel-requests/{travel}/review', [TravelRequestController::class, 'review'])->name('travel-requests.review');
        Route::post('travel-requests/{travel}/cancel', [TravelRequestController::class, 'cancel'])->name('travel-requests.cancel');
        Route::post('leave-applications/{leave}/recommend', [LeaveReviewController::class, 'recommend'])->name('leave.recommend');
        Route::post('leave-applications/{leave}/cancel', [LeaveReviewController::class, 'cancel'])->name('leave.cancel');
        Route::get('leave-administration', [LeaveAdministrationController::class, 'index'])->name('leave.administration');
        Route::get('roles', [RolePermissionsController::class, 'index'])->name('roles.permissions');
        Route::patch('roles/{role}/permissions', [RolePermissionsController::class, 'update'])->whereNumber('role')->name('roles.permissions.update');
        Route::get('leave/credits', [LeaveCreditsController::class, 'index'])->name('leave.credits.index');
        Route::post('leave/credits/accrual', [LeaveCreditsController::class, 'accrue'])->name('leave.credits.accrue');
        Route::get('leave/credits/{employee}', [LeaveCreditsController::class, 'show'])->whereNumber('employee')->name('leave.credits.show');
        Route::patch('leave/credits/{employee}/eligibility', [LeaveCreditsController::class, 'eligibility'])->whereNumber('employee')->name('leave.credits.eligibility');
        Route::post('leave/credits/{employee}/adjustments', [LeaveCreditsController::class, 'adjust'])->whereNumber('employee')->name('leave.credits.adjust');
        Route::patch('leave-administration/day-types/{code}', [LeaveAdministrationController::class, 'saveDayType'])->name('leave.day-types.save');
        Route::patch('leave-administration/workweek', [LeaveAdministrationController::class, 'saveWorkweek'])->name('leave.workweek.save');
        Route::patch('leave-administration/entitlements/{code}', [LeaveAdministrationController::class, 'saveEntitlement'])->name('leave.entitlements.save');
        Route::post('leave-administration/holidays', [LeaveAdministrationController::class, 'saveHoliday'])->name('leave.holidays.save');
        Route::delete('leave-administration/holidays/{holiday}', [LeaveAdministrationController::class, 'removeHoliday'])->whereNumber('holiday')->name('leave.holidays.remove');
        Route::post('leave-administration/adjustments', [LeaveAdministrationController::class, 'adjust'])->name('leave.adjust');
        Route::post('leave-applications/{leave}/review', LeaveReviewController::class)->name('leave.review');
        Route::get('attendance/logs', [AttendanceLogImportController::class, 'index'])->name('attendance-logs.index');
        Route::post('attendance/logs', [AttendanceLogImportController::class, 'store'])->name('attendance-logs.store');
        Route::patch('attendance/logs/{batch}/acknowledgement', [AttendanceLogImportController::class, 'acknowledge'])->whereNumber('batch')->name('attendance-logs.acknowledge');
        Route::patch('attendance/logs/{batch}/exclusion', [AttendanceLogImportController::class, 'updateExclusion'])->whereNumber('batch')->name('attendance-logs.exclusion');
        Route::get('attendance/daily-punches', [DailyPunchController::class, 'index'])->name('attendance.daily-punches.index');
        Route::get('attendance/daily-punches/export', [DailyPunchController::class, 'export'])->name('attendance.daily-punches.export');
        Route::get('attendance/monthly-report', [MonthlyAttendanceReportController::class, 'index'])->name('attendance-report.index');
        Route::put('attendance/monthly-report/{employee}/clock-in-rule', [MonthlyAttendanceReportController::class, 'saveRule'])->whereNumber('employee')->name('attendance-report.clock-in-rule.update');
        Route::put('employees/{employee}/biometric-id', BiometricLinkController::class)->whereNumber('employee')->name('employees.biometric-id.update');
        Route::get('employees/{employee}/biometric-id/history', [BiometricLinkController::class, 'history'])->whereNumber('employee')->name('employees.biometric-id.history');
        Route::patch('employees/{employee}/biometric-id/lock', [BiometricLinkController::class, 'setLock'])->whereNumber('employee')->name('employees.biometric-id.lock');
        Route::patch('attendance/dtr/mayor', [DailyTimeRecordController::class, 'updateMayor'])->name('attendance.dtr.mayor.update');
        Route::get('attendance/dtr/{employee}', DailyTimeRecordController::class)->whereNumber('employee')->name('attendance.dtr');
        Route::get('attendance/corrections', [AttendanceCorrectionController::class, 'index'])->name('attendance-corrections.index');
        Route::post('attendance/corrections', [AttendanceCorrectionController::class, 'store'])->name('attendance-corrections.store');
        Route::post('attendance/corrections/{correction}/review', [AttendanceCorrectionController::class, 'review'])->name('attendance-corrections.review');
        Route::post('attendance/corrections/{correction}/withdraw', [AttendanceCorrectionController::class, 'withdraw'])->name('attendance-corrections.withdraw');
        Route::get('attendance-corrections', fn () => to_route('hris.attendance-corrections.index', request()->query()));
        Route::post('attendance-corrections', [AttendanceCorrectionController::class, 'store']);
        Route::post('attendance-corrections/{correction}/review', [AttendanceCorrectionController::class, 'review']);
        Route::redirect('/', '/hris/departments')->name('index');
        Route::get('{resource}', [HrisResourceController::class, 'index'])
            ->whereIn('resource', ['roles', 'departments', 'positions', 'plantilla-items', 'employees', 'attendance', 'leave-types', 'leave-applications', 'payroll-periods', 'payrolls', 'announcements', 'system-settings'])
            ->name('resources.index');
        Route::post('{resource}', [HrisResourceController::class, 'store'])
            ->whereIn('resource', ['roles', 'departments', 'positions', 'plantilla-items', 'employees', 'attendance', 'leave-types', 'leave-applications', 'payroll-periods', 'payrolls', 'announcements', 'system-settings'])
            ->name('resources.store');
        Route::put('{resource}/{record}', [HrisResourceController::class, 'update'])
            ->whereIn('resource', ['roles', 'departments', 'positions', 'plantilla-items', 'employees', 'attendance', 'leave-types', 'leave-applications', 'payroll-periods', 'payrolls', 'announcements', 'system-settings'])
            ->whereNumber('record')
            ->name('resources.update');
        Route::delete('{resource}/{record}', [HrisResourceController::class, 'destroy'])
            ->whereIn('resource', ['roles', 'departments', 'positions', 'plantilla-items', 'employees', 'attendance', 'leave-types', 'leave-applications', 'payroll-periods', 'payrolls', 'announcements', 'system-settings'])
            ->whereNumber('record')
            ->name('resources.destroy');
    });
});

require __DIR__.'/settings.php';
