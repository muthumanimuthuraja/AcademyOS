<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Immutable answer-change audit (Muthu 2026-12-13): every real answer
 *  change/clear during a mock, server timestamp authoritative, so admin
 *  can see how many times and at what time options were changed
 *  (late-change trick control). Rows are only ever inserted. */
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('mock_answer_changes')) return;
        Schema::create('mock_answer_changes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id')->nullable();
            $t->string('track', 8); // jee | neet
            $t->unsignedBigInteger('mock_id');
            $t->unsignedBigInteger('student_record_id');
            $t->unsignedInteger('question_number'); // source_number (original paper)
            $t->unsignedInteger('paper_index'); // position in student's set paper
            $t->string('paper_set', 1)->nullable();
            $t->string('old_answer', 16)->nullable(); // null = was unanswered
            $t->string('new_answer', 16)->nullable(); // null = cleared
            $t->unsignedBigInteger('changed_at_ts'); // server epoch; format IST for display
            $t->integer('seconds_from_start');
            $t->string('phase', 16); // reading | writing
            $t->string('ip_hash', 64)->nullable();
            $t->string('ua_hash', 64)->nullable();
            $t->index(['track', 'mock_id', 'student_record_id', 'changed_at_ts'], 'mac_student_idx');
            $t->index(['track', 'mock_id', 'changed_at_ts'], 'mac_mock_idx');
        });
    }
    public function down(): void { Schema::dropIfExists('mock_answer_changes'); }
};
