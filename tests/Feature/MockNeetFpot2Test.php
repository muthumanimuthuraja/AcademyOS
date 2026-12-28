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
/** NEET FP OT 2 (Class 11, Muthu 2026-12-28): 180 MCQ, entry LOCKED
 *  for faculty proofread, AA NEET + faculty/demo, other exams untouched. */
class MockNeetFpot2Test extends TestCase
{
    use RefreshDatabase;
    public function test_asset_route(): void
    {
        $files = glob(resource_path('question-banks/fpot2/media/neet/*'));
        $this->assertCount(24, $files);
        foreach ($files as $f) $this->get('/mock-assets/fpot2/neet/'.basename($f))->assertOk();
        $this->get('/mock-assets/fpot2/neet/nope.png')->assertNotFound();
    }
    public function test_paper_shape_answers_validation(): void
    {
        $rows = json_decode((string) file_get_contents(resource_path('question-banks/fpot2/neet-fpot2.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(180, $rows);
        $validator = app(MockQuestionValidator::class);
        $normalizer = app(MockQuestionNormalizer::class);
        foreach ($rows as $i => $row) {
            $this->assertSame($i < 45 ? 'Physics' : ($i < 90 ? 'Chemistry' : 'Biology'), $row['subject'], 'Q'.($i+1));
            $this->assertSame('mcq', $row['kind']); $this->assertSame(11, $row['grade']);
            $this->assertSame($i+1, $row['source_number']);
            $this->assertContains($row['answer'], ['A','B','C','D'], 'Q'.($i+1));
            foreach (['question','option_a','option_b','option_c','option_d','solution'] as $f) {
                $v = (string) ($row[$f] ?? '');
                $this->assertNotSame('', trim($v), 'Q'.($i+1).' '.$f);
                $this->assertStringNotContainsString('\\mspace', $v);
                $this->assertSame(0, substr_count(str_replace('\\$', '', $v), '$') % 2, 'Q'.($i+1).' '.$f.' $');
            }
            $normalized = $normalizer->normalizeRow($row);
            $this->assertSame($row['answer'], $normalized['answer'], 'Q'.($i+1).' answer changed');
            $errors = array_values($validator->errors($normalized, 'neet'));
            if ($i+1 === 64) { // source duplicate ethanol A/D, faculty-verify
                $this->assertSame(['Two or more options are identical (duplicate options).'], $errors);
            } else {
                $this->assertSame([], $errors, 'Q'.($i+1).': '.implode(' ', $errors));
            }
        }
        $this->assertSame('A', $rows[20]['answer']); // Q21 derived 0.1J
        $this->assertSame('B', $rows[63]['answer']); // Q64
        foreach ([95,106,115,126,141] as $i) {
            $this->assertMatchesRegularExpression('/\| List-I \| List-II \|/', $rows[$i]['question'], 'Q'.($i+1));
        }
        $referenced = [];
        foreach ($rows as $row) foreach (MockRichContent::FIELDS as $f) {
            if (preg_match_all('#\[\[image:/mock-assets/fpot2/neet/([A-Za-z0-9_.-]+)\]\]#', (string) $row[$f], $m)) $referenced = array_merge($referenced, $m[1]);
        }
        $this->assertCount(24, array_unique($referenced));
        foreach (array_unique($referenced) as $f) $this->assertFileExists(resource_path('question-banks/fpot2/media/neet/'.$f));
    }
    public function test_publish_locked_aa_neet_others_untouched(): void
    {
        $tenant = Tenant::create(['name'=>'School','slug'=>'school-neet-fpot2','type'=>'academy']);
        $branch = $tenant->branches()->create(['code'=>'MAIN','name'=>'Main']);
        $mk = function ($batch,$roll) use ($branch) {
            $b = DB::table('academic_batches')->insertGetId(['branch_id'=>$branch->id,'academic_year'=>'2026-2027','name'=>$batch]);
            return DB::table('student_records')->insertGetId(['academic_batch_id'=>$b,'roll'=>$roll,'name'=>$roll]);
        };
        $aa = $mk('11-NEET-2026-2027','AA-11201'); $mk('11-JEE-(2026-2027)','AA-11101');
        $open = json_encode(['order'=>'abcde_roll','entry_closed'=>false,'exam_date'=>'2026-12-28','start_time'=>'08:00','result_mode'=>'later','result_posted'=>false]);
        DB::table('neet_mocks')->insert(['tenant_id'=>$tenant->id,'title'=>'NEET FP OT 1','grade'=>11,'questions'=>'[]','candidates'=>'[]','seed'=>'s','settings'=>$open]);
        $this->assertSame(0, Artisan::call('mock:publish-neet-fpot2', ['tenant'=>'school-neet-fpot2','--dry-run'=>true]));
        $this->assertSame(1, DB::table('neet_mocks')->count());
        $this->assertSame(0, Artisan::call('mock:publish-neet-fpot2', ['tenant'=>'school-neet-fpot2']));
        $mock = DB::table('neet_mocks')->where('title','NEET FP OT 2')->first();
        $this->assertNotNull($mock); $this->assertCount(180, json_decode($mock->questions,true));
        $this->assertSame([$aa], json_decode($mock->candidates,true));
        $s = app(MockExamSettings::class)->get($mock);
        $this->assertTrue($s['entry_closed']); $this->assertSame('2026-12-29',$s['exam_date']);
        $this->assertSame('later',$s['result_mode']); $this->assertFalse($s['result_posted']);
        $this->assertFalse(app(MockExamSettings::class)->entryClosed(DB::table('neet_mocks')->where('title','NEET FP OT 1')->first()));
        $this->assertSame(0, Artisan::call('mock:publish-neet-fpot2', ['tenant'=>'school-neet-fpot2']));
        $this->assertSame(1, DB::table('neet_mocks')->where('title','NEET FP OT 2')->count());
    }
}
