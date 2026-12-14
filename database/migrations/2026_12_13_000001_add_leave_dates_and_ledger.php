<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SOURCES = [
        'vacation' => ['vacation leave', 'mandatory/forced leave', 'forced leave'],
        'sick' => ['sick leave'],
    ];

    private const SETTINGS = [
        'leave.bridge_nonworking_days' => 'true',
        'leave.on_behalf_unlinked_only' => 'true',
        'leave.on_behalf_independent_review' => 'true',
        'leave.monthly_vacation_rate' => '1.25',
        'leave.monthly_sick_rate' => '1.25',
    ];

    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->enum('credit_source', ['vacation', 'sick', 'none'])->default('none');
        });

        Schema::table('leave_applications', function (Blueprint $table) {
            $table->date('start_date')->nullable()->change();
            $table->date('end_date')->nullable()->change();
            $table->decimal('days_requested', 8, 2)->default(0)->change();
            $table->date('filing_date')->nullable();
            $table->boolean('late_filed')->default(false);
            $table->foreignId('filed_on_behalf_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('recommendation')->nullable();
            $table->text('recommendation_remarks')->nullable();
            $table->string('credit_only')->nullable();
            $table->string('attachment_path')->nullable();
            $table->text('inclusive_dates')->nullable();
            $table->text('short_dates')->nullable();
            $table->json('credit_snapshot')->nullable();
            $table->json('final_decision')->nullable();
            $table->json('credit_only_allocation')->nullable();
        });

        Schema::create('leave_application_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_application_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->enum('portion', ['whole', 'am', 'pm']);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->enum('credit_source', ['vacation', 'sick', 'none']);
            $table->unsignedSmallInteger('held_units')->default(0);
            $table->unsignedSmallInteger('paid_units')->default(0);
            $table->text('reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->unique(['leave_application_id', 'date']);
            $table->index(['date', 'status']);
        });

        Schema::create('leave_credit_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_application_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('leave_application_date_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('source', ['vacation', 'sick']);
            $table->enum('entry', ['accrual', 'hold', 'deduction', 'release', 'adjustment', 'reversal']);
            $table->integer('units');
            $table->date('effective_date');
            $table->string('operation_key')->nullable()->unique();
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['employee_id', 'source', 'id']);
        });

        foreach (self::SETTINGS as $key => $value) {
            DB::table('system_settings')->insertOrIgnore([
                'key' => $key, 'value' => $value, 'category' => 'leave', 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (self::SOURCES as $source => $names) {
            DB::table('leave_types')->whereIn(DB::raw('LOWER(TRIM(name))'), $names)->update(['credit_source' => $source]);
        }

        // Forced leave shares Vacation; an old Forced Leave balance is not a second Vacation account.
        DB::table('leave_credits as legacy')->join('leave_types as types', 'types.id', '=', 'legacy.leave_type_id')
            ->whereIn(DB::raw('LOWER(TRIM(types.name))'), ['vacation leave', 'sick leave'])
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('leave_credits as newer')
                ->whereColumn('newer.employee_id', 'legacy.employee_id')
                ->whereColumn('newer.leave_type_id', 'legacy.leave_type_id')
                ->where(fn ($later) => $later->whereColumn('newer.year', '>', 'legacy.year')
                    ->orWhere(fn ($same) => $same->whereColumn('newer.year', 'legacy.year')->whereColumn('newer.id', '>', 'legacy.id'))))
            ->select('legacy.*', 'types.credit_source')->chunkById(500, function ($rows): void {
                DB::table('leave_credit_ledger')->insert($rows->map(fn ($row) => [
                    'employee_id' => $row->employee_id, 'source' => $row->credit_source,
                    'entry' => 'adjustment', 'units' => $row->remaining_days * 100,
                    'effective_date' => now('Asia/Manila')->toDateString(),
                    'operation_key' => 'opening:'.$row->id, 'reason' => 'Opening balance from the latest legacy credit record',
                    'created_at' => now(),
                ])->all());
            }, 'legacy.id', 'id');
    }

    public function down(): void
    {
        if (DB::table('leave_applications')->whereNotNull('filing_date')->exists()
            || DB::table('leave_credit_ledger')->where(fn ($query) => $query->whereNull('operation_key')->orWhere('operation_key', 'not like', 'opening:%'))->exists()) {
            throw new RuntimeException('Leave transactions exist. Restore a verified backup to back out this migration.');
        }

        Schema::dropIfExists('leave_credit_ledger');
        Schema::dropIfExists('leave_application_dates');
        Schema::table('leave_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('filed_on_behalf_by');
            $table->dropConstrainedForeignId('recommended_by');
            $table->dropColumn([
                'filing_date', 'late_filed', 'recommendation', 'recommendation_remarks', 'credit_only', 'attachment_path',
                'inclusive_dates', 'short_dates', 'credit_snapshot', 'final_decision', 'credit_only_allocation',
            ]);
            $table->date('start_date')->nullable(false)->change();
            $table->date('end_date')->nullable(false)->change();
            $table->integer('days_requested')->default(0)->change();
        });
        Schema::table('leave_types', fn (Blueprint $table) => $table->dropColumn('credit_source'));
        DB::table('system_settings')->whereIn('key', array_keys(self::SETTINGS))->delete();
    }
};
