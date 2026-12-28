<?php
namespace Tests\Feature;
use App\Services\MockNeetFpot1Q42Fix;
use Tests\TestCase;
class MockNeetFpot1Q42FixTest extends TestCase {
 public function test_q42_wording_answer_b(): void {
  $r=MockNeetFpot1Q42Fix::fixedRow(['question'=>'(iv) Superposition of waves travelling in same direction','answer'=>'A']);
  $this->assertStringContainsString('two waves of slightly different frequencies travelling in the same direction',$r['question']);
  $this->assertSame('B',$r['answer']);
 }
}
