<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_schedule_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->foreignId('filed_by')->constrained('users');
            $table->json('previous')->nullable();
            $table->json('proposed')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->index(['kind', 'owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_schedule_drafts');
    }
};
