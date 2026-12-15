<?php
namespace Tests\Feature;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** GT-12 JEE Q27 approved fix: option C = A-III, B-IV, C-I, D-II,
 *  answer C; narrow, idempotent, audited, attempts untouched. */
class MockGt12Q27FixTest extends TestCase
{
    use RefreshDatabase;
    public function test_fix_q27_mock_and_bank_idempotent_audited(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-q27', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => 'Simplify JEE']);
        DB::table('student_records')->insert(['academic_batch_id' => $batch,
            'roll' => '13001', 'name' => 'Bala']);
        $this->assertSame(0, Artisan::call('mock:publish-gt12', ['tenant' => 'school-q27']));

        // Bundled paper already carries the fix.
        $mock = DB::table('jee_mocks')->where('title', 'JEE GT 12')->first();
        $questions = json_decode($mock->questions, true);
        $this->assertSame('A-III, B-IV, C-I, D-II', $questions[26]['option_c']);
        $this->assertSame('C', $questions[26]['answer']);
        $candidatesBefore = $mock->candidates;
        $q26Before = $questions[25];

        // Simulate the live defective state in mock + bank.
        $questions[26]['option_c'] = 'A-III, B-IV, C-II, D-I\\';
        $questions[26]['answer'] = 'A';
        $questions[26]['solution'] = preg_replace('/^\(c\)/i', '(a)', $questions[26]['solution'], 1);
        DB::table('jee_mocks')->where('id', $mock->id)
            ->update(['questions' => json_encode($questions)]);
        $bank = DB::table('jee_questions')->where('tenant_id', $tenant->id)
            ->where('chapter', 'GT 12')->get()
            ->first(fn ($r) => (int) (json_decode($r->content, true)['source_number'] ?? 0) === 27);
        $this->assertNotNull($bank);
        $content = json_decode($bank->content, true);
        $content['option_c'] = 'A-III, B-IV, C-II, D-I\\';
        $content['answer'] = 'A';
        DB::table('jee_questions')->where('id', $bank->id)
            ->update(['content' => json_encode($content)]);

        // Dry run changes nothing.
        $this->assertSame(0, Artisan::call('mock:fix-gt12-q27',
            ['tenant' => 'school-q27', '--dry-run' => true]));
        $this->assertSame('A', json_decode(DB::table('jee_mocks')
            ->find($mock->id)->questions, true)[26]['answer']);
        $this->assertSame(0, DB::table('audit_logs')
            ->where('action', 'mock.gt12_q27_fix')->count());

        // Real fix: mock + bank, audit once, nothing else moves.
        $this->assertSame(0, Artisan::call('mock:fix-gt12-q27', ['tenant' => 'school-q27']));
        $after = DB::table('jee_mocks')->find($mock->id);
        $fixed = json_decode($after->questions, true);
        $this->assertSame('A-III, B-IV, C-I, D-II', $fixed[26]['option_c']);
        $this->assertSame('C', $fixed[26]['answer']);
        $this->assertStringStartsWith('(c)', $fixed[26]['solution']);
        $this->assertSame($q26Before, $fixed[25]);
        $this->assertSame($candidatesBefore, $after->candidates);
        $bankAfter = json_decode(DB::table('jee_questions')->find($bank->id)->content, true);
        $this->assertSame('A-III, B-IV, C-I, D-II', $bankAfter['option_c']);
        $this->assertSame('C', $bankAfter['answer']);
        $this->assertSame(1, DB::table('audit_logs')
            ->where('action', 'mock.gt12_q27_fix')->count());
        $settings = json_decode($after->settings, true);
        $this->assertCount(1, $settings['question_fix_audit']);
        $this->assertSame('2026-12-16', $settings['exam_date']);

        // Idempotent re-run: no change, no second audit row.
        $this->assertSame(0, Artisan::call('mock:fix-gt12-q27', ['tenant' => 'school-q27']));
        $this->assertSame(1, DB::table('audit_logs')
            ->where('action', 'mock.gt12_q27_fix')->count());
        $this->assertSame($fixed, json_decode(DB::table('jee_mocks')
            ->find($mock->id)->questions, true));
    }
}
