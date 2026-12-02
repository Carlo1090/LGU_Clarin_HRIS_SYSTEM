<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_privacy_notice_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('version')->unique();
            $table->longText('content');
            $table->boolean('is_development_placeholder')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('employee_privacy_notice_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('notice_version_id')->constrained('employee_privacy_notice_versions')->restrictOnDelete();
            $table->dateTime('accepted_at');
            $table->timestamps();
            $table->unique(['employee_id', 'notice_version_id'], 'employee_notice_acceptance_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_privacy_notice_acceptances');
        Schema::dropIfExists('employee_privacy_notice_versions');
    }
};
