<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_credit_entitlements', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->string('label');
            $table->string('basis');
            $table->decimal('entitlement', 7, 3);
            $table->unsignedTinyInteger('sort_order');
        });
        foreach ([
            ['vacation', 'Vacation', 'monthly', '15.000'],
            ['sick', 'Sick', 'monthly', '15.000'],
            ['wellness', 'Wellness', 'annual', '5.000'],
            ['special_privilege', 'Special Privilege', 'annual', '3.000'],
            ['solo_parent', 'Solo Parent', 'annual', '7.000'],
            ['maternity', 'Maternity', 'once', '105.000'],
            ['forced', 'Mandatory / Forced', 'vacation', '5.000'],
        ] as $order => [$code, $label, $basis, $entitlement]) {
            DB::table('leave_credit_entitlements')->insert([
                'code' => $code, 'label' => $label, 'basis' => $basis,
                'entitlement' => $entitlement, 'sort_order' => $order,
            ]);
        }
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('leave_regular_eligible')->nullable();
            $table->boolean('leave_solo_parent_eligible')->default(false);
            $table->boolean('leave_maternity_eligible')->default(false);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE leave_credit_ledger DROP CONSTRAINT IF EXISTS leave_credit_ledger_source_check');
            DB::statement('ALTER TABLE leave_application_dates DROP CONSTRAINT IF EXISTS leave_application_dates_credit_source_check');
        }
        Schema::table('leave_credit_ledger', function (Blueprint $table) {
            $table->string('source', 32)->change();
        });
        Schema::table('leave_application_dates', function (Blueprint $table) {
            $table->string('credit_source', 32)->change();
        });
        if (! DB::table('leave_types')->whereRaw('LOWER(TRIM(name)) = ?', ['wellness leave'])->exists()) {
            DB::table('leave_types')->insertOrIgnore([
                'name' => 'Wellness Leave', 'code' => 'WELLNESS-LEAVE',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (DB::table('leave_credit_ledger')->whereNotIn('source', ['vacation', 'sick'])->exists()
            || DB::table('leave_application_dates')->whereNotIn('credit_source', ['vacation', 'sick', 'none'])->exists()
            || DB::table('employees')->whereNotNull('leave_regular_eligible')->orWhere('leave_solo_parent_eligible', true)->orWhere('leave_maternity_eligible', true)->exists()) {
            throw new RuntimeException('Restore a verified backup to roll back leave eligibility and entitlements.');
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE leave_application_dates ADD CONSTRAINT leave_application_dates_credit_source_check CHECK (credit_source IN ('vacation', 'sick', 'none'))");
            DB::statement("ALTER TABLE leave_credit_ledger ADD CONSTRAINT leave_credit_ledger_source_check CHECK (source IN ('vacation', 'sick'))");
        } else {
            Schema::table('leave_application_dates', function (Blueprint $table) {
                $table->enum('credit_source', ['vacation', 'sick', 'none'])->change();
            });
            Schema::table('leave_credit_ledger', function (Blueprint $table) {
                $table->enum('source', ['vacation', 'sick'])->change();
            });
        }
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['leave_regular_eligible', 'leave_solo_parent_eligible', 'leave_maternity_eligible']);
        });
        Schema::dropIfExists('leave_credit_entitlements');
    }
};
