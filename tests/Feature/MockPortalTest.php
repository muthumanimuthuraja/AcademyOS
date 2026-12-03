<?php

namespace Tests\Feature;

use App\Support\MockClassEligibility;
use Tests\TestCase;

class MockPortalTest extends TestCase
{
    public function test_mock_class_eligibility_handles_roster_labels(): void
    {
        $eligibility = app(MockClassEligibility::class);
        $this->assertTrue($eligibility->eligible('11-JEE-(2026-2027)', '11001', 'JEE', 11));
        $this->assertTrue($eligibility->eligible('MVM-2 GR.11 NEET (2026-27)', '11009', 'NEET', 11));
        $this->assertTrue($eligibility->eligible('12NEET (2026-27)', '12031', 'NEET', 12));
        $this->assertFalse($eligibility->eligible('Demo JEE Grade 12', '12001', 'JEE'));
        $this->assertFalse($eligibility->eligible('11-NEET-2026-2027', '11001', 'JEE'));
        $this->assertFalse($eligibility->eligible('10 F (2026-2027)', '11001', 'JEE'));
    }
}
