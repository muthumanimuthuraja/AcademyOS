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
  // One place only: old Academic Progress URL redirects to My Results,
  // empty portals are not shown to parents.
  $this->actingAs($user)->get('/my-profile/academic-progress')->assertRedirect(route('student.results.index'));
  $this->assertSame(['Unit Test 1','Unit Test 2','Unit Test 3','Unit Test 4','Quarterly Exam','Half-Yearly / Annual Exam'],array_column($data['subjectiveExams'],'label'));
  $this->actingAs($user)->get('/my-results')->assertOk()->assertSee('Academic Progress')->assertSee('My Attendance')->assertSee('Parent suggestion')
   ->assertDontSee('Not written yet')->assertDontSee('Not entered yet');
  $this->assertStringNotContainsString('student.academic',file_get_contents(base_path('resources/views/dashboard.blade.php')));
  $this->assertStringContainsString('academic-progress-sections',file_get_contents(base_path('resources/views/exams/published.blade.php')));
  $this->assertSame(['Objective','Subjective','Attendance','Discipline'],array_column($data['overall'],'label'));
 }
}
