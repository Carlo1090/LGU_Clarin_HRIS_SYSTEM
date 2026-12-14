<?php

namespace Database\Seeders;

use App\Leave\LeaveLedger;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoLeaveSeeder extends Seeder
{
    public function run(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (! app()->environment(['local', 'leave-demo']) || ! config('leave.demo') || DB::connection()->getDriverName() !== 'sqlite'
            || ! str_starts_with(basename($database), 'clarin-leave-demo')) {
            throw new RuntimeException('Use a dedicated local clarin-leave-demo SQLite database with LEAVE_DEMO_FORMS enabled.');
        }

        DB::transaction(function (): void {
            $office = Department::firstOrCreate(['code' => 'DEMO-LEAVE-OFFICE'], ['name' => 'Fictional Cedar Office']);
            $position = Position::firstOrCreate(['code' => 'DEMO-LEAVE-CLERK'], [
                'department_id' => $office->id, 'title' => 'Demo Records Clerk', 'job_grade' => 'SG-4', 'is_active' => true,
            ]);
            $this->account('head', 'HRMO Head');
            $this->account('reviewer', 'HR Office');
            $this->account('approver', 'HRMO Head');

            $names = ['Alon', 'Bituin', 'Dalisay', 'Hiraya', 'Luntian', 'Sinag', 'Tala'];
            foreach ($names as $index => $name) {
                $account = $index >= 5 ? $this->account(strtolower($name), 'Employee') : null;
                $employee = Employee::firstOrCreate(['employee_number' => 'DEMO-LEAVE-'.($index + 1)], [
                    'first_name' => $name, 'last_name' => 'Fictional', 'department_id' => $office->id,
                    'position_id' => $position->id, 'employment_status' => 'active', 'date_hired' => '2020-01-01',
                ]);
                $employee->forceFill(['profile_review_status' => 'approved', 'user_id' => $account?->id, 'appointment_status' => 'P'])->save();
                $account?->forceFill(['employee_id' => $employee->id])->save();

                foreach ([3, 2, 1] as $offset) {
                    $month = now('Asia/Manila')->subMonthsNoOverflow($offset)->format('Y-m');
                    LeaveLedger::accrue($employee, $month, ['vacation' => 1250, 'sick' => 1250]);
                }
            }

            DB::table('attendance_holidays')->insertOrIgnore([
                'date' => '2026-12-22', 'name' => 'Fictional Cedar Holiday', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    private function account(string $name, string $roleName): User
    {
        $email = 'leave-'.$name.'@example.test';
        $existing = User::query()->where('email', $email)->first();
        if ($existing !== null) {
            return $existing;
        }

        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        return User::factory()->withTwoFactor()->create([
            'name' => 'Fictional Leave '.ucfirst($name), 'email' => $email, 'role_id' => $role->id,
            'password' => 'Fictional-Leave-Demo-2026!',
            'two_factor_recovery_codes' => encrypt(json_encode(['leave-demo-browser', 'leave-demo-local', 'leave-demo-spare'], JSON_THROW_ON_ERROR)),
        ]);
    }
}
