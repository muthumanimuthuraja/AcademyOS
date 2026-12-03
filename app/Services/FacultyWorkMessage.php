<?php

namespace App\Services;

class FacultyWorkMessage
{
    public const ACTIVITIES = ['Teaching', 'Revision', 'Exam duty', 'Leave notice', 'Other'];

    public function split(string $message): array
    {
        $entries = [];
        $unclassified = [];
        foreach (preg_split('/\R/u', $message) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (!preg_match('/^(?:grade\s+|class\s+)?(1[0-2]|[1-9])(?:st|nd|rd|th)?(?:\s*[:.\-–]\s*|\s+)(.+)$/iu', $line, $parts)) {
                $unclassified[] = $line;

                continue;
            }

            $notes = trim($parts[2]);
            $entries[] = [
                'grade' => (int) $parts[1],
                'activity' => match (true) {
                    (bool) preg_match('/\b(invigilat\w*|exam duty|proctor\w*)\b/i', $notes) => 'Exam duty',
                    (bool) preg_match('/\b(revis\w*|error list|discus\w*|practice)\b|Q\s*&\s*A/i', $notes) => 'Revision',
                    default => 'Teaching',
                },
                'notes' => $notes,
            ];
        }

        return ['entries' => $entries, 'unclassified' => $unclassified];
    }
}
