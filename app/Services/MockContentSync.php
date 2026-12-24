<?php

namespace App\Services;

/**
 * Realtime question-content sync for writing students (2026-12-24):
 * when a question is corrected mid-exam (editor / refresh), the save
 * heartbeat carries the console's known content version; on mismatch
 * the server returns the student's own shuffled paper (question +
 * options HTML only, never answers) and the console swaps the HTML
 * in place — answers, timer, focus and fullscreen untouched.
 */
class MockContentSync
{
    public static function version(object $mock): string
    {
        return hash('sha256', (string) ($mock->questions ?? ''));
    }

    /** Sanitized per-student paper for the console (no answer/solution). */
    public static function questions(array $paper): array
    {
        return array_map(
            fn ($row) => array_intersect_key($row, array_flip(
                ['subject', 'question', 'question_html', 'kind', 'options', 'options_html'])),
            $paper);
    }

    /**
     * Extra save-response fields when the client's version is stale.
     * $paper is the attempt's shuffled paper from the track service.
     */
    public static function stalePayload(object $mock, ?string $clientVersion, array $paper, bool $force = false): array
    {
        $version = self::version($mock);
        if (!$force && ($clientVersion === null || hash_equals($version, $clientVersion))) {
            return ['content_version' => $version];
        }

        return ['content_version' => $version, 'questions' => self::questions($paper)];
    }
}
