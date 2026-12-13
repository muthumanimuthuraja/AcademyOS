<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('mock_question_proofreads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('track', 10); // jee|neet
            $table->unsignedBigInteger('mock_id');
            $table->unsignedInteger('question_number'); // source_number
            $table->foreignId('faculty_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('done_at');
            $table->timestamps();
            $table->unique(['tenant_id', 'track', 'mock_id', 'question_number', 'faculty_user_id'], 'proofread_unique');
            $table->index(['tenant_id', 'track', 'mock_id']);
        });
        Schema::table('mock_question_error_reports', function (Blueprint $table) {
            $table->string('error_type', 40)->nullable();
        });
    }
    public function down(): void {
        Schema::table('mock_question_error_reports', function (Blueprint $table) {
            $table->dropColumn('error_type');
        });
        Schema::dropIfExists('mock_question_proofreads');
    }
};
