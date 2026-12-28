<?php
namespace Tests\Feature;
use App\Services\MockExamSettings;
use Tests\TestCase;
class MockNoReadingFpot1Test extends TestCase {
 public function test_reading_zero_direct_and_default_15(): void {
  $svc=app(MockExamSettings::class);
  $this->assertSame([0,10800],$svc->timing((object)['settings'=>json_encode(['reading_minutes'=>0,'writing_minutes'=>180])],900,10800));
  $this->assertSame([900,10800],$svc->timing((object)['settings'=>'{}'],900,10800));
 }
}
