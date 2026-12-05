<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('employee_id', 40);
            $table->string('designation', 80)->default('Faculty');
            $table->string('subject', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->date('joined_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'employee_id']);
            $table->unique(['tenant_id', 'user_id']);
        });
        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_profile_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 16);
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_profile_id', 'attendance_date']);
            $table->index(['tenant_id', 'attendance_date']);
        });
        Schema::create('staff_daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_profile_id')->constrained()->cascadeOnDelete();
            $table->date('report_date');
            $table->string('category', 40)->default('Teaching');
            $table->string('subject', 80)->nullable();
            $table->string('title', 160);
            $table->text('body');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_daily_reports');
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('staff_profiles');
    }
};
