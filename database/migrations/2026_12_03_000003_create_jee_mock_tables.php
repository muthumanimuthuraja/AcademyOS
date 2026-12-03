<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jee_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('grade');
            $table->string('subject', 20);
            $table->string('kind', 12);
            $table->string('chapter', 120);
            $table->string('portion', 120);
            $table->string('difficulty', 12);
            $table->string('fingerprint', 64);
            $table->json('content');
            $table->timestamps();
            $table->unique(['tenant_id', 'grade', 'fingerprint']);
            $table->index(['tenant_id', 'grade', 'subject', 'kind']);
        });

        Schema::create('jee_mocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->unsignedTinyInteger('grade');
            $table->json('questions');
            $table->json('candidates');
            $table->string('seed', 40);
            $table->timestamps();
        });

        Schema::create('jee_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jee_mock_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->string('paper_set', 1);
            $table->unsignedBigInteger('started_at');
            $table->unsignedBigInteger('submitted_at')->nullable();
            $table->integer('score')->nullable();
            $table->json('state');
            $table->unique(['jee_mock_id', 'student_record_id']);
            $table->index(['jee_mock_id', 'submitted_at', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jee_attempts');
        Schema::dropIfExists('jee_mocks');
        Schema::dropIfExists('jee_questions');
    }
};
