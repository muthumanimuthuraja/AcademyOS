<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculty_work_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id');
            $table->foreign(['tenant_id', 'branch_id'], 'faculty_work_logs_branch_fk')
                ->references(['tenant_id', 'id'])->on('branches')->cascadeOnDelete();
            $table->date('work_date');
            $table->string('faculty', 120);
            $table->string('subject', 80);
            $table->json('entries');
            $table->string('fingerprint', 64);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'work_date']);
            $table->unique(['tenant_id', 'branch_id', 'work_date', 'fingerprint'], 'faculty_work_logs_dedupe');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_work_logs');
    }
};
