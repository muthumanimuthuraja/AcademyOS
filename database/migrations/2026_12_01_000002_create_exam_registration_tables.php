<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_sittings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_batch_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->date('exam_date');
            $table->json('paper_sets');
            $table->timestamps();
        });

        Schema::create('exam_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_sitting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_record_id')->constrained()->cascadeOnDelete();
            $table->string('paper_set', 24);
            $table->timestamps();
            $table->unique(['exam_sitting_id', 'student_record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_registrations');
        Schema::dropIfExists('exam_sittings');
    }
};
