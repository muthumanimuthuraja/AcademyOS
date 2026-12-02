<?php

namespace Tests\Feature;

use App\Services\WrittenMarkSummary;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WrittenMarkSummaryTest extends TestCase
{
    public function test_a_section_conflict_and_pending_items_keep_a_fractional_subtotal_provisional(): void
    {
        $summary = (new WrittenMarkSummary())->summarize(4200, [
            'first' => ['maximum' => 3360, 'items' => ['assessed' => 3360]],
            'case' => ['maximum' => 480, 'items' => ['case-one' => 300, 'case-two' => 300]],
            'long' => ['maximum' => 360, 'items' => ['choice' => 300, 'ambiguous' => 60]],
        ], [
            'assessed' => ['status' => 'proposed', 'units' => 1870, 'evidence' => 'Synthetic script pages 1–3'],
            'choice' => ['status' => 'pending', 'reason' => 'Question version requires confirmation.'],
            'ambiguous' => ['status' => 'pending', 'reason' => 'Selected response is ambiguous.'],
        ], rubricApproved: false);

        $this->assertSame(60, $summary['units_per_mark']);
        $this->assertSame(3360, $summary['assessed_maximum']);
        $this->assertSame(840, $summary['pending_maximum']);
        $this->assertSame(1870, $summary['assessed_subtotal']);
        $this->assertArrayHasKey('section', $summary['sections']['case']['holds']);
        $this->assertNull($summary['eligible_total']);
    }

    public function test_confirmed_zero_is_assessed_without_making_missing_or_proposed_marks_final(): void
    {
        $service = new WrittenMarkSummary();
        $sections = ['A' => ['maximum' => 120, 'items' => ['1.a' => 60, '1.b' => 60]]];
        $awards = [
            '1.a' => ['status' => 'confirmed', 'units' => 0, 'evidence' => 'Blank response area, page 1'],
            '1.b' => ['status' => 'confirmed', 'units' => 40, 'evidence' => 'Method credit, page 1'],
        ];

        $confirmed = $service->summarize(120, $sections, $awards, rubricApproved: true);
        $this->assertSame(40, $confirmed['eligible_total']);
        $this->assertSame(120, $confirmed['assessed_maximum']);
        $this->assertNull($service->summarize(120, $sections, $awards, rubricApproved: false)['eligible_total']);
        $this->assertNull($service->summarize(180, $sections, $awards, rubricApproved: true)['eligible_total']);
        $this->assertNull($service->summarize(120, $sections, $awards, rubricApproved: true, paperHolds: ['Version review'])['eligible_total']);

        $awards['1.b']['status'] = 'proposed';
        $this->assertNull($service->summarize(120, $sections, $awards, rubricApproved: true)['eligible_total']);
        unset($awards['1.b']);
        $missing = $service->summarize(120, $sections, $awards, rubricApproved: true);
        $this->assertSame(60, $missing['pending_maximum']);
        $this->assertNull($missing['eligible_total']);
    }

    public function test_an_unselected_alternative_cannot_be_counted(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WrittenMarkSummary())->summarize(120, [
            'A' => ['maximum' => 120, 'items' => ['main' => 120]],
        ], [
            'main' => ['status' => 'confirmed', 'units' => 120, 'evidence' => 'Page 1'],
            'alternative' => ['status' => 'confirmed', 'units' => 120, 'evidence' => 'Page 2'],
        ], rubricApproved: true);
    }
}
