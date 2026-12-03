<?php

namespace App\Support;

class MockClassEligibility
{
    public function eligible(string $class, string $roll, string $track, ?int $grade = null): bool
    {
        $class = strtoupper($class);
        $roll = strtoupper(trim($roll));
        $track = strtoupper($track);
        if (!in_array($track, ['JEE', 'NEET'], true)) return false;
        $other = $track === 'JEE' ? 'NEET' : 'JEE';
        if (str_contains($class, $other) || str_contains($roll, $other) || preg_match('/\bDEMO\b/', $class)) return false;
        if (!str_contains($class, $track) && !str_contains($roll, $track)) return false;
        $level = $this->grade($class, $roll);
        return in_array($level, [11, 12], true) && ($grade === null || $level === $grade);
    }

    public function grade(string $class, string $roll = ''): ?int
    {
        $class = preg_replace('/\bGR[. ]*/', ' ', strtoupper($class));
        if (preg_match('/(?<![0-9])(11|12)(?![0-9])/', $class, $match)) return (int) $match[1];
        if (preg_match('/^\s*(11|12)/', $roll, $match)) return (int) $match[1];
        return null;
    }
}
