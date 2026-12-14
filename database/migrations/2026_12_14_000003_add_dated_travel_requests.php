<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_orders', function (Blueprint $table): void {
            $table->date('filing_date')->nullable();
            $table->foreignId('filed_on_behalf_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recommendation')->nullable();
            $table->text('recommendation_remarks')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('travel_order_dates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('travel_order_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->string('portion', 5);
            $table->string('status')->default('pending');
            $table->text('reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->unique(['travel_order_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_order_dates');
        Schema::table('travel_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('filed_on_behalf_by');
            $table->dropConstrainedForeignId('recommended_by');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['filing_date', 'recommendation', 'recommendation_remarks']);
        });
    }
};
