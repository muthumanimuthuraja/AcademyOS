<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('academic_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('academic_year', 9);
            $table->unique(['branch_id', 'academic_year', 'name']);
        });
        Schema::create('student_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_batch_id')->constrained()->cascadeOnDelete();
            $table->string('roll', 40);
            $table->string('name', 120);
            $table->unique(['academic_batch_id', 'roll']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_records');
        Schema::dropIfExists('academic_batches');
    }
};
