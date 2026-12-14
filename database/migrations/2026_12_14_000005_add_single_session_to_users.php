<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'active_session_token')) $table->string('active_session_token', 64)->nullable();
            if (!Schema::hasColumn('users', 'active_session_at')) $table->timestamp('active_session_at')->nullable();
            if (!Schema::hasColumn('users', 'active_session_ip')) $table->string('active_session_ip', 45)->nullable();
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            foreach (['active_session_token','active_session_at','active_session_ip'] as $c) {
                if (Schema::hasColumn('users', $c)) $table->dropColumn($c);
            }
        });
    }
};
