<?php

namespace App\Support;

class MockClassEligibility
{
    /** The only two classes shown in login / records / portal displays. */
    public const A_BATCHES = ['A - JEE(2026-27)', 'A - NEET(2026-27)'];
    public const SIMPLIFY_JEE_BATCH = 'Simplify JEE';

    public const SPF_BATCHES = [6 => '6F (2026-2027)', 7 => '7F (2026-2027)',
        8 => '8F (2026-2027)', 9 => '9F (2026-2027)', 10 => '10 F (2026-2027)'];

    /** Regroup 2026-12-22 (Muthu Excel): two login heads only.
     *  Prime Foundation A- = 6F-10F, B- = GR.6-9 MVM-2.
     *  Simplify JEE A- = A-JEE/NEET, AA- = 11-JEE/NEET,
     *  B- = MVM-2 JEE/NEET, BB- = MVM-2 GR.11, E- = CVM JEE/NEET.
     *  Batch name => [prefix, head, track]. */
    public const REGROUP_BATCHES = [
        '6F (2026-2027)' => ['A', 'prime', 'PRIME'],
        '7F (2026-2027)' => ['A', 'prime', 'PRIME'],
        '8F (2026-2027)' => ['A', 'prime', 'PRIME'],
        '9F (2026-2027)' => ['A', 'prime', 'PRIME'],
        '10 F (2026-2027)' => ['A', 'prime', 'PRIME'],
        'GR.6-MVM-2 (2026-27)' => ['B', 'prime', 'PRIME'],
        'GR.7-MVM-2 (2026-27)' => ['B', 'prime', 'PRIME'],
        'GR.8-MVM-2 (2026-27)' => ['B', 'prime', 'PRIME'],
        'GR.9-MVM-2 (2026-27)' => ['B', 'prime', 'PRIME'],
        'A - JEE(2026-27)' => ['A', 'simplify', 'JEE'],
        'A - NEET(2026-27)' => ['A', 'simplify', 'NEET'],
        '11-JEE-(2026-2027)' => ['AA', 'simplify', 'JEE'],
        '11-NEET-2026-2027' => ['AA', 'simplify', 'NEET'],
        'MVM-2 -JEE-(2026-2027)' => ['B', 'simplify', 'JEE'],
        'MVM-2-NEET (2026-2027)' => ['B', 'simplify', 'NEET'],
        'MVM-2 GR.11 JEE (2026 - 27)' => ['BB', 'simplify', 'JEE'],
        'MVM-2 GR.11 NEET (2026 - 27)' => ['BB', 'simplify', 'NEET'],
        'CVM-JEE-(2026-2027)' => ['E', 'simplify', 'JEE'],
        'CVM-NEET-(2026-2027)' => ['E', 'simplify', 'NEET'],
    ];

    public const PRIME_B_BATCHES = [6 => 'GR.6-MVM-2 (2026-27)',
        7 => 'GR.7-MVM-2 (2026-27)', 8 => 'GR.8-MVM-2 (2026-27)',
        9 => 'GR.9-MVM-2 (2026-27)'];

    /** Resolve a regroup roll under a login head to its batch.
     *  Returns ['batch'=>name,'track'=>JEE|NEET|PRIME,'grade'=>?int]
     *  or null when the roll is not a regroup roll for that head. */
    public function regroupBatchForRoll(string $head, string $roll): ?array
    {
        $roll = strtoupper(trim($roll));
        if ($head === 'prime') {
            if (!preg_match('/\A([AB])-(\d+)\z/', $roll, $m)) return null;
            $digits = $m[2];
            $grade = preg_match('/\A10\d{2}\z/', $digits) ? 10
                : (preg_match('/\A([6-9])\d{3}\z/', $digits, $g) ? (int) $g[1] : null);
            if ($grade === null) return null;
            $batch = $m[1] === 'A' ? (self::SPF_BATCHES[$grade] ?? null)
                : (self::PRIME_B_BATCHES[$grade] ?? null);
            return $batch ? ['batch' => $batch, 'track' => 'PRIME', 'grade' => $grade] : null;
        }
        if ($head !== 'simplify') return null;
        if (!preg_match('/\A(AA|BB|A|B|E)-(\d+)\z/', $roll, $m)) return null;
        foreach (self::REGROUP_BATCHES as $batch => [$prefix, $h, $track]) {
            if ($h !== 'simplify' || $prefix !== $m[1]) continue;
            // 121xx/111xx = JEE side, 122xx/112xx = NEET side.
            $isNeet = preg_match('/\A1[12]2\d{2}\z/', $m[2]) === 1;
            $isJee = preg_match('/\A1[12]1\d{2}\z/', $m[2]) === 1;
            if (($track === 'NEET' && $isNeet) || ($track === 'JEE' && $isJee)) {
                return ['batch' => $batch, 'track' => $track,
                    'grade' => str_starts_with($m[2], '11') ? 11 : 12];
            }
        }
        return null;
    }

    public function trackForABatch(string $class): ?string
    {
        return match (trim($class)) {
            'A - JEE(2026-27)', 'Simplify JEE' => 'JEE',
            'A - NEET(2026-27)' => 'NEET',
            default => self::REGROUP_BATCHES[trim($class)][2]
                ?? ($this->spfGrade($class) !== null ? 'PRIME' : null),
        };
    }

    /** SPF Prime grade for exact F batches (6F..10F), else null. */
    public function spfGrade(string $class): ?int
    {
        foreach ([self::SPF_BATCHES, self::PRIME_B_BATCHES] as $map) foreach ($map as $g => $name) if (strcasecmp(trim($class), $name) === 0) return $g;
        $grade = false;
        return $grade === false ? null : (int) $grade;
    }

    public function eligible(string $class, string $roll, string $track, ?int $grade = null): bool
    {
        $class = strtoupper($class);
        $roll = strtoupper(trim($roll));
        $track = strtoupper($track);
        if ($track === 'PRIME') {
            $spf = $this->spfGrade($class);
            return $spf !== null && ($grade === null || $spf === $grade);
        }
        if (!in_array($track, ['JEE', 'NEET'], true)) return false;
        if (preg_match('/\b(?:DEMO|NCRT|NCERT)\b/', $class)) return false;
        if ($encoded = $this->numberedRoll($roll)) {
            return $encoded['track'] === $track && ($grade === null || $encoded['grade'] === $grade);
        }

        $other = $track === 'JEE' ? 'NEET' : 'JEE';
        if (str_contains($class, $other) || str_contains($roll, $other)) return false;
        if (!str_contains($class, $track) && !str_contains($roll, $track)) return false;
        $level = $this->grade($class, $roll);
        return in_array($level, [11, 12], true) && ($grade === null || $level === $grade);
    }

    /**
     * GT / Class-12 exact papers are restricted to exactly four classes:
     * 12 JEE, CVM JEE, 12 NEET and CVM NEET. CVM is a Class-12 equivalent.
     * Normalizes case, spacing and punctuation, and ignores a trailing
     * academic-year / section suffix (e.g. "12-JEE-(2026-2027)", "CVM JEE A").
     */
    public function restrictedBatch(string $class, string $track): bool
    {
        $track = strtoupper($track);
        if (!in_array($track, ['JEE', 'NEET'], true)) return false;
        $other = $track === 'JEE' ? 'NEET' : 'JEE';
        $name = $this->normalizeBatchName($class);
        if (preg_match('/\b(?:DEMO|NCRT|NCERT)\b/', $name)) return false;
        if (!preg_match('/\b'.$track.'\b/', $name) || preg_match('/\b'.$other.'\b/', $name)) return false;
        if (preg_match('/(?<![0-9])11(?![0-9])/', $name)) return false;
        $isTwelve = (bool) preg_match('/(?<![0-9])12(?![0-9])/', $name) || (bool) preg_match('/\AA '.$track.'\b/', $name);
        $isCvm = (bool) preg_match('/\bCVM\b/', $name);
        if (!$isTwelve && !$isCvm) return false;
        // Reject other named programmes/cohorts sharing the label.
        $rest = preg_replace('/\b(?:CLASS|GRADE|STD|GR|CVM|JEE|NEET)\b/', ' ', $name);
        $rest = preg_replace('/\b20\d{2}\s+(?:20\d{2}|\d{2})\b/', ' ', $rest ?? '');
        $rest = preg_replace('/(?<![0-9])(?:11|12|20\d{2})(?![0-9])/', ' ', $rest ?? '');
        $rest = trim(preg_replace('/\s+/', ' ', $rest ?? ''));
        // Allow nothing, or a single-letter section suffix.
        return $rest === '' || (bool) preg_match('/\A[A-Z]\z/', $rest);
    }

    public function eligibleRestricted(string $class, string $roll, string $track): bool
    {
        return $this->restrictedBatch($class, $track)
            && $this->eligible($class, $roll, $track, 12);
    }

    public function normalizeBatchName(string $class): string
    {
        $name = strtoupper(trim($class));
        $name = preg_replace('/(?<=\d)(JEE|NEET)\b/', ' $1', $name) ?? $name;
        $name = preg_replace('/\b(JEE|NEET)(?=\d)/', '$1 ', $name) ?? $name;
        $name = preg_replace('/[^A-Z0-9]+/', ' ', $name) ?? $name;

        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }

    public function grade(string $class, string $roll = ''): ?int
    {
        if ($encoded = $this->numberedRoll($roll)) return $encoded['grade'];
        if (str_contains($this->normalizeBatchName($class), 'SIMPLIFY JEE')) return 12;
        if (preg_match('/\bCVM\b/', $this->normalizeBatchName($class))) return 12;
        if (preg_match('/\AA (JEE|NEET)\b/', $this->normalizeBatchName($class))) return 12;
        $class = preg_replace('/\bGR[. ]*/', ' ', strtoupper($class));
        if (preg_match('/(?<![0-9])(11|12)(?![0-9])/', $class, $match)) return (int) $match[1];
        if (preg_match('/^\s*(11|12)/', $roll, $match)) return (int) $match[1];
        return null;
    }

    public function matchesPublishedMock(string $roll, string $track, int $grade): bool
    {
        if (strtoupper($track) === 'PRIME') return in_array($grade, [6, 7, 8, 9, 10], true);
        $encoded = $this->numberedRoll($roll);

        // Cross-track (2026-12-24): NEET-side students may write JEE exams
        // and vice versa. Candidate assignment + entry batch rule govern;
        // roll only encodes grade here, not track.
        return $encoded === null || $encoded['grade'] === $grade;
    }

    private function numberedRoll(string $roll): ?array
    {
        $roll = preg_replace('/\A(?:AA|BB|CC|EE|A|B|C|E)-/', '', strtoupper(trim($roll)));
        if (!preg_match('/\A(11|12)([12])[0-9]{2}\z/', $roll, $parts)) return null;

        return ['grade' => (int) $parts[1], 'track' => $parts[2] === '1' ? 'JEE' : 'NEET'];
    }
}
