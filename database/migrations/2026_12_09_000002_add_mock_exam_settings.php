<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['jee_mocks','neet_mocks'] as $t) {
            if (!Schema::hasColumn($t,'settings')) Schema::table($t, fn(Blueprint $b)=>$b->json('settings')->nullable());
        }
    }
    public function down(): void {
        foreach (['jee_mocks','neet_mocks'] as $t) {
            if (Schema::hasColumn($t,'settings')) Schema::table($t, fn(Blueprint $b)=>$b->dropColumn('settings'));
        }
    }
};
