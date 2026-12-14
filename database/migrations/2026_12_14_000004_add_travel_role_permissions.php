<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('create_travel_requests')->nullable();
            $table->boolean('approve_travel_requests')->nullable();
        });
        Schema::table('travel_orders', function (Blueprint $table) {
            $table->string('filed_by_role')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('travel_orders', fn (Blueprint $table) => $table->dropColumn('filed_by_role'));
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['create_travel_requests', 'approve_travel_requests']);
        });
    }
};
