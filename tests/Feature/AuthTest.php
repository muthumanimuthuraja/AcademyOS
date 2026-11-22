<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AuthTest extends TestCase {
    use RefreshDatabase;
    public function test_login_and_logout():void{
        $user=User::factory()->create(['password'=>'correct-password']);
        $this->post('/login',['email'=>$user->email,'password'=>'correct-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
    public function test_wrong_password_is_rejected():void{
        $user=User::factory()->create(['password'=>'correct-password']);
        $this->post('/login',['email'=>$user->email,'password'=>'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
