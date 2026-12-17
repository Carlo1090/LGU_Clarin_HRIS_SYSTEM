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

file_put_contents($credentialsFile, json_encode($credentials, JSON_THROW_ON_ERROR));
