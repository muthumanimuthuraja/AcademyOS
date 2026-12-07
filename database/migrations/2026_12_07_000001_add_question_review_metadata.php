<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['jee_questions', 'neet_questions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->string('review_status', 16)->default('approved')->after('content');
                $table->foreignId('reviewed_by')->nullable()->after('review_status')->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
                $table->text('review_note')->nullable()->after('reviewed_at');
                $table->index([$tableName === 'jee_questions' ? 'tenant_id' : 'tenant_id', 'review_status']);
            });
        }
    }

    public function down(): void
    {
        foreach (['jee_questions', 'neet_questions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['reviewed_by']);
                $table->dropIndex(['tenant_id', 'review_status']);
                $table->dropColumn(['review_status', 'reviewed_by', 'reviewed_at', 'review_note']);
            });
        }
    }
};
