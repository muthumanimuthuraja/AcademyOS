<?php
namespace Tests\Feature; use App\Services\Gr11Analytics; use Tests\TestCase;
class Gr11AnalyticsTest extends TestCase {
 public function test_aa_analytics_excel_only(): void { $a=app(Gr11Analytics::class);
  $this->assertCount(81,$a->students());
  $s=$a->forRoll('AA-11101'); $this->assertNotNull($s);
  $this->assertCount(20,$s['objective']); $this->assertCount(6,$s['subjective']);
  $this->assertSame(68.18,$s['board_percent']); // Quarterly Excel %
  $this->assertArrayNotHasKey('health_score',$s);
  $this->assertArrayNotHasKey('predicted_next_range',$s);
  $this->assertArrayNotHasKey('working_stage',$s);
  $this->assertArrayNotHasKey('quadrant',$s);
  $this->assertSame($s['metrics_total'],count($s['metrics_catalog']));
  $this->assertSame($s['parent_easy_count'],count($s['objective_cards'])+count($s['subjective_cards']));
  $this->assertNotEmpty($s['needed_cards']); $this->assertNotNull($s['subjective_combined']['avg']);
  $c=$a->classStats(); $this->assertSame(81,$c['students']); $this->assertCount(10,$c['top10']);
  $this->assertStringContainsString('incomplete',$c['half_note']);
  $neet=$a->forRoll('AA-11201'); $this->assertSame('NEET',$neet['one_view']['track']); $this->assertSame(35,$neet['track_n']);
  $santhana=$a->forRoll('AA-11235'); $this->assertCount(20,$santhana['objective']);
  $this->assertContains('OT-02',$santhana['absent_exams']);
  $levels=$a->classExtra()['levels']; $this->assertSame(46,$levels['JEE']['n']); $this->assertSame(35,$levels['NEET']['n']); $this->assertSame(81,$levels['School']['n']); }
}
