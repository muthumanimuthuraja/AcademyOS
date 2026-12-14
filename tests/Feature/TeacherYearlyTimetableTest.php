<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TeacherTimetable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Yearly teacher timetable + Prime free-period finder. Fake staff only. */
class TeacherYearlyTimetableTest extends TestCase
{
    use RefreshDatabase;
    private function setupAll(): array
    {
        $tenant = Tenant::create(['name'=>'Simplify','slug'=>'simplify','type'=>'academy']);
        $branch = $tenant->branches()->create(['code'=>'MAIN','name'=>'Simplify Institute']);
        DB::table('academic_batches')->insert(['branch_id'=>$branch->id,
            'academic_year'=>'2026-2027','name'=>'A - JEE(2026-27)']);
        $admin = User::factory()->create(['email'=>'admin@simplify.test']);
        DB::table('tenant_memberships')->insert(['tenant_id'=>$tenant->id,'user_id'=>$admin->id,
            'role'=>'owner','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        $student = User::factory()->create(['email'=>'student@simplify.test']);
        DB::table('tenant_memberships')->insert(['tenant_id'=>$tenant->id,'user_id'=>$student->id,
            'role'=>'student','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        $mk = function ($emp,$name,$creator=false) use ($tenant,$admin) {
            $id = DB::table('staff_members')->insertGetId(['tenant_id'=>$tenant->id,'emp_id'=>$emp,
                'name'=>$name,'designation'=>'Teacher','department'=>'Mathematics','status'=>'active',
                'is_schedule_creator'=>$creator,'created_at'=>now(),'updated_at'=>now()]);
            $this->actingAs($admin)->post("/t/{$tenant->slug}/staff/{$id}/create-login")->assertRedirect();
            return DB::table('staff_members')->find($id);
        };
        return [$tenant,$admin,$student,$mk('EMP940','Fake Creator',true),$mk('EMP941','Fake Teacher'),$mk('EMP942','Fake Other')];
    }

    public function test_yearly_master_permissions_copy_import_export(): void
    {
        [$tenant,$admin,$student,$creator,$teacher] = $this->setupAll();
        $creatorUser = User::findOrFail($creator->user_id);
        $teacherUser = User::findOrFail($teacher->user_id);
        // Creator edits Monday period 1 busy 10F; regular staff view only; student 403.
        $this->actingAs($creatorUser)->post("/t/{$tenant->slug}/schedule/yearly-teachers/cell",[
            'staff_member_id'=>$teacher->id,'weekday'=>1,'period_key'=>'1',
            'status'=>'busy','label'=>'10F'])->assertRedirect();
        $this->actingAs($teacherUser)->get("/t/{$tenant->slug}/schedule/yearly-teachers?weekday=1")
            ->assertOk()->assertSee('BUSY 10F')->assertSee('View only');
        $this->actingAs($teacherUser)->post("/t/{$tenant->slug}/schedule/yearly-teachers/cell",[
            'staff_member_id'=>$teacher->id,'weekday'=>1,'period_key'=>'2','status'=>'busy','label'=>'9F'])
            ->assertForbidden();
        $this->actingAs($student)->get("/t/{$tenant->slug}/schedule/yearly-teachers")->assertForbidden();
        // Copy Monday -> Tuesday.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/schedule/yearly-teachers/copy-day",[
            'from_weekday'=>1,'to_weekdays'=>[2]])->assertRedirect();
        $this->assertNotNull(TeacherTimetable::busyRow($tenant->id,$teacher->id,2,'1'));
        // Export + CSV import (invigilation period 3 Wednesday).
        $this->actingAs($admin)->get("/t/{$tenant->slug}/schedule/yearly-teachers.xlsx")->assertOk();
        $headers = array_merge(['Emp ID','Name','Weekday'], TeacherTimetable::columnLabels());
        $row = array_fill(0,count($headers),'FREE');
        $row[0]='EMP941'; $row[1]='Fake Teacher'; $row[2]='Wednesday';
        $row[3+array_search('3',TeacherTimetable::periodKeys(),true)]='INVIGILATION';
        $csv = implode(',',$headers)."\n".implode(',',$row)."\n";
        $file = UploadedFile::fake()->createWithContent('yearly.csv',$csv);
        $this->actingAs($admin)->post("/t/{$tenant->slug}/schedule/yearly-teachers-upload",
            ['file'=>$file])->assertRedirect();
        $busy = TeacherTimetable::busyRow($tenant->id,$teacher->id,3,'3');
        $this->assertSame('invigilation',$busy->status);
    }

    public function test_prime_free_assign_busy_and_double_book_blocked(): void
    {
        [$tenant,$admin,,$creator,$teacher,$other] = $this->setupAll();
        $monday = '2026-12-14'; // Monday
        TeacherTimetable::setCell($tenant->id,$teacher->id,1,'1','busy','10F',$admin->id);
        // Finder shows free slots, busy blocked list.
        $this->actingAs($admin)->get("/t/{$tenant->slug}/schedule?date={$monday}&finder_teacher={$teacher->id}&finder_class=6%20PRIME&finder_subject=MATH")
            ->assertOk()->assertSee('Free Period Finder')->assertSee('Suggested free slots')
            ->assertSee('BUSY 10F')->assertSee('Teachers Timetable (yearly');
        // Busy period assign blocked naming busy class.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/schedule/assign-prime",[
            'schedule_date'=>$monday,'prime_class'=>'6 PRIME','teacher_id'=>$teacher->id,
            'subject'=>'MATH','period_key'=>'1'])->assertSessionHasErrors('period_key');
        $this->assertStringContainsString('10F', session('errors')->first('period_key'));
        // Free period assign ok.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/schedule/assign-prime",[
            'schedule_date'=>$monday,'prime_class'=>'6 PRIME','teacher_id'=>$teacher->id,
            'subject'=>'MATH','period_key'=>'2'])->assertRedirect();
        $data = json_decode(DB::table('schedule_days')->where('schedule_date',$monday)->value('data'),true);
        $prime = collect($data['sections'])->first(fn ($s)=>stripos($s['title'],'prime')!==false);
        $row6 = collect($prime['rows'])->firstWhere('label','6 PRIME');
        $this->assertSame('MATH',$row6['cells'][2]['text']); // OHR,1,2 index
        // Same teacher another prime class same period = double booking blocked.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/schedule/assign-prime",[
            'schedule_date'=>$monday,'prime_class'=>'7 PRIME','teacher_id'=>$teacher->id,
            'subject'=>'MATH','period_key'=>'2'])->assertSessionHasErrors('period_key');
        // Another teacher same class+period = class already has teacher.
        $this->actingAs($admin)->post("/t/{$tenant->slug}/schedule/assign-prime",[
            'schedule_date'=>$monday,'prime_class'=>'6 PRIME','teacher_id'=>$other->id,
            'subject'=>'SCIENCE','period_key'=>'2'])->assertSessionHasErrors('period_key');
        // Yearly edit reflects in daily teachers section.
        TeacherTimetable::setCell($tenant->id,$other->id,1,'4','invigilation',null,$admin->id);
        $this->actingAs($admin)->get("/t/{$tenant->slug}/schedule?date={$monday}")
            ->assertOk()->assertSee('INVIGILATION')->assertSee('Fake Other');
        // Non-creator staff cannot assign prime.
        $this->actingAs(User::findOrFail($teacher->user_id))
            ->post("/t/{$tenant->slug}/schedule/assign-prime",[
                'schedule_date'=>$monday,'prime_class'=>'8 PRIME','teacher_id'=>$teacher->id,
                'subject'=>'MATH','period_key'=>'3'])->assertForbidden();
    }
}
