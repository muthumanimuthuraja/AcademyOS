<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('teacher_yearly_timetable', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 1 Mon .. 6 Sat
            $table->string('period_key', 20);
            $table->string('status', 20)->default('free'); // free|busy|invigilation
            $table->string('label', 120)->nullable(); // busy class e.g. 10F
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id','staff_member_id','weekday','period_key']);
            $table->index(['tenant_id','weekday','period_key']);
        });
    }
    public function down(): void { Schema::dropIfExists('teacher_yearly_timetable'); }
};
