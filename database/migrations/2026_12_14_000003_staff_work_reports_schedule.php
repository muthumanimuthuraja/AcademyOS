<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('staff_members', function (Blueprint $table) {
            $table->boolean('is_schedule_creator')->default(false);
            $table->index(['tenant_id','is_schedule_creator']);
        });
        Schema::create('staff_work_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->date('report_date');
            $table->text('work_done');
            $table->unsignedInteger('classes_count')->nullable();
            $table->text('class_topics')->nullable();
            $table->unsignedInteger('students_handled')->nullable();
            $table->string('proofreading_exam',160)->nullable();
            $table->unsignedInteger('proofreading_questions')->nullable();
            $table->text('other_work')->nullable();
            $table->text('tomorrow_plan')->nullable();
            $table->text('issues')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['staff_member_id','report_date']);
            $table->index(['tenant_id','report_date']);
        });
        Schema::create('schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('schedule_date');
            $table->string('title',160)->default('Daily Schedule');
            $table->string('quote',255)->nullable();
            $table->string('status',20)->default('draft');
            $table->longText('data');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id','schedule_date']);
            $table->index(['tenant_id','status','schedule_date']);
        });
        Schema::create('schedule_day_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_day_id')->constrained('schedule_days')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status',20);
            $table->longText('data');
            $table->foreignId('saved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['schedule_day_id','version']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('schedule_day_versions');
        Schema::dropIfExists('schedule_days');
        Schema::dropIfExists('staff_work_reports');
        Schema::table('staff_members', fn (Blueprint $table) => $table->dropColumn('is_schedule_creator'));
    }
};
