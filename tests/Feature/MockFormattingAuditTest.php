<?php

namespace Tests\Feature;

use App\Services\MockPdfImportParser;
use App\Services\MockQuestionNormalizer;
use App\Services\MockQuestionValidator;
use App\Models\Tenant;
use App\Services\MockQuestionFormattingRepair;
use App\Services\MockRichContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Deep formatting audit (2026-12-13): JEE mocks showed raw pandoc
 * artifacts. The cleaner + collapsed-grid expansion must keep every
 * bundled paper validator-clean with no display-breaking leftovers.
 */
class MockFormattingAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_display_artifacts(): void
    {
        $this->assertSame('Velocity is ______ m/s.',
            MockRichContent::cleanDisplayArtifacts('Velocity is $\\$ m/s.'));
        $this->assertSame('\\(X =\\) ______ g. [Given : \\(O:16\\rbrack\\)',
            MockRichContent::cleanDisplayArtifacts('$X =$ $\\$ g. \\[Given : $O:16\\rbrack$'));
        $this->assertSame("Young's modulus - test",
            MockRichContent::cleanDisplayArtifacts("Young\\'s modulus \\- test"));
        $this->assertSame('First line Second line',
            MockRichContent::cleanDisplayArtifacts('First line\\ Second line'));
        $this->assertSame('\\(\\ln2\\) and \\(u\\sin\\theta\\)',
            MockRichContent::cleanDisplayArtifacts('$\\mathcal{l}n2$ and $usin\\theta$'));
        $this->assertSame('\\[\\text{Beat} = 15\\]',
            MockRichContent::cleanDisplayArtifacts('$$\\text{~Beat~} = 15$$'));
        $this->assertSame('a & b < c',
            MockRichContent::cleanDisplayArtifacts('a &amp; b &lt; c'));
        // Image tokens and math content survive untouched.
        $this->assertSame('[[image:/mock-assets/gt10/jee/x.png]] \\(\\frac{1}{2}\\)',
            MockRichContent::cleanDisplayArtifacts('[[image:/mock-assets/gt10/jee/x.png]] $\\frac{1}{2}$'));
        // KaTeX fragments: \mspace spacing dropped (incl. inside
        // \mathbf{}), stray # inside math escaped, plain # untouched.
        $this->assertSame('\\[\\sum_{x=0}^{\\infty}   k(x+1)3^{-x}=1\\]',
            MockRichContent::cleanDisplayArtifacts('$$\\sum_{x=0}^{\\infty}\\mspace{2mu}\\mspace{2mu} k(x+1)3^{-x}=1$$'));
        $this->assertSame('\\(\\mathbf{\\int}_{\\mathbf{0}}^{\\mathbf{\\pi}}\\frac{8xdx}{4}\\)',
            MockRichContent::cleanDisplayArtifacts('$\\mathbf{\\int}_{\\mathbf{0}}^{\\mathbf{\\pi}}\\mathbf{\\mspace{2mu}}\\frac{8xdx}{4}$'));
        $this->assertSame('\\[P = e^{1/3} \\# (1)\\]',
            MockRichContent::cleanDisplayArtifacts('\\[P = e^{1/3} # (1)\\]'));
        $this->assertSame('Question #5: \\(a \\# b\\)',
            MockRichContent::cleanDisplayArtifacts('Question #5: $a \\# b$'));
        // Nested delimiters collapse to the outer pair (KaTeX closes
        // at the first closer); sequential segments stay separate.
        $this->assertSame('\\(\\begin{matrix} p = 24 \\end{matrix}\\)',
            MockRichContent::cleanDisplayArtifacts('\\(\\(\\begin{matrix} \\(p\\) = 24 \\end{matrix}\\)\\)'));
        $this->assertSame('\\[x + y\\]',
            MockRichContent::cleanDisplayArtifacts('\\[\\[x + \\(y\\)\\]\\]'));
        $this->assertSame('\\(a\\) and \\[b\\] and \\(c\\)',
            MockRichContent::cleanDisplayArtifacts('\\(a\\) and \\[b\\] and \\(c\\)'));
        // $...$ converted inside existing \(...\) must not nest either.
        $this->assertSame('\\(value of p is 24\\)',
            MockRichContent::cleanDisplayArtifacts('\\(value of $p$ is 24\\)'));
        // Fill-in blank inside math (GT-02 Q1 red \mathbf{______}).
        $this->assertSame('value is \\(\\underline{\\hspace{2em}}\\).',
            MockRichContent::cleanDisplayArtifacts('value is \\(\\mathbf{______}\\).'));
        $this->assertSame('value is \\(\\underline{\\hspace{2em}}\\) gram.',
            MockRichContent::cleanDisplayArtifacts('value is \\(______\\) gram.'));
        $this->assertTrue(MockRichContent::hasKatexFragments('\\(\\mathbf{______}\\)'));
        $this->assertTrue(MockRichContent::hasKatexFragments('\\(\\(p\\)\\)'));
        $this->assertFalse(MockRichContent::hasKatexFragments('\\(p\\) and \\[q\\]'));
    }

    /** Live JEE practice Q73 solution still red: nested delimiters
     *  \(\(\begin{matrix}... Least natural value of \(p\) is 24\)\).
     *  Validator must flag nested \( inside math (plain + stale html);
     *  normalize/repair must collapse to one outer pair, answer kept. */
    public function test_nested_math_delimiters_are_flagged_and_collapsed(): void
    {
        $normalizer = app(MockQuestionNormalizer::class);
        $validator = app(MockQuestionValidator::class);
        $row = ['subject' => 'Mathematics', 'grade' => 12, 'chapter' => 'Calculus',
            'portion' => 'Practice', 'difficulty' => 'medium', 'kind' => 'numerical',
            'question' => 'Find the least natural value of p.', 'answer' => '24',
            'solution' => "(24)\n\n\\(\\(\\begin{matrix}\n & p^{2} - 25p + 24 \\geq 0 \\\\\n"
                ." & \\text{Least natural value of } \\(p\\) \\text{ is } 24\n\\end{matrix}\\)\\)"];
        $row['solution_html'] = htmlspecialchars($row['solution'], ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('nested',
            implode(' ', $validator->errors($row, 'jee')), 'nested flagged before');
        $fixed = $normalizer->normalizeRow($row);
        $this->assertSame([], $validator->errors($fixed, 'jee'), 'clean after collapse');
        $this->assertSame(1, substr_count($fixed['solution'], '\\('));
        $this->assertSame(1, substr_count($fixed['solution'], '\\)'));
        $this->assertStringContainsString('Least natural value of', $fixed['solution']);
        $this->assertStringNotContainsString('\\(p\\)', $fixed['solution']);
        $this->assertFalse(MockRichContent::hasKatexFragments($fixed['solution_html'] ?? ''));
        $this->assertSame('24', (string) $fixed['answer'], 'answer unchanged');
        $this->assertSame($fixed['solution'],
            $normalizer->normalizeRow($fixed)['solution'], 'idempotent');
    }

    /** Live leftovers: JEE practice Q61 solution red \mspace fragments,
     *  Q73 solution KaTeX parse error (stray #) + \mspace. Validator
     *  must flag both shapes; normalize/repair must clear them,
     *  including stale *_html still carrying the fragments. */
    public function test_katex_mspace_and_hash_fragments_are_flagged_and_repaired(): void
    {
        $normalizer = app(MockQuestionNormalizer::class);
        $validator = app(MockQuestionValidator::class);
        $base = ['subject' => 'Mathematics', 'grade' => 12, 'chapter' => 'Calculus',
            'portion' => 'Practice', 'difficulty' => 'medium', 'kind' => 'numerical',
            'question' => 'Find the value.', 'answer' => '32'];

        // Q61 shape: \mspace inside display matrix solution + stale html.
        $q61 = $base + ['solution' => "(d)\n\n$$\\begin{matrix}\n & \\sum_{x = 0}^{\\infty}\\mspace{2mu}\\mspace{2mu} k(x + 1)3^{- x} = 1 \\\\\n & \\Rightarrow k = \\frac{4}{9}\n\\end{matrix}$$"];
        $q61['solution_html'] = htmlspecialchars($q61['solution'], ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('KaTeX-breaking fragments',
            implode(' ', $validator->errors($q61, 'jee')), 'Q61 flagged before');
        $fixed = $normalizer->normalizeRow($q61);
        $this->assertSame([], $validator->errors($fixed, 'jee'), 'Q61 clean after');
        $this->assertStringNotContainsString('\\mspace', $fixed['solution']);
        $this->assertStringNotContainsString('\\mspace', $fixed['solution_html'] ?? '');
        $this->assertStringContainsString('\\sum', $fixed['solution']);
        $this->assertSame('32', (string) $fixed['answer'], 'answer unchanged');

        // Q73 shape: \mspace + stray # inside display math.
        $q73 = $base + ['solution' => "(32)\n\n$$\\begin{matrix}\n & P = \\lim_{x \\rightarrow 0}\\mspace{2mu}\\left( \\frac{tanx}{x} \\right)^{\\frac{1}{x^{2}}} # (1) \\\\\n & \\Rightarrow P = e^{1/3}\n\\end{matrix}$$"];
        $this->assertStringContainsString('KaTeX-breaking fragments',
            implode(' ', $validator->errors($q73, 'jee')), 'Q73 flagged before');
        $fixed = $normalizer->normalizeRow($q73);
        $this->assertSame([], $validator->errors($fixed, 'jee'), 'Q73 clean after');
        $this->assertStringNotContainsString('\\mspace', $fixed['solution']);
        $this->assertStringContainsString('\\# (1)', $fixed['solution']);
        $this->assertFalse(MockRichContent::hasKatexFragments($fixed['solution']));
        // Idempotent.
        $this->assertSame($fixed['solution'],
            $normalizer->normalizeRow($fixed)['solution']);
    }

    public function test_collapsed_grid_table_renders_as_table(): void
    {
        $collapsed = 'Data: +----+------+ | t | P | +====+======+ | 10 | 160 | +----+------+ | 20 | 240 | +----+------+ Which is incorrect?';
        $built = MockRichContent::buildHtml(['question' => $collapsed]);
        $this->assertStringContainsString('<table>', $built['question_html']);
        $this->assertStringContainsString('<td>160</td>', $built['question_html']);
        $this->assertStringNotContainsString('+----+', $built['question_html']);
    }

    public function test_all_bundled_papers_are_validator_and_render_clean(): void
    {
        $parser = app(MockPdfImportParser::class);
        $normalizer = app(MockQuestionNormalizer::class);
        $validator = app(MockQuestionValidator::class);
        $sets = [];
        foreach (['gt09', 'gt10', 'gt11'] as $gt) {
            foreach (['jee', 'neet'] as $track) {
                $sets[] = [$track, resource_path("question-banks/$gt/$track-$gt.json")];
            }
        }
        foreach (['jee', 'neet'] as $track) {
            $sets[] = [$track, resource_path("question-banks/$track-class-12-original.json")];
        }
        foreach ($sets as [$track, $path]) {
            $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $parsed = $parser->fromRows($track, 12, $rows);
            $this->assertTrue($parsed['report']['publishable'], "$path not publishable");
            foreach ($parsed['questions'] as $row) {
                $row = $normalizer->normalizeRow($row);
                $label = basename($path).' Q'.($row['source_number'] ?? '?');
                $this->assertSame([], $validator->errors($row, $track), "$label validator errors");
                foreach (MockRichContent::FIELDS as $field) {
                    $plain = (string) ($row[$field] ?? '');
                    $html = (string) ($row[$field.'_html'] ?? '');
                    $rendered = $html !== '' ? html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8') : $plain;
                    $this->assertStringNotContainsString('$', $rendered, "$label $field dollar leftover");
                    $this->assertFalse(MockRichContent::hasKatexFragments($plain), "$label $field KaTeX fragments in text");
                    $this->assertFalse(MockRichContent::hasKatexFragments($html), "$label $field KaTeX fragments in html");
                    $this->assertDoesNotMatchRegularExpression('/\[\[(?:IMAGE|image|table):/', $rendered, "$label $field placeholder leak");
                    if (preg_match('/\+[-=]{3,}\+/', $plain)) {
                        $this->assertStringContainsString('<table', $html, "$label $field raw grid table");
                    }
                }
            }
        }
    }

    /** Every figure referenced by a bundled GT paper must exist as a
     *  valid bundled media file and render as <img>; GT-11 shipped 18
     *  referenced figures that were never copied (broken-image error
     *  in faculty preview). No orphan media either. */
    public function test_all_bundled_gt_figures_exist_and_render(): void
    {
        $parser = app(MockPdfImportParser::class);
        $normalizer = app(MockQuestionNormalizer::class);
        foreach (['gt09', 'gt10', 'gt11'] as $gt) {
            foreach (['jee', 'neet'] as $track) {
                $path = resource_path("question-banks/$gt/$track-$gt.json");
                $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
                $parsed = $parser->fromRows($track, 12, $rows);
                $referenced = [];
                foreach ($parsed['questions'] as $row) {
                    $row = $normalizer->normalizeRow($row);
                    foreach (MockRichContent::FIELDS as $field) {
                        $html = (string) ($row[$field.'_html'] ?? '');
                        if (preg_match_all('#<img[^>]+src="/mock-assets/'.$gt.'/'.$track.'/([A-Za-z0-9_.-]+)(?:\?v=\d+)?"#', $html, $m)) {
                            foreach ($m[1] as $file) {
                                $referenced[$file] = true;
                                $full = resource_path("question-banks/$gt/media/$track/$file");
                                $this->assertFileExists($full, "$gt $track Q".($row['source_number'] ?? '?')." $field figure $file");
                                $this->assertGreaterThan(0, filesize($full), "$file empty");
                                $valid = str_ends_with(strtolower($file), '.svg')
                                    ? str_contains((string) file_get_contents($full), '<svg')
                                    : @getimagesize($full) !== false;
                                $this->assertTrue($valid, "$file not a valid image");
                            }
                        }
                        $this->assertDoesNotMatchRegularExpression('/\[\[(?:IMAGE|image):/', $html,
                            "$gt $track Q".($row['source_number'] ?? '?')." $field figure placeholder leak");
                    }
                }
                $onDisk = array_values(array_diff(scandir(resource_path("question-banks/$gt/media/$track")) ?: [], ['.', '..']));
                sort($onDisk);
                $refs = array_keys($referenced);
                sort($refs);
                $this->assertSame($refs, $onDisk, "$gt $track bundled media must match referenced figures exactly");
            }
        }
    }

    /** Live-like rows: newlines collapsed by import finalizeRow and
     *  stale *_html holding the raw ASCII grid (GT-10 JEE Q49 solution,
     *  NEET Q140 grid-split options + literal $$, NEET Q49 match figure
     *  with blank LIST-II). Normalizer/renderer must repair display;
     *  the repair command syncs flagged GT rows from bundled papers. */
    public function test_live_collapsed_stale_html_rows_are_repaired(): void
    {
        $normalizer = app(MockQuestionNormalizer::class);
        $validator = app(MockQuestionValidator::class);
        $collapse = fn (string $v) => trim(preg_replace('/\s+/', ' ', $v) ?? '');

        // JEE GT-10 Q49: collapsed grid solution + stale raw-grid html.
        $jee49 = collect(app(\App\Services\MockGtPaperPublisher::class)->rows('jee', 'gt10'))
            ->firstWhere('source_number', 49);
        $live = $jee49;
        $live['solution'] = $collapse((string) $jee49['solution']);
        $live['solution_html'] = htmlspecialchars($live['solution'], ENT_QUOTES, 'UTF-8');
        $this->assertNotSame([], $validator->errors($live, 'jee'), 'live JEE Q49 flagged before');
        $fixed = $normalizer->normalizeRow($live);
        $this->assertStringContainsString('<table>', $fixed['solution_html']);
        $this->assertStringContainsString('<td>425</td>', $fixed['solution_html']);
        $this->assertStringNotContainsString('+---', $fixed['solution_html']);
        // The figure exists nowhere in this live row (plain placeholder,
        // escaped-placeholder html), so normalize alone honestly flags
        // the literal placeholder; the repair sync below restores it.
        $this->assertStringContainsString('literal [Image]/[Table] placeholder',
            implode(' ', $validator->errors($fixed, 'jee')), 'JEE Q49 figure flagged for sync');

        // NEET GT-10 Q49: degraded match table, figure left, LIST-II blank.
        $neet49 = collect(app(\App\Services\MockGtPaperPublisher::class)->rows('neet', 'gt10'))
            ->firstWhere('source_number', 49);
        $live = $neet49;
        $img = '/mock-assets/gt10/neet/question-paper-887afb1532054f6b5d23630d96b6a3055843dbfa.png';
        $live['question'] = "Match List-I with List-II.\n| List-I | List-II |\n|---|---|\n| [Image] |  |\n"
            .'Choose the correct answer from the options given below:';
        $live['question_html'] = 'Match List-I with List-II.<table class="match-table"><thead><tr>'
            .'<th>List-I</th><th>List-II</th></tr></thead><tbody><tr><td><img src="'.$img.'"></td>'
            .'<td></td></tr></tbody></table>Choose the correct answer from the options given below:';
        $this->assertNotSame([], $validator->errors($live, 'neet'), 'live NEET Q49 flagged before');
        $fixed = $normalizer->normalizeRow($live);
        $this->assertStringContainsString('colspan="2"', $fixed['question_html']);
        $this->assertStringContainsString($img, $fixed['question_html']);
        $this->assertSame([], $validator->errors($fixed, 'neet'), 'NEET Q49 clean after');

        // NEET GT-10 Q140 live shape: options split across a grid table.
        $live140 = [
            'subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT 10',
            'portion' => 'Question 140', 'difficulty' => 'medium', 'kind' => 'mcq',
            'source_number' => 140, 'answer' => 'D',
            'question' => 'Choose the correct pairing of function of given structure. '
                .'+---------+------------------+----+-----------------+ | $$',
            'option_a' => '$$ | ------------- | \\- | ----------- | | | Choanocytes | | Secretion | '
                .'| | in | | of | | | sponges | | spicules | +=========+==================+====+=================+ | $$',
            'option_b' => '$$ | -------------- | \\- | Locomotion only | | | Chindoblasts | | | '
                .'| | in | | | | | sea anemone | | | +---------+------------------+----+-----------------+ | $$',
            'option_c' => '$$',
            'option_d' => '| Radula in Pila | \\- | Feeding | +---------+------------------+----+-----------------+',
            'solution' => '(d) Choanocytes help in movement of water in canal system of sponges.',
        ];
        $this->assertGreaterThanOrEqual(3, count($validator->errors($live140, 'neet')));

        // Repair command: bank + mocks (incl. Simplify JEE title variant),
        // dry-run writes nothing, real run syncs, second run is a no-op,
        // answers/attempts untouched, normalization errors identified.
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-repair', 'type' => 'academy']);
        $jeeLive = $jee49;
        $jeeLive['solution'] = $collapse((string) $jee49['solution']);
        $jeeLive['solution_html'] = htmlspecialchars($jeeLive['solution'], ENT_QUOTES, 'UTF-8');
        $neetLive49 = $live;
        $flagged = $live140;
        $flagged['_normalization_error'] = 'Match-the-following options are broken/incomplete mappings; faculty must restore.';
        foreach ([['jee_mocks', 'JEE GT 10', [$jeeLive]], ['jee_mocks', 'JEE GT-10 — Simplify JEE', [$jeeLive]],
                  ['neet_mocks', 'NEET GT 10', [$neetLive49, $flagged]]] as [$table, $title, $questions]) {
            DB::table($table)->insert(['tenant_id' => $tenant->id, 'title' => $title, 'grade' => 12,
                'questions' => json_encode($questions), 'candidates' => '[]', 'seed' => 'seed-'.$title,
                'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('neet_questions')->insert(['tenant_id' => $tenant->id, 'grade' => 12,
            'subject' => 'Biology', 'kind' => 'mcq', 'chapter' => 'GT 10', 'portion' => 'Question 140',
            'difficulty' => 'medium', 'fingerprint' => str_repeat('a', 64),
            'content' => json_encode($live140), 'created_at' => now(), 'updated_at' => now()]);

        $repair = app(MockQuestionFormattingRepair::class);
        $dry = $repair->run($tenant->id, true);
        $this->assertNotEmpty($dry['normalization_errors'], 'normalization errors identified by question');
        $this->assertStringContainsString('Q140', implode(' ', $dry['normalization_errors']));
        $before = DB::table('neet_mocks')->value('questions');
        $this->assertSame(0, Artisan::call('mock:repair-question-formatting',
            ['tenant' => 'school-repair', '--dry-run' => true]));
        $this->assertSame($before, DB::table('neet_mocks')->value('questions'), 'dry run writes nothing');

        $this->assertSame(0, Artisan::call('mock:repair-question-formatting', ['tenant' => 'school-repair']));
        foreach (DB::table('jee_mocks')->get() as $mock) {
            $row = json_decode($mock->questions, true)[0];
            $this->assertSame([], $validator->errors($row, 'jee'), $mock->title.' Q49 clean');
            $this->assertStringContainsString('<table>', $row['solution_html']);
            $this->assertStringContainsString('<img', $row['solution_html'], 'Q49 figure restored by sync');
            $this->assertStringNotContainsString('[Image]', $row['solution_html']);
            $this->assertSame('4', (string) $row['answer'], 'answer unchanged');
        }
        $neetRows = json_decode(DB::table('neet_mocks')->value('questions'), true);
        $this->assertSame([], $validator->errors($neetRows[0], 'neet'), 'NEET Q49 clean');
        $this->assertSame([], $validator->errors($neetRows[1], 'neet'), 'NEET Q140 clean after bundled sync');
        $this->assertSame('Choanocytes in sponges - Secretion of spicules', $neetRows[1]['option_a']);
        $this->assertSame('Flame cells in Planaria - Bioluminescence', $neetRows[1]['option_c']);
        $this->assertSame('D', $neetRows[1]['answer'], 'answer unchanged');
        $bank = json_decode(DB::table('neet_questions')->value('content'), true);
        $this->assertSame([], $validator->errors($bank, 'neet'), 'bank Q140 clean');

        // Idempotent: second run changes nothing.
        $snapshot = DB::table('neet_mocks')->value('questions')
            .DB::table('jee_mocks')->orderBy('id')->pluck('questions')->implode('');
        $second = $repair->run($tenant->id);
        $this->assertSame(0, $second['tracks']['jee']['synced'] + $second['tracks']['neet']['synced']);
        $this->assertSame($snapshot, DB::table('neet_mocks')->value('questions')
            .DB::table('jee_mocks')->orderBy('id')->pluck('questions')->implode(''));
    }

    /** Last live leftovers after the first repair run: NEET Q49 figure
     *  in LIST-I with an empty-<br> LIST-II cell, JEE practice Q51/Q61
     *  solution figure missing from rendered content + Q73 unbalanced
     *  \\( \\), NEET Q69 truncated mapping options (bank + mock), and
     *  JEE Q49 literal "[Image]" after the solution table. Re-running
     *  the repair command must clear every one, answers unchanged. */
    public function test_repair_clears_last_live_leftovers(): void
    {
        $normalizer = app(MockQuestionNormalizer::class);
        $validator = app(MockQuestionValidator::class);
        $publisher = app(\App\Services\MockGtPaperPublisher::class);
        $bundled = fn (string $track, int $n) => $normalizer->normalizeRow(
            collect($publisher->rows($track, 'gt10'))->firstWhere('source_number', $n));

        // NEET Q49: markdown stem + figure in LIST-I, LIST-II = <br>.
        $neet49 = $bundled('neet', 49);
        $img = '/mock-assets/gt10/neet/question-paper-887afb1532054f6b5d23630d96b6a3055843dbfa.png';
        $neet49['question'] = "Match List-I with List-II.\n| List-I | List-II |\n|---|---|\n| [Image] |  |\n"
            .'Choose the correct answer from the options given below:';
        $neet49['question_html'] = 'Match List-I with List-II.<table class="match-table"><thead><tr>'
            .'<th>List-I</th><th>List-II</th></tr></thead><tbody><tr><td><img src="'.$img.'"></td>'
            .'<td><br></td></tr></tbody></table>Choose the correct answer from the options given below:';
        $this->assertNotSame([], $validator->errors($neet49, 'neet'), 'NEET Q49 flagged before');

        // NEET Q69: truncated mapping options + normalization error.
        $neet69 = $bundled('neet', 69);
        foreach (['a', 'b', 'c', 'd'] as $l) {
            $neet69['option_'.$l] = preg_replace('/\A[A-D]-/', '-', $neet69['option_'.$l]);
        }
        $neet69['_normalization_error'] = 'Match-the-following options are broken/incomplete mappings; faculty must restore the full mapping options from the source.';
        $this->assertNotSame([], $validator->errors($neet69, 'neet'), 'NEET Q69 flagged before');
        $neet69Bank = $neet69;
        unset($neet69Bank['source_number']); // portion "Question 69" identifies it
        $neet69Bank['answer'] = 'B'; // differs from bundled A: options-only restore, answer kept

        // JEE practice (no GT in title/chapter): Q51 figure html missing,
        // Q61 stale html without figure, Q73 unbalanced \\( inside \\[ \\] .
        $practice = [];
        foreach ([51, 61, 73] as $n) {
            $row = $bundled('jee', $n);
            $row['chapter'] = 'Calculus';
            $practice[$n] = $row;
        }
        unset($practice[51]['solution_html']);
        $practice[61]['solution_html'] = '$$ stale $$ '.strip_tags($practice[61]['solution']);
        $practice[73]['solution'] = '\\[\\(P = e^{1/3}\\]';
        unset($practice[73]['solution_html']);
        foreach ([51, 61] as $n) {
            $this->assertNotSame([], $validator->errors($practice[$n], 'jee'), "practice Q$n flagged before");
        }

        // JEE Q49: literal "[Image]" placeholder after the solution table.
        $jee49 = $bundled('jee', 49);
        $jee49['solution_html'] .= ' [Image]';
        $this->assertNotSame([], $validator->errors($jee49, 'jee'), 'JEE Q49 flagged before');

        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-leftovers', 'type' => 'academy']);
        foreach ([['neet_mocks', 'NEET GT 10', [$neet49, $neet69]],
                  ['jee_mocks', 'Class 12 JEE practice', array_values($practice)],
                  ['jee_mocks', 'JEE GT 10', [$jee49]]] as [$table, $title, $questions]) {
            DB::table($table)->insert(['tenant_id' => $tenant->id, 'title' => $title, 'grade' => 12,
                'questions' => json_encode($questions), 'candidates' => '[]', 'seed' => 'seed-'.$title,
                'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('neet_questions')->insert(['tenant_id' => $tenant->id, 'grade' => 12,
            'subject' => $neet69Bank['subject'], 'kind' => 'mcq', 'chapter' => 'GT 10',
            'portion' => 'Question 69', 'difficulty' => 'medium', 'fingerprint' => str_repeat('b', 64),
            'content' => json_encode($neet69Bank), 'created_at' => now(), 'updated_at' => now()]);

        $repair = app(MockQuestionFormattingRepair::class);
        $this->assertSame(0, Artisan::call('mock:repair-question-formatting', ['tenant' => 'school-leftovers']));

        $neetRows = json_decode(DB::table('neet_mocks')->value('questions'), true);
        $this->assertSame([], $validator->errors($neetRows[0], 'neet'), 'NEET Q49 clean');
        $this->assertStringContainsString('colspan="2"', $neetRows[0]['question_html']);
        $this->assertSame([], $validator->errors($neetRows[1], 'neet'), 'NEET Q69 clean');
        $this->assertSame('A-(iii), B-(iv), C-(ii), D-(i)', $neetRows[1]['option_a']);
        $this->assertSame('A', $neetRows[1]['answer'], 'NEET Q69 answer unchanged');
        $this->assertArrayNotHasKey('_normalization_error', $neetRows[1]);

        $bank = json_decode(DB::table('neet_questions')->value('content'), true);
        $this->assertSame([], $validator->errors($bank, 'neet'), 'bank Q69 clean');
        $this->assertSame('A-(iii), B-(iv), C-(ii), D-(i)', $bank['option_a']);
        $this->assertSame('B', $bank['answer'], 'bank Q69 live answer kept');

        $jeeMocks = DB::table('jee_mocks')->orderBy('id')->get();
        $practiceRows = json_decode($jeeMocks[0]->questions, true);
        foreach ($practiceRows as $i => $row) {
            $this->assertSame([], $validator->errors($row, 'jee'), 'practice row '.($i + 1).' clean');
            $this->assertStringNotContainsString('[Image]', $row['solution_html'] ?? '');
        }
        $this->assertStringContainsString('<img', $practiceRows[0]['solution_html'], 'Q51 figure restored');
        $this->assertStringContainsString('<img', $practiceRows[1]['solution_html'], 'Q61 figure restored');
        $this->assertSame(substr_count($practiceRows[2]['solution'], '\\('),
            substr_count($practiceRows[2]['solution'], '\\)'), 'Q73 delimiters balanced');

        $jee49Row = json_decode($jeeMocks[1]->questions, true)[0];
        $this->assertSame([], $validator->errors($jee49Row, 'jee'), 'JEE Q49 clean');
        $this->assertStringNotContainsString('[Image]', $jee49Row['solution_html']);
        $this->assertStringContainsString('<table>', $jee49Row['solution_html']);
        $this->assertStringContainsString('<img', $jee49Row['solution_html']);
        $this->assertSame('4', (string) $jee49Row['answer'], 'JEE Q49 answer unchanged');

        // Idempotent: second run syncs nothing and changes nothing.
        $snapshot = DB::table('neet_mocks')->value('questions')
            .DB::table('jee_mocks')->orderBy('id')->pluck('questions')->implode('')
            .DB::table('neet_questions')->value('content');
        $second = $repair->run($tenant->id);
        $this->assertSame(0, $second['tracks']['jee']['synced'] + $second['tracks']['neet']['synced']);
        $this->assertSame([], $second['tracks']['jee']['still_flagged']);
        $this->assertSame([], $second['tracks']['neet']['still_flagged']);
        $this->assertSame($snapshot, DB::table('neet_mocks')->value('questions')
            .DB::table('jee_mocks')->orderBy('id')->pluck('questions')->implode('')
            .DB::table('neet_questions')->value('content'));
    }

    /** GT-11 console broken figure (Muthu screenshot, JEE Q4 as Q05 in
     *  set order): file restored + editor displayed it, but his browser
     *  held the cached 404. Every GT-11 console figure URL must be
     *  versioned (fresh fetch) and resolve through the asset route;
     *  stale unversioned stored html must rebuild to versioned URLs;
     *  missing-figure 404s must be no-store. */
    public function test_gt11_console_figure_urls_are_versioned_and_resolve(): void
    {
        $normalizer = app(MockQuestionNormalizer::class);
        foreach (['jee' => \App\Services\JeeMockPaper::class,
                  'neet' => \App\Services\NeetMockPaper::class] as $track => $paperClass) {
            $rows = json_decode(file_get_contents(
                resource_path('question-banks/gt11/'.$track.'-gt11.json')), true);
            $rows = array_map(fn ($row) => $normalizer->normalizeRow($row), $rows);
            $console = app($paperClass)->forSet($rows, 'B', 'seed');
            $srcs = [];
            foreach ($console as $row) {
                foreach (MockRichContent::FIELDS as $field) {
                    if (preg_match_all('/<img[^>]+src="([^"]+)"/',
                        (string) ($row[$field.'_html'] ?? ''), $m)) {
                        array_push($srcs, ...$m[1]);
                    }
                }
                foreach ($row['options_html'] ?? [] as $html) {
                    if (preg_match_all('/<img[^>]+src="([^"]+)"/', (string) $html, $m)) {
                        array_push($srcs, ...$m[1]);
                    }
                }
            }
            $this->assertNotEmpty($srcs, $track.' GT-11 console figures present');
            foreach (array_unique($srcs) as $src) {
                $this->assertStringEndsWith('?v='.MockRichContent::ASSET_VERSION, $src,
                    $track.' console figure URL versioned: '.$src);
                $this->get($src)->assertOk();
            }
        }
        // Stale live html with unversioned URL rebuilds versioned.
        $stale = ['subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT 11',
            'portion' => 'Question 4', 'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => 'Fields as shown. [Image]',
            'question_html' => 'Fields as shown. <img src="/mock-assets/gt11/jee/question-paper-46d6130310b8a04ef4eabc2d8f7c7bed127f4ed7.png" alt="Question figure">',
            'option_a' => '1', 'option_b' => '2', 'option_c' => '3', 'option_d' => '4',
            'answer' => 'A', 'solution' => 'Done.'];
        $fixed = $normalizer->normalizeRow($stale);
        $this->assertStringContainsString(
            '/mock-assets/gt11/jee/question-paper-46d6130310b8a04ef4eabc2d8f7c7bed127f4ed7.png?v='.MockRichContent::ASSET_VERSION,
            $fixed['question_html']);
        // Missing figure: 404 must not be cacheable.
        $this->get('/mock-assets/gt11/jee/no-such-figure.png')
            ->assertNotFound()->assertHeaderContains('Cache-Control', 'no-store');
    }

    /** Stray pipes (NEET GT-11 Q101 "| | |" before match table),
     *  Assertion/Reason + statement lists each on a new line. */
    public function test_pipe_artifacts_and_statement_line_breaks(): void
    {
        $clean = fn ($v) => MockRichContent::cleanDisplayArtifacts($v);
        // Pipe groups stripped; math/parallel/absolute/set-builder kept.
        $this->assertSame('codes given below:', $clean('codes given below: | | |'));
        $this->assertSame('AB || CD and |x| and |a| |b|cos and {x | x > 0}',
            $clean('AB || CD and |x| and |a| |b|cos and {x | x > 0}'));
        $this->assertSame('end', $clean('end |'));
        $this->assertTrue(MockRichContent::hasPipeArtifacts('below: | | |'));
        $this->assertFalse(MockRichContent::hasPipeArtifacts('| Column-I | Column-II |'));
        // Assertion/Reason new lines; intro + fixed options untouched.
        $ar = $clean('Given below are two statements: one is labelled as Assertion (A) and the other is labelled as Reason (R). Assertion (A) : Choke coil is a coil. Reason (R): Time period decreases.');
        $this->assertStringContainsString("labelled as Assertion (A) and the other is labelled as Reason (R).\nAssertion (A) : Choke coil", $ar);
        $this->assertStringContainsString("\nReason (R): Time period", $ar);
        $fixed = 'Both Assertion (A) and Reason (R) are true, and Reason (R) is the correct explanation of Assertion (A).';
        $this->assertSame($fixed, $clean($fixed));
        // Statement series I-V, 1-5, (A)-(D); mentions/mappings inline.
        $this->assertSame("Read statements\n(I) One here\n(II) Two here\n(III) Three here",
            $clean('Read statements (I) One here (II) Two here (III) Three here'));
        $this->assertSame("Statements:\n1. First here\n2. Second here\n3. Third here",
            $clean('Statements: 1. First here 2. Second here 3. Third here'));
        $this->assertStringContainsString("\n(B) Mass is force.", $clean('Choose. (A) Weight is matter. (B) Mass is force.'));
        $this->assertSame('Options (A) and (B) are correct', $clean('Options (A) and (B) are correct'));
        $this->assertSame('(A) - (II), (B) - (I), (C) - (IV), (D) - (III)',
            $clean('(A) - (II), (B) - (I), (C) - (IV), (D) - (III)'));
        $this->assertTrue(MockRichContent::hasInlineStatementLabels('x. Assertion (A) : y. Reason (R): z.'));
        // Collapsed NEET GT-11 Q101: no pipes, complete 4-row table.
        $rows = json_decode(file_get_contents(resource_path('question-banks/gt11/neet-gt11.json')), true);
        $q101 = collect($rows)->firstWhere('source_number', 101);
        $out = app(MockQuestionNormalizer::class)->normalizeRow(
            array_merge($q101, ['question' => preg_replace('/\s+/', ' ', $q101['question'])]));
        $this->assertStringNotContainsString('| |', $out['question']);
        $this->assertStringNotContainsString('| |', $out['question_html']);
        $this->assertSame(4, substr_count($out['question_html'], '<tr><td>'));
        $this->assertSame([], app(MockQuestionValidator::class)->errors($out, 'neet'));
        // Collapsed markdown match with outro keeps the D row.
        $q4 = collect($rows)->firstWhere('source_number', 4);
        $out4 = app(MockQuestionNormalizer::class)->normalizeRow(
            array_merge($q4, ['question' => preg_replace('/\s+/', ' ', $q4['question'])]));
        $this->assertStringContainsString('Metal detector', $out4['question_html']);
        $this->assertSame([], app(MockQuestionValidator::class)->errors($out4, 'neet'));
    }
}
