<?php
namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One logical source for the all-exams results page and Rank-1
 * certificates. Scoring/ranks/subject marks come from MockTotalResults
 * (which excludes every faculty/demo record); this class only applies
 * competition ranking so joint firsts share Rank 1, publish gates and
 * certificate identity. No second scoring path is introduced.
 */
class MockResultsCertificates
{
    public function exams(int $tenantId, ?string $examKey = null): array
    {
        $out = [];
        foreach (['jee' => 'JEE', 'neet' => 'NEET', 'prime' => 'PRIME'] as $track => $label) {
            $mocks = DB::table($track.'_mocks')->where('tenant_id', $tenantId)
                ->orderByDesc('id')->get();
            foreach ($mocks as $mock) {
                $key = $track.':'.$mock->id;
                if ($examKey && $examKey !== $key) continue;
                $data = app(MockTotalResults::class)->build($track, $mock);
                $rows = $this->competitionRanks($data['rows']);
                $finished = array_values(array_filter($rows, fn ($r) => $r['status'] === 'finished'));
                $topScore = $finished ? max(array_column($finished, 'score')) : null;
                $settings = app(MockExamSettings::class)->get($mock);
                $out[] = [
                    'key' => $key, 'track' => $track, 'track_label' => $label,
                    'mock' => $mock, 'mock_id' => (int) $mock->id, 'title' => $mock->title,
                    'grade' => $mock->grade, 'rows' => $rows, 'finished' => $finished,
                    'kpi' => $data['kpi'], 'subject_names' => $data['subject_names'],
                    'exam_date' => $settings['exam_date'] ?? null,
                    'published' => app(MockExamSettings::class)->resultVisible($mock)
                        || ($finished && app(MockExamSettings::class)->resultVisibleFor($mock, (int) $finished[0]['submitted_at'])),
                    'top_score' => $topScore,
                    'toppers' => $topScore === null ? [] : array_values(array_filter(
                        $finished, fn ($r) => $r['score'] === $topScore)),
                ];
            }
        }
        usort($out, fn ($a, $b) => [$b['exam_date'] ?? '', $b['mock_id']] <=> [$a['exam_date'] ?? '', $a['mock_id']]);
        return $out;
    }

    private function competitionRanks(array $rows): array
    {
        $scores = array_column(array_filter($rows, fn ($r) => $r['status'] === 'finished'), 'score');
        foreach ($rows as &$row) {
            $row['rank'] = $row['status'] === 'finished'
                ? 1 + count(array_filter($scores, fn ($s) => $s > $row['score'])) : null;
            $row['subject_label'] = collect($row['subject_marks'] ?? [])
                ->filter(fn ($v) => $v !== null)
                ->map(fn ($v, $k) => $k.' '.$v)->implode(' · ');
        }
        unset($row);
        return $rows;
    }

    public function certificates(int $tenantId): array
    {
        $certs = [];
        foreach ($this->exams($tenantId) as $exam) {
            foreach ($exam['toppers'] as $row) $certs[] = $this->certificateData($tenantId, $exam, $row);
        }
        return $certs;
    }

    public function certificate(int $tenantId, string $track, int $mockId, int $recordId): ?array
    {
        $exam = $this->exams($tenantId, $track.':'.$mockId)[0] ?? null;
        if (!$exam) return null;
        foreach ($exam['toppers'] as $row) {
            if ((int) $row['id'] === $recordId) return $this->certificateData($tenantId, $exam, $row);
        }
        return null;
    }

    private function certificateData(int $tenantId, array $exam, array $row): array
    {
        $date = $exam['exam_date']
            ? Carbon::parse($exam['exam_date'])->format('d M Y')
            : Carbon::createFromTimestamp((int) $row['submitted_at'], 'Asia/Kolkata')->format('d M Y');
        $id = $this->certificateId($tenantId, $exam['track'], $exam['mock_id'], (int) $row['id'],
            (int) $row['score'], (int) $row['submitted_at']);
        return [
            'id' => $id, 'tenant_id' => $tenantId, 'track' => $exam['track'],
            'track_label' => $exam['track_label'], 'mock_id' => $exam['mock_id'],
            'mock' => $exam['mock'], 'exam_title' => $exam['title'], 'grade' => $exam['grade'],
            'record_id' => (int) $row['id'], 'name' => $row['name'], 'roll' => $row['roll'],
            'batch' => $row['batch'], 'score' => (int) $row['score'], 'max' => (int) $row['max'],
            'subject_label' => $row['subject_label'], 'date' => $date,
            'submitted_at' => (int) $row['submitted_at'], 'published' => $exam['published'],
            'joint_first' => count($exam['toppers']) > 1, 'topper_count' => count($exam['toppers']),
            'verify_url' => route('certificates.verify', $id),
        ];
    }

    public function certificateId(int $tenantId, string $track, int $mockId, int $recordId, int $score, int $submittedAt): string
    {
        $hash = strtoupper(substr(hash_hmac('sha256',
            implode('|', [$tenantId, $track, $mockId, $recordId, $score, $submittedAt]),
            (string) config('app.key')), 0, 10));
        return 'SC-'.strtoupper($track).'-'.$mockId.'-'.$recordId.'-'.$hash;
    }

    /** Public verification: ID encodes track/mock/record; hash must match
     *  the live Rank-1 data and the result must be published. */
    public function verify(string $id): ?array
    {
        if (!preg_match('/\ASC-(JEE|NEET|PRIME)-(\d+)-(\d+)-([A-F0-9]{10})\z/', strtoupper($id), $m)) return null;
        $track = strtolower($m[1]);
        $mock = DB::table($track.'_mocks')->find((int) $m[2]);
        if (!$mock) return null;
        $cert = $this->certificate((int) $mock->tenant_id, $track, (int) $m[2], (int) $m[3]);
        if (!$cert || !hash_equals($cert['id'], strtoupper($id))) return null;
        if (!app(MockExamSettings::class)->resultVisibleFor($mock, $cert['submitted_at'])) return null;
        return $cert;
    }

    /** Student's own published results across every exam, with rank,
     *  subject marks and Rank-1 certificate link where earned. */
    public function studentResults($user): array
    {
        $links = DB::table('student_account_links')->where('user_id', $user->id)
            ->get(['tenant_id', 'student_record_id']);
        if ($links->isEmpty()) return [];
        $settings = app(MockExamSettings::class);
        $out = [];
        foreach ($links as $link) {
            foreach ($this->exams((int) $link->tenant_id) as $exam) {
                $row = collect($exam['rows'])->firstWhere('id', (int) $link->student_record_id);
                if ((!$row || $row['status'] !== 'finished') && MockFacultyDemo::isFacultyDemoUser($user)) {
                    // Demo sees its own submitted result tile, but is never
                    // ranked and never earns a certificate.
                    $attempt = DB::table($exam['track'].'_attempts')
                        ->where($exam['track'].'_mock_id', $exam['mock_id'])
                        ->where('student_record_id', $link->student_record_id)
                        ->whereNotNull('submitted_at')->first();
                    if (!$attempt) continue;
                    $batch = DB::table('student_records as s')
                        ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                        ->where('s.id', $link->student_record_id)->value('b.name');
                    $out[] = ['track' => $exam['track_label'], 'track_key' => $exam['track'],
                        'title' => $exam['title'], 'batch' => $batch,
                        'submitted_at' => (int) $attempt->submitted_at,
                        'submitted_label' => Carbon::createFromTimestamp((int) $attempt->submitted_at, 'Asia/Kolkata')->format('D d M Y, h:i A'),
                        'score' => $attempt->score, 'max' => $exam['kpi']['max'], 'rank' => '—',
                        'cohort' => count($exam['finished']), 'published' => true, 'subject_label' => '',
                        'url' => route($exam['track'].'.attempt', [$exam['mock_id'], (int) $link->student_record_id]),
                        'certificate_url' => null];
                    continue;
                }
                if (!$row || $row['status'] !== 'finished') continue;
                // Muthu 2026-12-26: student sees EVERY exam they submitted
                // (own score/subjects) immediately. Rank/cohort/certificate
                // and answers/solutions stay behind the publish gate so
                // nothing leaks while others are still writing.
                $published = MockFacultyDemo::isFacultyDemoUser($user)
                    || $settings->resultVisibleFor($exam['mock'], (int) $row['submitted_at']);
                $isTopper = $published && $row['rank'] === 1;
                $out[] = [
                    'track' => $exam['track_label'], 'track_key' => $exam['track'],
                    'title' => $exam['title'], 'batch' => $row['batch'],
                    'submitted_at' => (int) $row['submitted_at'],
                    'submitted_label' => Carbon::createFromTimestamp((int) $row['submitted_at'], 'Asia/Kolkata')
                        ->format('D d M Y, h:i A'),
                    'score' => $row['score'], 'max' => $row['max'], 'published' => $published,
                    'rank' => $published ? $row['rank'] : null,
                    'cohort' => $published ? count($exam['finished']) : null, 'subject_label' => $row['subject_label'], 'subject_marks' => $row['subject_marks'] ?? [],
                    'url' => route($exam['track'].'.attempt', [$exam['mock_id'], (int) $row['id']]),
                    'certificate_url' => $isTopper
                        ? route('student.certificates.top', [$exam['track'], $exam['mock_id'], (int) $row['id']]) : null,
                ];
            }
        }
        usort($out, fn ($a, $b) => $b['submitted_at'] <=> $a['submitted_at']);
        return $out;
    }

    public function studentCertificates($user): array
    {
        $links = DB::table('student_account_links')->where('user_id', $user->id)
            ->get(['tenant_id', 'student_record_id']);
        $settings = app(MockExamSettings::class);
        $out = [];
        foreach ($links as $link) {
            foreach ($this->certificates((int) $link->tenant_id) as $cert) {
                if ($cert['record_id'] !== (int) $link->student_record_id) continue;
                if (!MockFacultyDemo::isFacultyDemoUser($user)
                    && !$settings->resultVisibleFor($cert['mock'], $cert['submitted_at'])) continue;
                $cert['url'] = route('student.certificates.top',
                    [$cert['track'], $cert['mock_id'], $cert['record_id']]);
                $out[] = $cert;
            }
        }
        return $out;
    }
}
