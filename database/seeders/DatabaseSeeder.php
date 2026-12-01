<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roleDescriptions = [
            'Employee' => 'Personal profile, attendance, leave credits, payslips, and requests.',
            'HR Office' => 'Employee records, attendance, leave requests, and HR operations.',
            'HRMO Head' => 'Full HR administration and oversight.',
        ];
        foreach ($roleDescriptions as $name => $description) {
            Role::updateOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description],
            );
        }

        $this->call(PlantillaDepartmentSeeder::class);
    }
}
