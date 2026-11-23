<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_batch_id')->constrained()->cascadeOnDelete();
            $table->string('applicant', 120);
            $table->string('reference', 40);
            $table->foreignId('student_record_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['academic_batch_id', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
