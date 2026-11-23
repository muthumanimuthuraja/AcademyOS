<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_uses_configured_origin_and_is_single_use(): void
    {
        config(['app.url' => 'https://academyos.example']);
        Notification::fake();
        $user = User::factory()->create();

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();

        $message = Notification::sent($user, ResetPassword::class)->sole();
        $url = $message->toMail($user)->actionUrl;
        $this->assertStringStartsWith('https://academyos.example/reset-password/', $url);
        $this->get($url)->assertOk()->assertSee('Choose a new password');

        $credentials = [
            'email' => $user->email,
            'token' => $message->token,
            'password' => 'a fresh password',
            'password_confirmation' => 'a fresh password',
        ];

        $this->post('/reset-password', $credentials)->assertRedirect('/login');
        $this->assertTrue(Hash::check($credentials['password'], $user->fresh()->password));
        $this->assertGuest();
        $this->post('/reset-password', $credentials)->assertSessionHasErrors('email');
    }

    public function test_link_request_returns_the_same_status_for_unknown_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);
        $status = session('status');
        $this->assertNotEmpty($status);
        $this->post('/forgot-password', ['email' => 'missing@example.org'])
            ->assertSessionHas('status', $status);

        Notification::assertSentTimes(ResetPassword::class, 1);
    }
}
