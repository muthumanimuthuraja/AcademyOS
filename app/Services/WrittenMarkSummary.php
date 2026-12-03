<?php

namespace App\Services;

use InvalidArgumentException;

class WrittenMarkSummary
{
    // A mark has 60 units so halves, thirds, quarters and fifths can be added exactly.
    public const UNITS_PER_MARK = 60;

    /**
     * Sections contain only the selected, assessable question paths for one script.
     * The maxima and marks use integer units. A held section keeps its declared maximum.
     */
    public function summarize(int $declaredMaximum, array $sections, array $awards, bool $rubricApproved, array $paperHolds = []): array
    {
        if ($declaredMaximum <= 0 || !$sections) {
            throw new InvalidArgumentException('A declared maximum and at least one section are required.');
        }

        $sectionResults = [];
        $seen = [];
        foreach ($sections as $section => $rules) {
            $maximum = $rules['maximum'];
            $items = $rules['items'];
            if (!is_int($maximum) || $maximum <= 0
                || array_filter($items, fn ($cap) => !is_int($cap) || $cap <= 0)) {
                throw new InvalidArgumentException("Invalid maximum in section $section.");
            }

            $hold = $rules['hold'] ?? null;
            if (array_sum($items) !== $maximum) {
                $hold ??= 'The item maxima and the declared section maximum differ.';
            }

            $result = [
                'maximum' => $maximum,
                'assessed_maximum' => 0,
                'pending_maximum' => 0,
                'subtotal' => 0,
                'holds' => [],
                'proposed_items' => [],
            ];

            foreach ($items as $item => $cap) {
                if (isset($seen[$item])) {
                    throw new InvalidArgumentException("Duplicate assessment item $item.");
                }
                $seen[$item] = true;

                if ($hold !== null) {
                    continue;
                }

                $award = $awards[$item] ?? null;
                if ($award === null || ($award['status'] ?? null) === 'pending') {
                    $result['pending_maximum'] += $cap;
                    $result['holds'][$item] = $award['reason'] ?? 'Faculty review required.';

                    continue;
                }

                $status = $award['status'] ?? null;
                $units = $award['units'] ?? null;
                $evidence = $award['evidence'] ?? null;
                if (!in_array($status, ['confirmed', 'proposed'], true)
                    || !is_int($units) || $units < 0 || $units > $cap
                    || !is_string($evidence) || trim($evidence) === '') {
                    throw new InvalidArgumentException("Invalid award or missing evidence for item $item.");
                }

                $result['assessed_maximum'] += $cap;
                $result['subtotal'] += $units;
                if ($status === 'proposed') {
                    $result['proposed_items'][] = $item;
                }
            }

            if ($hold !== null) {
                $result['pending_maximum'] = $maximum;
                $result['holds']['section'] = $hold;
            }
            $sectionResults[$section] = $result;
        }

        if (array_diff_key($awards, $seen)) {
            throw new InvalidArgumentException('An award references an item outside the selected question paths.');
        }

        $assessed = array_sum(array_column($sectionResults, 'assessed_maximum'));
        $pending = array_sum(array_column($sectionResults, 'pending_maximum'));
        $subtotal = array_sum(array_column($sectionResults, 'subtotal'));
        if ($assessed + $pending !== $declaredMaximum) {
            $paperHolds[] = 'The section maxima and declared paper maximum differ.';
        }
        if (!$rubricApproved) {
            $paperHolds[] = 'Faculty approval of the marking rubric is pending.';
        }

        $hasProposals = count(array_merge(...array_column($sectionResults, 'proposed_items'))) > 0;

        return [
            'units_per_mark' => self::UNITS_PER_MARK,
            'declared_maximum' => $declaredMaximum,
            'assessed_maximum' => $assessed,
            'pending_maximum' => $pending,
            'assessed_subtotal' => $subtotal,
            'eligible_total' => $pending === 0 && !$paperHolds && !$hasProposals ? $subtotal : null,
            'paper_holds' => $paperHolds,
            'sections' => $sectionResults,
        ];
    }
}
