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

    public function grade(string $class, string $roll = ''): ?int
    {
        if ($encoded = $this->numberedRoll($roll)) return $encoded['grade'];
        $class = preg_replace('/\bGR[. ]*/', ' ', strtoupper($class));
        if (preg_match('/(?<![0-9])(11|12)(?![0-9])/', $class, $match)) return (int) $match[1];
        if (preg_match('/^\s*(11|12)/', $roll, $match)) return (int) $match[1];
        return null;
    }

    public function matchesPublishedMock(string $roll, string $track, int $grade): bool
    {
        $encoded = $this->numberedRoll($roll);

        return $encoded === null || ($encoded['track'] === $track && $encoded['grade'] === $grade);
    }

    private function numberedRoll(string $roll): ?array
    {
        if (!preg_match('/\A(11|12)([12])[0-9]{2}\z/', trim($roll), $parts)) return null;

        return ['grade' => (int) $parts[1], 'track' => $parts[2] === '1' ? 'JEE' : 'NEET'];
    }
}
