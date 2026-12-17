<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Web-push subscriptions, migration-safe: table created on first use. */
class PwaPushSubscriptions
{
    public static function ensureTable(): void
    {
        if (Schema::hasTable('pwa_push_subscriptions')) return;
        Schema::create('pwa_push_subscriptions', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('student_record_id')->nullable()->index();
            $table->string('endpoint', 512)->unique();
            $table->string('p256dh', 255)->nullable();
            $table->string('auth_key', 255)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
        });
    }

    public static function store(?int $userId, ?int $recordId, string $endpoint, ?string $p256dh, ?string $auth, ?string $ua): void
    {
        self::ensureTable();
        DB::table('pwa_push_subscriptions')->updateOrInsert(
            ['endpoint' => $endpoint],
            ['user_id' => $userId, 'student_record_id' => $recordId,
             'p256dh' => $p256dh, 'auth_key' => $auth,
             'user_agent' => $ua ? substr($ua, 0, 255) : null,
             'updated_at' => now(), 'created_at' => now()]
        );
    }

    public static function remove(string $endpoint): void
    {
        if (Schema::hasTable('pwa_push_subscriptions')) {
            DB::table('pwa_push_subscriptions')->where('endpoint', $endpoint)->delete();
        }
    }

    public static function configured(): bool
    {
        return !empty(config('pwa.vapid_public_key'));
    }
}
