<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockQuestionNormalizer;
use App\Services\MockQuestionValidator;
use App\Services\MockRichContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** NEET FP OT 1 (Class 11, Muthu 2026-12-27): 180 MCQ bundled paper
 *  (Physics 45 / Chemistry 45 / Biology 90), figures at
 *  /mock-assets/fpot1/neet/..., publish AA NEET + faculty/demo,
 *  entry 2026-12-28 08:00 IST, other exams entry-closed except
 *  JEE FP OT 1 preserved open. */
class MockNeetFpot1Test extends TestCase
{
    use RefreshDatabase;

    public function test_neet_fpot1_asset_route_serves_bundled_media(): void
    {
        $files = glob(resource_path('question-banks/fpot1/media/neet/*'));
        $this->assertCount(5, $files);
        foreach ($files as $file) {
            $this->get('/mock-assets/fpot1/neet/'.basename($file))->assertOk();
        }
        $this->get('/mock-assets/fpot1/neet/no-such-file.png')->assertNotFound();
    }

    public function test_neet_fpot1_paper_shape_answers_and_validation(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/fpot1/neet-fpot1.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(180, $rows);
        $validator = app(MockQuestionValidator::class);
        $normalizer = app(MockQuestionNormalizer::class);
        foreach ($rows as $i => $row) {
            $expected = $i < 45 ? 'Physics' : ($i < 90 ? 'Chemistry' : 'Biology');
            $this->assertSame($expected, $row['subject'], 'Q'.($i + 1));
            $this->assertSame('mcq', $row['kind'], 'Q'.($i + 1));
            $this->assertSame(11, $row['grade'], 'Q'.($i + 1));
            $this->assertSame($i + 1, $row['source_number'], 'Q'.($i + 1));
            $this->assertContains($row['answer'], ['A', 'B', 'C', 'D'], 'Q'.($i + 1).' answer');
            foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'] as $field) {
                $value = (string) ($row[$field] ?? '');
                $this->assertNotSame('', trim($value), 'Q'.($i + 1).' '.$field);
                $this->assertStringNotContainsString('\\mspace', $value, 'Q'.($i + 1).' '.$field);
                $this->assertSame(0, substr_count(str_replace('\\$', '', $value), '$') % 2,
                    'Q'.($i + 1).' '.$field.' unbalanced $');
            }
            $built = MockRichContent::buildHtml($row);
            $errors = $validator->errors($built, 'neet');
            $this->assertSame([], array_values($errors),
                'Q'.($i + 1).': '.implode(' ', $errors));
            $normalized = $normalizer->normalizeRow($row);
            $this->assertSame($row['answer'], $normalized['answer'],
                'Q'.($i + 1).' answer changed by normalization');
            $errors = $validator->errors($normalized, 'neet');
            $this->assertSame([], array_values($errors),
                'Q'.($i + 1).' normalized: '.implode(' ', $errors));
        }
        // Derived answers: source Q26 solution duplicates Q45 match,
        // source Q27 solution is Q26's (see FACULTY-VERIFY.md).
        $this->assertSame('C', $rows[25]['answer']);  // Q26 40C = 104F
        $this->assertSame('B', $rows[26]['answer']);  // Q27 0.02
        $this->assertSame('A', $rows[44]['answer']);  // Q45 match
        // Match tables (numbered labels converted to A-D / i-iv).
        foreach ([41, 44, 99, 109, 123, 133, 143, 156] as $i) {
            $this->assertMatchesRegularExpression('/\| (List|Column)-I \| (List|Column)-II \|/',
                $rows[$i]['question'], 'Q'.($i + 1).' match table');
        }
        $this->assertStringContainsString('A-iii, B-iv, C-ii, D-i', $rows[99]['option_a']);
        // Assertion/Reason fixed options + statements on new lines.
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['a'], $rows[97]['option_a']);
        $this->assertStringContainsString("\nReason (R):", $rows[97]['question']);
        $this->assertStringContainsString("\nStatement II:", $rows[91]['question']);
        // Figures in correct stems (Q29 rods, Q31 P-V I/II, Q32 P-V
        // cycle; moved out of Q26/Q54), solutions Q9/Q12.
        foreach ([28, 30, 31] as $i) {
            $this->assertStringContainsString('[[image:/mock-assets/fpot1/neet/',
                $rows[$i]['question'], 'Q'.($i + 1).' stem figure');
        }
        foreach ([25, 53] as $i) {
            $this->assertStringNotContainsString('[[image:',
                $rows[$i]['question'], 'Q'.($i + 1).' must not carry misplaced figure');
        }
        foreach ([8, 11] as $i) {
            $this->assertStringContainsString('[[image:/mock-assets/fpot1/neet/',
                $rows[$i]['solution'], 'Q'.($i + 1).' solution figure');
        }
        // Every referenced figure exists in media/neet.
        $referenced = [];
        foreach ($rows as $row) {
            foreach (MockRichContent::FIELDS as $field) {
                if (preg_match_all('#\[\[image:/mock-assets/fpot1/neet/([A-Za-z0-9_.-]+)\]\]#',
                    (string) $row[$field], $m)) {
                    $referenced = array_merge($referenced, $m[1]);
                }
            }
        }
        $this->assertCount(5, array_unique($referenced));
        foreach (array_unique($referenced) as $file) {
            $this->assertFileExists(resource_path('question-banks/fpot1/media/neet/'.$file));
        }
    }

    public function test_publish_neet_fpot1_aa_neet_entry_gate_preserves_jee_and_closes_others(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-neet-fpot1', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $mk = function ($batch, $roll, $name) use ($branch) {
            $b = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id' => $b,
                'roll' => $roll, 'name' => $name]);
        };
        $aaNeet = $mk('11-NEET-2026-2027', 'AA-11201', 'Aa Neet');
        $mk('11-JEE-(2026-2027)', 'AA-11101', 'Aa Jee');
        $mk('MVM-2 GR.11 NEET (2026 - 27)', 'BB-11201', 'Bb Neet');
        // Pre-existing open exams in all three tracks, incl. JEE FP OT 1.
        $open = json_encode(['order' => 'abcde_roll', 'entry_closed' => false,
            'exam_date' => '2026-12-28', 'start_time' => '08:00',
            'result_mode' => 'later', 'result_posted' => false]);
        DB::table('jee_mocks')->insert(['tenant_id' => $tenant->id, 'title' => 'JEE FP OT 1',
            'grade' => 11, 'questions' => '[]', 'candidates' => '[]',
            'seed' => 'seed', 'settings' => $open]);
        foreach (['jee_mocks' => 'JEE GT 15', 'neet_mocks' => 'NEET GT 01'] as $table => $title) {
            DB::table($table)->insert(['tenant_id' => $tenant->id, 'title' => $title,
                'grade' => 12, 'questions' => '[]', 'candidates' => '[]',
                'seed' => 'seed', 'settings' => $open]);
        }
        DB::table('prime_mocks')->insert(['tenant_id' => $tenant->id,
            'title' => 'PRIME OT-08 Gr.6', 'grade' => 6, 'questions' => '[]',
            'candidates' => '[]', 'seed' => 'seed', 'settings' => $open]);

        $this->assertSame(0, Artisan::call('mock:publish-neet-fpot1',
            ['tenant' => 'school-neet-fpot1', '--dry-run' => true]));
        $this->assertSame(1, DB::table('neet_mocks')->count());
        $this->assertFalse(app(MockExamSettings::class)->entryClosed(
            DB::table('neet_mocks')->first()));

        $this->assertSame(0, Artisan::call('mock:publish-neet-fpot1', ['tenant' => 'school-neet-fpot1']));
        $mock = DB::table('neet_mocks')->where('title', 'NEET FP OT 1')->first();
        $this->assertNotNull($mock);
        $this->assertSame(11, (int) $mock->grade);
        $this->assertCount(180, json_decode($mock->questions, true));
        // AA NEET only (no AA JEE / BB NEET; no faculty records here).
        $this->assertSame([$aaNeet], json_decode($mock->candidates, true));
        $settings = app(MockExamSettings::class)->get($mock);
        $this->assertSame('abcde_roll', $settings['order']);
        $this->assertFalse($settings['entry_closed']);
        $this->assertSame('2026-12-28', $settings['exam_date']);
        $this->assertSame('08:00', $settings['start_time']);
        $this->assertSame('later', $settings['result_mode']);
        $this->assertFalse($settings['result_posted']);
        // JEE FP OT 1 preserved open; every other exam entry-closed.
        foreach (['neet_mocks', 'jee_mocks', 'prime_mocks'] as $table) {
            foreach (DB::table($table)->where('tenant_id', $tenant->id)->get() as $other) {
                if ($table === 'neet_mocks' && (int) $other->id === (int) $mock->id) continue;
                if ($table === 'jee_mocks' && $other->title === 'JEE FP OT 1') {
                    $this->assertFalse(app(MockExamSettings::class)->entryClosed($other),
                        'JEE FP OT 1 must stay open');
                    continue;
                }
                $this->assertTrue(app(MockExamSettings::class)->entryClosed($other),
                    $table.' '.$other->title);
            }
        }
        // Idempotent re-run: same mock, no duplicate.
        $this->assertSame(0, Artisan::call('mock:publish-neet-fpot1', ['tenant' => 'school-neet-fpot1']));
        $this->assertSame(1, DB::table('neet_mocks')->where('title', 'NEET FP OT 1')->count());
        $this->assertSame((int) $mock->id,
            (int) DB::table('neet_mocks')->where('title', 'NEET FP OT 1')->value('id'));
    }
}
