<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Services\MockExamSettings;
use App\Services\MockQuestionValidator;
use App\Services\MockRichContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** FP OT 1 (Class 11 JEE, Muthu 2026-12-27): 75 MCQ bundled paper,
 *  figures at /mock-assets/fpot1/jee/..., publish AA+BB+faculty,
 *  entry 2026-12-28 08:00 IST, other exams entry-closed. */
class MockFpot1Test extends TestCase
{
    use RefreshDatabase;

    public function test_fpot1_asset_route_serves_bundled_media(): void
    {
        $file = collect(glob(resource_path('question-banks/fpot1/media/jee/*')))->first();
        $this->assertNotNull($file);
        $this->get('/mock-assets/fpot1/jee/'.basename($file))->assertOk();
        $this->get('/mock-assets/fpot1/jee/no-such-file.png')->assertNotFound();
    }

    public function test_fpot1_paper_shape_answers_and_validation(): void
    {
        $rows = json_decode((string) file_get_contents(
            resource_path('question-banks/fpot1/jee-fpot1.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(75, $rows);
        $validator = app(MockQuestionValidator::class);
        foreach ($rows as $i => $row) {
            $expected = $i < 25 ? 'Physics' : ($i < 50 ? 'Chemistry' : 'Mathematics');
            $this->assertSame($expected, $row['subject'], 'Q'.($i + 1));
            $this->assertSame('mcq', $row['kind'], 'Q'.($i + 1));
            $this->assertSame(11, $row['grade'], 'Q'.($i + 1));
            $this->assertContains($row['answer'], ['A', 'B', 'C', 'D'], 'Q'.($i + 1).' answer');
            foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'solution'] as $field) {
                $value = (string) ($row[$field] ?? '');
                $this->assertNotSame('', trim($value), 'Q'.($i + 1).' '.$field);
                $this->assertStringNotContainsString('\\mspace', $value, 'Q'.($i + 1).' '.$field);
                $this->assertSame(0, substr_count(str_replace('\\$', '', $value), '$') % 2,
                    'Q'.($i + 1).' '.$field.' unbalanced $');
            }
            $built = MockRichContent::buildHtml($row);
            $errors = $validator->errors($built, 'jee');
            $this->assertSame([], array_values($errors),
                'Q'.($i + 1).': '.implode(' ', $errors));
        }
        // Match tables + derived-answer questions (source solutions mismatched).
        $this->assertStringContainsString('| List-I | List-II |', $rows[18]['question']);
        $this->assertStringContainsString('| List-I | List-II |', $rows[32]['question']);
        $this->assertSame('B', $rows[1]['answer']);   // Q2 automobile 160 m
        $this->assertSame('B', $rows[73]['answer']);  // Q74 flags 1956
        $this->assertSame('C', $rows[74]['answer']);  // Q75 26 terms
        $this->assertSame('A', $rows[57]['answer']);  // Q58 circle
        $this->assertSame('$3x^{2} + 3y^{2} - 13y = 0$', $rows[57]['option_a']);
        $this->assertStringContainsString('13}{6}', $rows[57]['solution']);
        // Stem figures in stems, not options (Q3 graph, Q7 disc, Q23 strings).
        $this->assertStringContainsString('[[image:/mock-assets/fpot1/jee/', $rows[2]['question']);
        $this->assertStringContainsString('[[image:/mock-assets/fpot1/jee/', $rows[6]['question']);
        $this->assertStringContainsString('[[image:/mock-assets/fpot1/jee/', $rows[22]['question']);
        foreach ([2, 6, 22] as $i) {
            foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $field) {
                $this->assertStringNotContainsString('[[image:', $rows[$i][$field]);
            }
        }
    }

    public function test_publish_fpot1_aa_bb_entry_gate_and_closes_others(): void
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-fpot1', 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $mk = function ($batch, $roll, $name) use ($branch) {
            $b = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
                'academic_year' => '2026-2027', 'name' => $batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id' => $b,
                'roll' => $roll, 'name' => $name]);
        };
        $aaJee = $mk('11-JEE-(2026-2027)', 'AA-11101', 'Aa Jee');
        $aaNeet = $mk('11-NEET-2026-2027', 'AA-11201', 'Aa Neet');
        $bbJee = $mk('MVM-2 GR.11 JEE (2026 - 27)', 'BB-11101', 'Bb Jee');
        $bbNeet = $mk('MVM-2 GR.11 NEET (2026 - 27)', 'BB-11201', 'Bb Neet');
        $mk('A - JEE(2026-27)', 'A-12101', 'Other');
        // Pre-existing open exams in all three tracks.
        $open = json_encode(['order' => 'abcde_roll', 'entry_closed' => false,
            'result_mode' => 'immediate', 'result_posted' => true]);
        foreach (['jee_mocks' => 'JEE GT 15', 'neet_mocks' => 'NEET GT 01'] as $table => $title) {
            DB::table($table)->insert(['tenant_id' => $tenant->id, 'title' => $title,
                'grade' => 12, 'questions' => '[]', 'candidates' => '[]',
                'seed' => 'seed', 'settings' => $open]);
        }
        DB::table('prime_mocks')->insert(['tenant_id' => $tenant->id,
            'title' => 'PRIME OT-08 Gr.6', 'grade' => 6, 'questions' => '[]',
            'candidates' => '[]', 'seed' => 'seed', 'settings' => $open]);

        $this->assertSame(0, Artisan::call('mock:publish-fpot1',
            ['tenant' => 'school-fpot1', '--dry-run' => true]));
        $this->assertSame(1, DB::table('jee_mocks')->count());
        $this->assertFalse(app(MockExamSettings::class)->entryClosed(
            DB::table('jee_mocks')->first()));

        $this->assertSame(0, Artisan::call('mock:publish-fpot1', ['tenant' => 'school-fpot1']));
        $mock = DB::table('jee_mocks')->where('title', 'JEE FP OT 1')->first();
        $this->assertNotNull($mock);
        $this->assertSame(11, (int) $mock->grade);
        $this->assertCount(75, json_decode($mock->questions, true));
        $this->assertSame([$aaJee, $aaNeet, $bbJee, $bbNeet],
            json_decode($mock->candidates, true));
        $settings = app(MockExamSettings::class)->get($mock);
        $this->assertSame('abcde_roll', $settings['order']);
        $this->assertFalse($settings['entry_closed']);
        $this->assertSame('2026-12-28', $settings['exam_date']);
        $this->assertSame('08:00', $settings['start_time']);
        $this->assertSame('later', $settings['result_mode']);
        $this->assertFalse($settings['result_posted']);
        // All other JEE/NEET/Prime exams entry-closed.
        foreach (['jee_mocks', 'neet_mocks', 'prime_mocks'] as $table) {
            foreach (DB::table($table)->where('tenant_id', $tenant->id)->get() as $other) {
                if ($table === 'jee_mocks' && (int) $other->id === (int) $mock->id) continue;
                $this->assertTrue(app(MockExamSettings::class)->entryClosed($other),
                    $table.' '.$other->title);
            }
        }
        // Idempotent re-run: same mock, no duplicate.
        $this->assertSame(0, Artisan::call('mock:publish-fpot1', ['tenant' => 'school-fpot1']));
        $this->assertSame(1, DB::table('jee_mocks')->where('title', 'JEE FP OT 1')->count());
        $this->assertSame((int) $mock->id,
            (int) DB::table('jee_mocks')->where('title', 'JEE FP OT 1')->value('id'));
    }
}
