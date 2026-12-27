<?php
namespace Tests\Feature;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT-06 JEE maths keys: Q54 x+y+z=5 (B), Q57 coeff 3360 (B);
 *  narrow, idempotent, audited, submitted attempts rescored. */
class MockGt06MathsKeyFixTest extends TestCase
{
    use RefreshDatabase;
    public function test_fix_keys_and_rescore_submitted_attempt(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-gt06', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);
        $record = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => 'E-12102', 'name' => 'Muthukumar']);
        $this->assertSame(0, Artisan::call('mock:publish-gt-library',
            ['tenant' => 'school-gt06', '--papers' => 'jee-gt06']));

        // Bundled paper already carries the corrected keys.
        $mock = DB::table('jee_mocks')->where('title', 'JEE GT 06')->first();
        $questions = json_decode($mock->questions, true);
        $this->assertSame('B', $questions[53]['answer']);
        $this->assertSame('5', $questions[53]['option_b']);
        $this->assertSame('B', $questions[56]['answer']);
        $this->assertSame('3360', $questions[56]['option_b']);
        $candidatesBefore = $mock->candidates;

        // Simulate the live defective keys in mock + bank.
        foreach ([53, 56] as $i) {
            $questions[$i]['answer'] = 'C';
            $questions[$i]['solution'] = preg_replace('/^\(b\)/i', '(c)', $questions[$i]['solution'], 1);
        }
        DB::table('jee_mocks')->where('id', $mock->id)
            ->update(['questions' => json_encode($questions)]);
        foreach (DB::table('jee_questions')->where('tenant_id', $tenant->id)
            ->where('chapter', 'GT 06')->get() as $bank) {
            $content = json_decode($bank->content, true);
            if (in_array((int) ($content['source_number'] ?? 0), [54, 57], true)) {
                $content['answer'] = 'C';
                DB::table('jee_questions')->where('id', $bank->id)
                    ->update(['content' => json_encode($content)]);
            }
        }
        // Submitted attempt (Set D, shuffled) chose the truly-correct
        // option (5 / 3360) on both: wrongly scored -1 + -1 under C keys.
        $probe = (object) ['student_record_id' => $record, 'paper_set' => 'D'];
        $paper = app(\App\Services\JeeMockAttempts::class)
            ->paper(DB::table('jee_mocks')->find($mock->id), $probe);
        $answers = [];
        foreach ($paper as $index => $row) {
            if (in_array((int) ($row['_original_index'] ?? -1), [53, 56], true)) {
                // Letter holding the correct value in this set's shuffle.
                foreach (['A', 'B', 'C', 'D'] as $letter) {
                    if (trim((string) $row['options'][$letter])
                        === ($row['_original_index'] === 53 ? '5' : '3360')) {
                        $answers[$index] = $letter;
                    }
                }
            }
        }
        $this->assertCount(2, $answers);
        $attemptId = DB::table('jee_attempts')->insertGetId([
            'jee_mock_id' => $mock->id, 'student_record_id' => $record, 'paper_set' => 'D',
            'started_at' => now()->timestamp,
            'state' => json_encode(['answers' => $answers]),
            'submitted_at' => now()->timestamp, 'score' => -2,
        ]);

        // Dry run changes nothing.
        $this->assertSame(0, Artisan::call('mock:fix-gt06-maths-keys',
            ['tenant' => 'school-gt06', '--dry-run' => true]));
        $this->assertSame('C', json_decode(DB::table('jee_mocks')
            ->find($mock->id)->questions, true)[53]['answer']);
        $this->assertSame(-2, (int) DB::table('jee_attempts')->find($attemptId)->score);

        // Real fix: keys B, attempt rescored -2 -> 8, audit once.
        $this->assertSame(0, Artisan::call('mock:fix-gt06-maths-keys', ['tenant' => 'school-gt06']));
        $after = DB::table('jee_mocks')->find($mock->id);
        $fixed = json_decode($after->questions, true);
        $this->assertSame('B', $fixed[53]['answer']);
        $this->assertSame('B', $fixed[56]['answer']);
        $this->assertStringStartsWith('(b)', $fixed[53]['solution']);
        $this->assertStringStartsWith('(b)', $fixed[56]['solution']);
        $this->assertSame($candidatesBefore, $after->candidates);
        $this->assertSame(8, (int) DB::table('jee_attempts')->find($attemptId)->score);
        $this->assertSame(1, DB::table('audit_logs')
            ->where('action', 'mock.gt06_maths_key_fix')->count());

        // Idempotent re-run: no change, no second audit row.
        $this->assertSame(0, Artisan::call('mock:fix-gt06-maths-keys', ['tenant' => 'school-gt06']));
        $this->assertSame(1, DB::table('audit_logs')
            ->where('action', 'mock.gt06_maths_key_fix')->count());
        $this->assertSame(8, (int) DB::table('jee_attempts')->find($attemptId)->score);
    }
}
