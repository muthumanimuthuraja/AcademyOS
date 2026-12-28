<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\AcademicProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AcademicProgressTest extends TestCase {
 use RefreshDatabase;
 public function test_slots_ot1_to_16_with_ct_every_four(): void {
  $user=User::factory()->create();
  $data=app(AcademicProgress::class)->forUser($user);
  $this->assertSame(['OT 1','OT 2','OT 3','OT 4','CT 1','OT 5','OT 6','OT 7','OT 8','CT 2','OT 9','OT 10','OT 11','OT 12','CT 3','OT 13','OT 14','OT 15','OT 16','CT 4'],
   array_column($data['slots'],'label'));
  $this->assertSame(0,$data['att']['total']); $this->assertSame([],$data['subjective']);
  $this->actingAs($user)->get('/my-profile/academic-progress')->assertOk()
   ->assertSee('Objective Test Portal')->assertSee('Subjective Test Portal')->assertSee('My Attendance')
   ->assertSee('Unit Test 1')->assertSee('Quarterly Exam')->assertSee('Annual Exam')
   ->assertSee('Overall Performance')->assertSee('Parent suggestion')->assertSee('Physical Education');
  $this->assertSame(['Unit Test 1','Unit Test 2','Unit Test 3','Unit Test 4','Quarterly Exam','Annual Exam'],array_column($data['subjectiveExams'],'label'));
  $this->actingAs($user)->get('/my-results')->assertOk()->assertSee('Academic Progress')->assertSee('Objective Test Portal')->assertSee('Subjective Test Portal')->assertSee('My Attendance')->assertSee('Overall Performance');
  foreach(['resources/views/dashboard.blade.php','resources/views/exams/partials/academic-progress-sections.blade.php','resources/views/auth/student-profile.blade.php'] as $v) $this->assertStringContainsString('Academic Progress',file_get_contents(base_path($v)));
  $this->assertStringContainsString('academic-progress-sections',file_get_contents(base_path('resources/views/exams/published.blade.php')));
  $this->assertSame(['Objective','Subjective','Attendance','Discipline'],array_column($data['overall'],'label'));
 }
}
