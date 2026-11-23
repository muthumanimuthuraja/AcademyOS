<?php
namespace Tests\Feature;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class TenantIsolationTest extends TestCase {
    use RefreshDatabase;
    private function tenant(string $slug):Tenant{return Tenant::create(['name'=>$slug,'slug'=>$slug,'type'=>'chain']);}
    public function test_an_institution_member_cannot_view_another_tenant():void{
        $user=User::factory()->create();$a=$this->tenant('academy-a');$b=$this->tenant('academy-b');
        TenantMembership::create(['tenant_id'=>$a->id,'user_id'=>$user->id,'role'=>'owner']);
        $this->actingAs($user)->get('/t/academy-a/dashboard')->assertOk();
        $this->actingAs($user)->get('/t/academy-b/dashboard')->assertForbidden();
    }
    public function test_branch_admin_cannot_access_unassigned_branch():void{
        $user=User::factory()->create();$t=$this->tenant('academy-a');
        $allowed=Branch::create(['tenant_id'=>$t->id,'code'=>'A','name'=>'Allowed']);
        $blocked=Branch::create(['tenant_id'=>$t->id,'code'=>'B','name'=>'Restricted']);
        $m=TenantMembership::create(['tenant_id'=>$t->id,'user_id'=>$user->id,'role'=>'branch_admin']);
        $m->branches()->attach($allowed->id,['tenant_id'=>$t->id]);
        $this->actingAs($user)->get('/t/academy-a/branches/'.$allowed->id)->assertOk();
        $this->actingAs($user)->get('/t/academy-a/branches/'.$blocked->id)->assertForbidden();
        $this->actingAs($user)->get('/t/academy-a/dashboard')->assertOk()->assertSee('Allowed')->assertDontSee('Restricted');
    }
    public function test_cross_tenant_branch_is_forbidden_even_with_same_user():void{
        $user=User::factory()->create();$a=$this->tenant('academy-a');$b=$this->tenant('academy-b');
        $branch=Branch::create(['tenant_id'=>$b->id,'code'=>'B','name'=>'Other Tenant Branch']);
        TenantMembership::create(['tenant_id'=>$a->id,'user_id'=>$user->id,'role'=>'owner']);
        $this->actingAs($user)->get('/t/academy-a/branches/'.$branch->id)->assertForbidden();
    }
    public function test_guest_is_redirected_to_login():void{
        $this->get('/dashboard')->assertRedirect('/login');
    }
    public function test_suspended_tenant_is_not_accessible():void{
        $user=User::factory()->create();$t=$this->tenant('suspended-academy');
        $t->update(['status'=>'suspended']);
        TenantMembership::create(['tenant_id'=>$t->id,'user_id'=>$user->id,'role'=>'owner']);
        $this->actingAs($user)->get('/t/suspended-academy/dashboard')->assertNotFound();
    }
    public function test_inactive_membership_cannot_access_tenant():void{
        $user=User::factory()->create();$t=$this->tenant('academy-a');
        TenantMembership::create(['tenant_id'=>$t->id,'user_id'=>$user->id,'role'=>'owner','active'=>false]);
        $this->actingAs($user)->get('/t/academy-a/dashboard')->assertForbidden();
    }
    public function test_branch_membership_cannot_cross_tenant_database_boundary():void{
        $user=User::factory()->create();$a=$this->tenant('academy-a');$b=$this->tenant('academy-b');
        $otherBranch=Branch::create(['tenant_id'=>$b->id,'code'=>'B','name'=>'Other']);
        $membership=TenantMembership::create(['tenant_id'=>$a->id,'user_id'=>$user->id,'role'=>'branch_admin']);
        $this->expectException(\\Illuminate\\Database\\QueryException::class);
        $membership->branches()->attach($otherBranch->id,['tenant_id'=>$a->id]);
    }
    public function test_inactive_branch_is_not_accessible_even_to_owner():void{
        $user=User::factory()->create();$t=$this->tenant('academy-a');
        $branch=Branch::create(['tenant_id'=>$t->id,'code'=>'C','name'=>'Closed','active'=>false]);
        TenantMembership::create(['tenant_id'=>$t->id,'user_id'=>$user->id,'role'=>'owner']);
        $this->actingAs($user)->get('/t/academy-a/branches/'.$branch->id)->assertForbidden();
    }
}
