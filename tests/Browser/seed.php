<?php

use App\Models\Employee;
use App\Models\EmployeeProfileRevision;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$credentialsFile = getenv('HRIS_SMOKE_CREDENTIALS');
if (! $app->environment('testing') || config('database.default') !== 'sqlite' || ! $credentialsFile) {
    throw new RuntimeException('Browser fixtures require a disposable SQLite test environment.');
}

$credentials = [];
foreach (['head' => 'HRMO Head', 'office' => 'HR Office', 'employee' => 'Employee'] as $key => $role) {
    $employee = Employee::factory()->create([
        'first_name' => 'Synthetic',
        'last_name' => ucfirst($key),
        'employee_number' => 'AUDIT-'.strtoupper($key),
        'appointment_status' => 'P',
        'profile_review_status' => 'approved',
    ]);
    $password = 'Browser fixture '.bin2hex(random_bytes(16));
    $account = User::factory()->for($employee)->create([
        'email' => $key.'@example.test',
        'role_id' => Role::query()->where('name', $role)->value('id'),
        'password' => $password,
    ]);
    $employee->forceFill(['user_id' => $account->id])->save();
    if ($key === 'employee') {
        EmployeeProfileRevision::query()->create([
            'employee_id' => $employee->id,
            'field' => 'gsis_bp_number',
            'status' => 'approved',
            'submitted' => ['value' => 'SYNTHETIC-APPROVED', 'detail' => null, 'not_applicable' => false],
            'submitted_by' => $account->id,
        ]);
    }
    $credentials[$key] = ['login' => $account->email, 'password' => $password];
}

$recorder = User::query()->where('email', $credentials['head']['login'])->sole();
foreach ([
    ['BIO-QA-01', 'ALEX', 'REYES', 9920, false, '2026-12-01 00:00:00'],
    ['BIO-QA-02', 'ANA', 'MENDOZA', 9905, true, '2026-12-20 00:00:00'],
    ['BIO-QA-03', 'ALPHA', 'SYNTHETIC', null, false, null],
] as [$number, $first, $last, $id, $locked, $start]) {
    $employee = Employee::factory()->create([
        'employee_number' => $number, 'first_name' => $first, 'middle_name' => null,
        'last_name' => $last, 'suffix' => null, 'biometric_id' => $id, 'biometric_locked' => $locked,
        'date_hired' => '2020-01-01',
    ]);
    if ($id !== null) {
        $employee->biometricLinks()->create(['biometric_id' => $id, 'recorded_by' => $recorder->id, 'effective_from' => $start]);
    }
}

file_put_contents($credentialsFile, json_encode($credentials, JSON_THROW_ON_ERROR));
