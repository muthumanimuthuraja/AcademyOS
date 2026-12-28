<?php
namespace Tests\Feature;
use App\Services\MockOpenFpot1Now;
use Tests\TestCase;
class MockOpenFpot1NowTest extends TestCase {
 public function test_clears_1830_gate_keeps_batches(): void {
  $in = ['11-NEET-2026-2027'=>['opens_at'=>'2026-12-28T13:00:00+00:00']];
  $this->assertSame(['11-NEET-2026-2027'=>['opens_at'=>null]], MockOpenFpot1Now::clearRules($in));
  $this->assertNull(MockOpenFpot1Now::clearRules(null));
 }
}
