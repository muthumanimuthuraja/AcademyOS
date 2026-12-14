<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('emp_id', 40);
            $table->string('name', 160);
            $table->string('designation', 160)->nullable();
            $table->string('department', 160)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('emergency_contact', 80)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('pincode', 12)->nullable();
            $table->string('source_file', 255)->nullable();
            $table->boolean('is_proofreader')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['tenant_id', 'emp_id']);
            $table->index(['tenant_id', 'is_proofreader']);
            $table->index(['tenant_id', 'department']);
        });
        // staff_attendance already exists (staff_profiles register, 2026-12-05):
        // rebuild it with a nullable staff_member_id alongside the legacy
        // staff_profile_id so both registers share one table, data preserved.
        Schema::disableForeignKeyConstraints();
        Schema::create('staff_attendance_new', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_profile_id')->nullable()->constrained('staff_profiles')->cascadeOnDelete();
            $table->foreignId('staff_member_id')->nullable()->constrained('staff_members')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20);
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_profile_id', 'attendance_date']);
            $table->unique(['staff_member_id', 'attendance_date']);
            $table->index(['tenant_id', 'attendance_date', 'status']);
        });
        if (Schema::hasTable('staff_attendance')) {
            DB::statement('INSERT INTO staff_attendance_new (id, tenant_id, staff_profile_id, attendance_date, status, marked_by, created_at, updated_at) SELECT id, tenant_id, staff_profile_id, attendance_date, status, marked_by, created_at, updated_at FROM staff_attendance');
            Schema::drop('staff_attendance');
        }
        Schema::rename('staff_attendance_new', 'staff_attendance');
        Schema::enableForeignKeyConstraints();
        Schema::create('staff_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->string('type', 30);
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->date('permission_date')->nullable();
            $table->decimal('permission_hours', 4, 1)->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 255)->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'type']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('staff_leave_requests');
        Schema::disableForeignKeyConstraints();
        Schema::create('staff_attendance_old', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_profile_id')->constrained('staff_profiles')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 16);
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_profile_id', 'attendance_date']);
            $table->index(['tenant_id', 'attendance_date']);
        });
        DB::statement('INSERT INTO staff_attendance_old (id, tenant_id, staff_profile_id, attendance_date, status, marked_by, created_at, updated_at) SELECT id, tenant_id, staff_profile_id, attendance_date, status, marked_by, created_at, updated_at FROM staff_attendance WHERE staff_profile_id IS NOT NULL');
        Schema::dropIfExists('staff_attendance');
        Schema::rename('staff_attendance_old', 'staff_attendance');
        Schema::enableForeignKeyConstraints();
        Schema::dropIfExists('staff_members');
    }
};
