<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 24);
            $table->foreignId('parent_id')->nullable();
            $table->uuid('request_id');
            $table->text('body');
            $table->timestamps();
            $table->unique(['tenant_id', 'channel', 'id']);
            $table->unique(['tenant_id', 'author_id', 'request_id'], 'team_messages_author_request');
            $table->index(['tenant_id', 'channel', 'parent_id', 'id'], 'team_messages_timeline');
            $table->foreign(['tenant_id', 'channel', 'parent_id'], 'team_messages_thread_fk')
                ->references(['tenant_id', 'channel', 'id'])->on('team_messages')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_messages');
    }
};
