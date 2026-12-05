<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class LearningAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_account_can_reset_its_password_once(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Password::broker()->createToken($user);
        $password = Str::random(24);
        $data = ['email' => $user->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password];

        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_unconfigured_mail_does_not_claim_a_reset_link_was_sent(): void
    {
        config(['mail.default' => 'log']);
        $this->post('/forgot-password', ['email' => 'user@example.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_repeated_recovery_request_reports_the_wait_instead_of_claiming_another_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email');
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_student_profile_is_private_and_updates_personal_fields(): void
    {
        $tenant = Tenant::create(['name' => 'Sample School', 'slug' => 'sample-school', 'type' => 'school']);
        $student = User::factory()->create();
        $tenant->memberships()->create(['user_id' => $student->id, 'role' => 'student']);
        $this->get('/my-profile')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/my-profile')->assertForbidden();

        $this->actingAs($student)->post('/my-profile', [
            'preferred_name' => 'Sample Learner', 'date_of_birth' => '2010-01-12',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/my-profile')->assertOk()->assertSee('Sample Learner');
        $this->assertDatabaseHas('student_profiles', ['user_id' => $student->id, 'date_of_birth' => '2010-01-12']);
    }
}
