<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', fn (Blueprint $table) => $table->string('employment_status')->nullable()->default('active')->change());
    }

    public function down(): void
    {
        DB::table('employees')->whereNull('employment_status')->update(['employment_status' => 'active']);
        Schema::table('employees', fn (Blueprint $table) => $table->string('employment_status')->default('active')->change());
    }
};
