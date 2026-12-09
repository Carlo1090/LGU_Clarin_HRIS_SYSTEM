<?php

use App\Models\Employee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->string('profile_review_status')->default('incomplete');
        });

        DB::table('employees')->whereIn('id', DB::table('audit_logs')->select('model_id')
            ->where('model_type', Employee::class)->where('action', 'employee.profile_approved'))
            ->update(['profile_review_status' => 'approved']);
        $latest = DB::table('employee_profile_revisions')->selectRaw('MAX(id)')->groupBy('employee_id', 'field');
        foreach (['submitted', 'returned'] as $status) {
            DB::table('employees')->whereIn('id', DB::table('employee_profile_revisions')->select('employee_id')
                ->whereIn('id', $latest)->where('status', $status))
                ->update(['profile_review_status' => $status]);
        }
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $table) => $table->dropColumn('profile_review_status'));
    }
};
