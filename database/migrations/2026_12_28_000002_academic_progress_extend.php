<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if(Schema::hasTable('subjective_marks') && !Schema::hasColumn('subjective_marks','exam_type'))
   Schema::table('subjective_marks',fn(Blueprint $t)=>$t->string('exam_type')->nullable());
  if(!Schema::hasTable('student_feedback')) Schema::create('student_feedback',function(Blueprint $t){
   $t->id(); $t->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
   $t->foreignId('student_record_id')->constrained()->cascadeOnDelete();
   $t->string('kind'); $t->string('author_name')->nullable();
   $t->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
   $t->unsignedTinyInteger('discipline_score')->nullable(); $t->text('message'); $t->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('student_feedback');
  if(Schema::hasColumn('subjective_marks','exam_type')) Schema::table('subjective_marks',fn(Blueprint $t)=>$t->dropColumn('exam_type')); }
};
