<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('subjective_marks', function (Blueprint $t) {
  $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
  $t->foreignId('student_record_id')->constrained()->cascadeOnDelete();
  $t->string('title'); $t->string('subject'); $t->decimal('marks',8,2); $t->decimal('max_marks',8,2);
  $t->date('exam_date')->nullable(); $t->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
 }); }
 public function down(): void { Schema::dropIfExists('subjective_marks'); }
};
