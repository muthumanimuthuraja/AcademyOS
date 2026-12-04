<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('tenants')->where('slug', 'demo-workspace-1')->update(['status' => 'archived']);
    }

    public function down(): void
    {
        // Archiving is intentionally not reversed: a demo should never become live again automatically.
    }
};
