<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
            $table->string('faculty_subject', 40)->nullable();
        });
        Schema::create('mock_question_error_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('track', 10);
            $table->string('source', 10)->default('mock'); // mock|bank|import
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedInteger('question_number')->nullable();
            $table->string('subject', 40)->nullable();
            $table->string('exam_title', 200)->nullable();
            $table->text('note');
            $table->foreignId('reporter_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reporter_name', 120);
            $table->string('status', 10)->default('open'); // open|fixed
            $table->foreignId('fixed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fixed_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'track', 'subject']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('mock_question_error_reports');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'faculty_subject']);
        });
    }
};
