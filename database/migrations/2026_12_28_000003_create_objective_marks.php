<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { if(!Schema::hasTable('objective_marks')) Schema::create('objective_marks',function(Blueprint $t){
  $t->id();$t->foreignId('tenant_id')->constrained()->cascadeOnDelete();$t->foreignId('student_record_id')->constrained()->cascadeOnDelete();
  $t->string('track');$t->string('label');$t->date('exam_date')->nullable();$t->json('subjects');$t->decimal('total',8,2)->nullable();
  $t->decimal('max_marks',8,2);$t->unsignedInteger('rank')->nullable();$t->boolean('absent')->default(false);$t->timestamps();
  $t->unique(['tenant_id','student_record_id','track','label']);}); }
 public function down(): void { Schema::dropIfExists('objective_marks'); }
};
