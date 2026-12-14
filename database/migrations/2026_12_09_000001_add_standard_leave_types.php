<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $types = [
            'Vacation Leave' => 'For personal time off. (Sec. 51, Rule XVI, Omnibus Rules Implementing E.O. No. 292)',
            'Mandatory/Forced Leave' => 'For required annual time off charged to vacation leave. (Sec. 25, Rule XVI, Omnibus Rules Implementing E.O. No. 292)',
            'Sick Leave' => 'For illness, injury, or medical recovery. (Sec. 43, Rule XVI, Omnibus Rules Implementing E.O. No. 292)',
            'Maternity Leave' => 'For childbirth, miscarriage, or emergency termination of pregnancy. (R.A. No. 11210 / IRR issued by CSC, DOLE and SSS)',
            'Paternity Leave' => 'For eligible fathers to support their spouse following childbirth or miscarriage. (R.A. No. 8187 / CSC MC No. 71, s. 1998, as amended)',
            'Special Privilege Leave' => 'For qualifying personal or family occasions and obligations. (Sec. 21, Rule XVI, Omnibus Rules Implementing E.O. No. 292)',
            'Solo Parent Leave' => 'For eligible solo parents to attend to parental duties. (R.A. No. 8972 / CSC MC No. 8, s. 2004)',
            'Study Leave' => 'For approved study, including preparation for eligible examinations or completion of a graduate degree. (Sec. 68, Rule XVI, Omnibus Rules Implementing E.O. No. 292)',
            '10-Day VAWC Leave' => 'For eligible employees to address matters arising from violence against women and their children. (R.A. No. 9262 / CSC MC No. 15, s. 2005)',
            'Rehabilitation Privilege' => 'For treatment and recovery from a work-related injury. (Sec. 55, Rule XVI, Omnibus Rules Implementing E.O. No. 292)',
            'Special Leave Benefits for Women' => 'For recovery after surgery due to a gynecological disorder. (R.A. No. 9710 / CSC MC No. 25, s. 2010)',
            'Special Emergency (Calamity) Leave' => 'For employees affected by a natural calamity or disaster. (CSC MC No. 2, s. 2012, as amended)',
            'Adoption Leave' => 'For eligible adoptive parents to care for a newly placed child. (R.A. No. 8552)',
        ];

        foreach ($types as $name => $description) {
            $existing = DB::table('leave_types')->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower($name)]);

            if ($existing->exists()) {
                $existing->where(fn ($query) => $query->whereNull('description')->orWhere('description', ''))
                    ->update(['description' => $description, 'updated_at' => now()]);

                continue;
            }

            DB::table('leave_types')->insert([
                'name' => $name,
                'code' => Str::upper(Str::slug($name)),
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Leave types may already be referenced by applications or credits.
    }
};
