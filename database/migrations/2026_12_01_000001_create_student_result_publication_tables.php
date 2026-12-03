<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_account_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at');
            $table->timestamps();
            $table->index(['user_id', 'tenant_id']);
        });

        Schema::create('exam_result_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('result_index');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->unique(['exam_run_id', 'result_index']);
            $table->unique(['exam_run_id', 'student_record_id']);
            $table->index(['student_record_id', 'withdrawn_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_result_publications');
        Schema::dropIfExists('student_account_links');
    }
};
