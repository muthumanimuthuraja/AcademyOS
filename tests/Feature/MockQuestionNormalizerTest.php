<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Services\MockQuestionNormalizer;
use App\Services\MockQuestionValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MockQuestionNormalizerTest extends TestCase
{
    use RefreshDatabase;

    private function arRow(array $options, string $answer): array
    {
        return ['subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => 'Assertion (A): X happens. Reason (R): Y causes X.',
            'option_a' => $options[0], 'option_b' => $options[1],
            'option_c' => $options[2], 'option_d' => $options[3],
            'answer' => $answer, 'solution' => '('.strtolower($answer).') Because Y.'];
    }

    public function test_assertion_reason_fixed_options_and_answer_remapped_by_meaning(): void
    {
        $n = app(MockQuestionNormalizer::class);
        // Old order C/D/A/B meanings; correct old D = both true, not explanation => B.
        $row = $n->normalizeRow($this->arRow([
            'Assertion (A) is true, but Reason (R) is false.',
            'Assertion (A) is false, but Reason (R) is true.',
            'Both (A) and (R) are true and (R) is the correct explanation of (A).',
            'Both (A) and (R) are true but (R) is not a correct explanation of (A).',
        ], 'D'));
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['a'], $row['option_a']);
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['d'], $row['option_d']);
        $this->assertSame('B', $row['answer']);
        $this->assertStringStartsWith('(b)', $row['solution']);
        // Idempotent.
        $this->assertSame($row, $n->normalizeRow($row));
    }

    public function test_assertion_correct_incorrect_variants_and_both_incorrect(): void
    {
        $n = app(MockQuestionNormalizer::class);
        // GT10 NEET Q178 style: C assertion correct/reason incorrect, D both incorrect.
        $row = $n->normalizeRow($this->arRow([
            'Both Assertion and Reason are true and Reason is the correct explanation of Assertion.',
            'Both Assertion and Reason are true but Reason is not the correct explanation of Assertion.',
            'Assertion is correct but Reason is incorrect.',
            'Both Assertion and Reason are incorrect.',
        ], 'C'));
        $this->assertSame('C', $row['answer']);
        $this->assertArrayNotHasKey('_normalization_error', $row);
        // Correct option = both incorrect: unmappable, flagged, answer letter kept.
        $bad = $n->normalizeRow($this->arRow([
            'Both (A) and (R) are true and (R) is the correct explanation of (A).',
            'Both (A) and (R) are true but (R) is not the correct explanation of (A).',
            'Assertion is correct but Reason is incorrect.',
            'Both Assertion and Reason are incorrect.',
        ], 'D'));
        $this->assertSame('D', $bad['answer']);
        $this->assertArrayHasKey('_normalization_error', $bad);
    }

    public function test_truncated_assertion_options_resolved_by_elimination(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $row = $n->normalizeRow($this->arRow([
            '.',
            '(A) is true but (R) is false.',
            '(A) is false but (R) is true.',
            'Both (A) and (R) are true and (R) is the correct explanation of $(A)$.',
        ], 'A'));
        // '.' is the missing B meaning by elimination.
        $this->assertSame('B', $row['answer']);
        $row2 = $n->normalizeRow($this->arRow([
            'Both (A) and (R) are true but (R) is not the correct explanation of (A).',
            'and (R) are true but (R) is not the correct explanation of (A).',
            '(A) is true but (R) is false.',
            '(A) is false but (R) is true.',
        ], 'B'));
        $this->assertSame('B', $row2['answer']);
    }

    public function test_match_options_repaired_from_stem_and_normalized(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $row = ['subject' => 'Chemistry', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => "Match List-I with List-II.\n| List-I | List-II |\n| (A) x | (I) 1 |\n| (B) y | (II) 2 |\n"
                .'Choose: (a) (A)-(II), (B)-(I) (b) (A)-(I), (B)-(II) (c) (A)-(I), (B)-(I) (d) (A)-(II), (B)-(II)',
            'option_a' => '-(II),', 'option_b' => '-(I),', 'option_c' => '-(I),', 'option_d' => '-(II)',
            'answer' => 'B', 'solution' => '(b) mapping'];
        $out = $n->normalizeRow($row);
        $this->assertSame('(A)-(II), (B)-(I)', $out['option_a']);
        $this->assertSame('(A)-(I), (B)-(II)', $out['option_b']);
        $this->assertStringStartsWith('Match List-I with List-II.', $out['question']);
        $this->assertStringNotContainsString('(a) (A)-', $out['question']);
        $this->assertSame($out, $n->normalizeRow($out));
    }

    public function test_validator_flags_non_fixed_ar_and_broken_match(): void
    {
        $v = app(MockQuestionValidator::class);
        $ar = $this->arRow(['Both true.', 'Both true but not explanation.', 'A true R false.', 'A false R true.'], 'A');
        $this->assertNotEmpty(array_filter($v->errors($ar, 'neet'),
            fn ($e) => str_contains($e, 'fixed A/B/C/D')));
        $match = ['subject' => 'Chemistry', 'kind' => 'mcq', 'question' => 'Match List-I with List-II.',
            'option_a' => '-(III),', 'option_b' => 'x', 'option_c' => 'y', 'option_d' => 'z',
            'answer' => 'A', 'solution' => '(a) x'];
        $errors = implode(' ', $v->errors($match, 'jee'));
        $this->assertStringContainsString('broken/incomplete mapping', $errors);
        $this->assertStringContainsString('two-column table', $errors);
    }

    public function test_normalize_command_is_idempotent_and_keeps_attempts(): void
    {
        $tenant = Tenant::create(['name' => 'Fixture', 'slug' => 'fixture', 'type' => 'academy']);
        $row = $this->arRow([
            'Assertion (A) is true, but Reason (R) is false.',
            'Both (A) and (R) are true and (R) is the correct explanation of (A).',
            'Assertion (A) is false, but Reason (R) is true.',
            'Both (A) and (R) are true but (R) is not a correct explanation of (A).',
        ], 'B'); // meaning A after normalization
        DB::table('neet_questions')->insert(['tenant_id' => $tenant->id, 'grade' => 12,
            'subject' => 'Biology', 'kind' => 'mcq', 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'fingerprint' => 'x',
            'content' => json_encode($row), 'created_at' => now(), 'updated_at' => now()]);
        $mock = DB::table('neet_mocks')->insertGetId(['tenant_id' => $tenant->id, 'title' => 'NEET GT 10',
            'grade' => 12, 'seed' => 's', 'questions' => json_encode([$row]),
            'candidates' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('mock_pdf_imports')->insert(['tenant_id' => $tenant->id, 'track' => 'neet',
            'grade' => 12, 'title' => 'Import', 'questions' => json_encode([$row]),
            'report' => '{}', 'source_files' => '{}', 'status' => 'preview',
            'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(0, Artisan::call('mock:normalize-questions', ['tenant' => 'fixture', '--dry-run' => true]));
        $this->assertSame('B', json_decode(DB::table('neet_mocks')->find($mock)->questions, true)[0]['answer']);
        $this->assertSame(0, Artisan::call('mock:normalize-questions', ['tenant' => 'fixture']));
        $after = json_decode(DB::table('neet_mocks')->find($mock)->questions, true)[0];
        $this->assertSame('A', $after['answer']);
        $this->assertSame(MockQuestionNormalizer::ASSERTION_REASON_OPTIONS['a'], $after['option_a']);
        $bank = json_decode(DB::table('neet_questions')->first()->content, true);
        $this->assertSame('A', $bank['answer']);
        // Second run changes nothing.
        $this->assertSame(0, Artisan::call('mock:normalize-questions', ['tenant' => 'fixture']));
        $this->assertSame($after, json_decode(DB::table('neet_mocks')->find($mock)->questions, true)[0]);
    }

    public function test_match_grid_table_becomes_two_column_boxes_options_unchanged(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $options = ['A-(q); B-(r); C-(s); D-(p)', '$A - (q);B - (s):C - (r);D - (p)$',
            'A-(s); B-(r); C-(q); D-(p)', 'A-(s); B-(p): C-(r); D-(q)'];
        $row = ['subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => "Match Column-I with Column-II.\n"
                ."+------------+---------------+-----------+-----------+\n"
                ."| A. | Aspergillus | p. | Lactic |\n| | niger | | acid |\n"
                ."+------------+---------------+-----------+-----------+\n"
                ."| B. | Acetobacter | q. | Butyric |\n| | aceti | | acid |\n"
                ."+------------+---------------+-----------+-----------+\n"
                ."| C. | Clostridium | r. | Acetic |\n| | butylicum | | acid |\n"
                ."+------------+---------------+-----------+-----------+\n"
                ."| D. | Lactobacillus | s. | Citric |\n| | | | acid |\n"
                ."+------------+---------------+-----------+-----------+\n",
            'option_a' => $options[0], 'option_b' => $options[1],
            'option_c' => $options[2], 'option_d' => $options[3],
            'answer' => 'A', 'solution' => '(a) mapping'];
        $out = $n->normalizeRow($row);
        // Options exactly as given, answer not remapped.
        $this->assertSame($options, [$out['option_a'], $out['option_b'], $out['option_c'], $out['option_d']]);
        $this->assertSame('A', $out['answer']);
        $this->assertStringContainsString("| Column-I | Column-II |\n|---|---|", $out['question']);
        $this->assertStringContainsString('| (A) Aspergillus niger | (p) Lactic acid |', $out['question']);
        $this->assertStringContainsString('<table class="match-table"><thead><tr><th>Column-I</th><th>Column-II</th></tr></thead>',
            $out['question_html']);
        $this->assertStringContainsString('<td>(D) Lactobacillus</td><td>(s) Citric acid</td>', $out['question_html']);
        $this->assertSame($out, $n->normalizeRow($out));
        $errors = app(MockQuestionValidator::class)->errors($out, 'neet');
        $this->assertEmpty(array_filter($errors, fn ($e) => str_contains($e, 'two-column')));
    }

    public function test_match_simple_table_and_image_only(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $row = ['subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT', 'portion' => 'Q',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => "Match the following and choose the correct option\n"
                ." ------- ----------------- --------- -----------------\n"
                ." A Psilopsida i Selaginella\n\n B Lycopsida ii Equisetum\n\n"
                ." C Sphenopsida iii Psilotum\n\n D Pteropsida iv Adiantum\n"
                ." ------- ----------------- --------- -----------------",
            'option_a' => '(A-iii), (B-i), (C-ii), (D-iv)', 'option_b' => '(A-iv), (B-i), (C-ii), (D-iii)',
            'option_c' => '(A-i), (B-iii), (C-ii), (D-iv)', 'option_d' => '(A-iii), (B-ii), (C-i), (D-iv)',
            'answer' => 'A', 'solution' => '(a) mapping'];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('| List-I | List-II |', $out['question']);
        $this->assertStringContainsString('| (A) Psilopsida | (I) Selaginella |', $out['question']);
        $this->assertSame('(A-iii), (B-i), (C-ii), (D-iv)', $out['option_a']);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertSame($out, $n->normalizeRow($out));

        $image = $row;
        $image['question'] = "Match List-I with List-II.\n\n"
            .'[[IMAGE:pandoc/Question_Paper_-_NEET_GT_10-media/abc123.png]]'
            ."\nChoose the correct answer from the options given below:";
        $out = $n->normalizeRow($image);
        $this->assertStringContainsString('[Image]', $out['question']);
        $this->assertStringContainsString('<th>List-I</th><th>List-II</th>', $out['question_html']);
        $this->assertStringContainsString('/mock-assets/gt10/neet/question-paper-abc123.png', $out['question_html']);
        $this->assertSame('(A-iii), (B-i), (C-ii), (D-iv)', $out['option_a']);
        $this->assertSame($out, $n->normalizeRow($out));
        $errors = app(MockQuestionValidator::class)->errors($out, 'neet');
        $this->assertEmpty(array_filter($errors, fn ($e) => str_contains($e, 'two-column')));
    }

    public function test_match_live_placeholder_stem_rebuilt_from_html_table(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $options = ['(A)-(III), (B)-(II), (C)-(I), (D)-(IV)', '(A)-(IV), (B)-(I), (C)-(II), (D)-(III)',
            '(A)-(II), (B)-(III), (C)-(I), (D)-(IV)', '(A)-(IV), (B)-(I), (C)-(III), (D)-(II)'];
        $row = ['subject' => 'Chemistry', 'grade' => 12, 'chapter' => 'GT 09', 'portion' => 'Q43',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => "Match List-I with List-II.\n[Table]\nChoose the correct answer from the options given below:",
            'question_html' => 'Match List-I with List-II.<br><table><thead><tr><th>List-I</th><th></th>'
                .'<th>List-II</th><th></th></tr></thead><tbody>'
                .'<tr><td>(A)</td><td>Amylose</td><td>(I)</td><td>\(\beta\)-C<sub>1</sub>-C<sub>4</sub>, plant</td></tr>'
                .'<tr><td>(B)</td><td>Cellulose</td><td>(II)</td><td>\(\alpha\)-C<sub>1</sub>-C<sub>4</sub>, animal</td></tr>'
                .'<tr><td>(C)</td><td>Glycogen</td><td>(III)</td><td><img src="/mock-assets/gt09/jee/question-paper-abc.png" alt="x"></td></tr>'
                .'<tr><td>(D)</td><td>Amylopectin</td><td>(IV)</td><td>\(\alpha\)-C<sub>1</sub>-C<sub>4</sub>, plant</td></tr>'
                .'</tbody></table>Choose the correct answer from the options given below:',
            'option_a' => $options[0], 'option_b' => $options[1],
            'option_c' => $options[2], 'option_d' => $options[3],
            'answer' => 'B', 'solution' => '(b) mapping',
            '_normalization_error' => 'Match-the-following table could not be parsed; faculty must check.'];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertStringContainsString('<th>List-I</th><th>List-II</th>', $out['question_html']);
        $this->assertStringContainsString('| (A) Amylose |', $out['question']);
        $this->assertStringNotContainsString('[Table]', $out['question']);
        $this->assertStringContainsString('/mock-assets/gt09/jee/question-paper-abc.png', $out['question_html']);
        $this->assertSame($options, [$out['option_a'], $out['option_b'], $out['option_c'], $out['option_d']]);
        $this->assertSame('B', $out['answer']);
        $this->assertArrayNotHasKey('_normalization_error', $out);
        $this->assertSame($out, $n->normalizeRow($out));
        $errors = app(MockQuestionValidator::class)->errors($out, 'jee');
        $this->assertEmpty(array_filter($errors, fn ($e) => str_contains($e, 'two-column')));
    }

    public function test_match_live_ascii_grid_in_html_and_stale_html_rebuilt(): void
    {
        $n = app(MockQuestionNormalizer::class);
        $options = ['(A-iii), (B-i), (C-ii), (D-iv)', '(A-iv), (B-i), (C-ii), (D-iii)',
            '(A-i), (B-iii), (C-ii), (D-iv)', '(A-iii), (B-ii), (C-i), (D-iv)'];
        $row = ['subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT 09', 'portion' => 'Q91',
            'difficulty' => 'medium', 'kind' => 'mcq',
            'question' => "Match the following and choose the correct option\n[Table]",
            'question_html' => 'Match the following and choose the correct option<br>'
                .'------- ----------------- --------- -----------------<br>'
                .'A Psilopsida i Selaginella<br><br>B Lycopsida ii Equisetum<br><br>'
                .'C Sphenopsida iii Psilotum<br><br>D Pteropsida iv Adiantum<br>'
                .'------- ----------------- --------- -----------------',
            'option_a' => $options[0], 'option_b' => $options[1],
            'option_c' => $options[2], 'option_d' => $options[3],
            'answer' => 'A', 'solution' => '(a) mapping',
            '_normalization_error' => 'Match-the-following options are broken/incomplete mappings; faculty must restore.'];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertStringContainsString('| (A) Psilopsida | (I) Selaginella |', $out['question']);
        $this->assertSame($options, [$out['option_a'], $out['option_b'], $out['option_c'], $out['option_d']]);
        $this->assertSame('A', $out['answer']);
        $this->assertArrayNotHasKey('_normalization_error', $out);
        $this->assertSame($out, $n->normalizeRow($out));

        // Markdown stem already 2-column but stale ASCII html: rebuild html.
        $stale = $out;
        $stale['question_html'] = 'Match List-I with List-II.<br>A Psilopsida i Selaginella<br>B Lycopsida ii Equisetum';
        $fixed = $n->normalizeRow($stale);
        $this->assertStringContainsString('class="match-table"', $fixed['question_html']);
        $this->assertSame($out['question'], $fixed['question']);
        $this->assertSame($fixed, $n->normalizeRow($fixed));
    }

    public function test_match_live_collapsed_single_line_grid_q18_q33(): void
    {
        $n = app(MockQuestionNormalizer::class);
        // Exact live shape (GT09 JEE Q18): newlines collapsed to spaces,
        // broken fragment options, no embedded options in the stem.
        $row = ['subject' => 'Physics', 'grade' => 12, 'chapter' => 'GT 09', 'portion' => 'Question 18',
            'difficulty' => 'medium', 'kind' => 'mcq', 'source_number' => 18,
            'question' => 'Match List-I with List-II. +---------+------------------------+-----------+--------------------------------------------------------------------------------------+ | | List-I | | List-II | +:=======:+:======================:+:=========:+:====================================================================================:+ | (A) | Electric field | (I) | \[\mathbf{\sigma/}\mathbf{\varepsilon}_{\mathbf{0}}\] | | | inside (distance | | | | | \(\mathbf{r > 0}\) | | | | | from center) of a | | | | | uniformly charged | | | | | spherical shell with | | | | | surface charge | | | | | density | | | | | \(\mathbf{\sigma}\), | | | | | and radius | | | | | \(\mathbf{R}\). | | | +---------+------------------------+-----------+--------------------------------------------------------------------------------------+ | (B) | Electric field at | (II) | \[\mathbf{\sigma/2}\mathbf{\varepsilon}_{\mathbf{0}}\] | | | distance | | | | | \(\mathbf{r > 0}\) | | | | | from a uniformly | | | | | charged infinite plane | | | | | sheet with surface | | | | | charge density | | | | | \(\mathbf{\sigma}\). | | | +---------+------------------------+-----------+--------------------------------------------------------------------------------------+ | (C) | Electric field | (III) | 0 | | | outside (distance r\>0 | | | | | from center) of a | | | | | uniformly charged | | | | | spherical shell with | | | | | surface charge density | | | | | σ, and radius R | | | +---------+------------------------+-----------+--------------------------------------------------------------------------------------+ | (D) | Electric field | (IV) | \[\frac{\mathbf{\sigma}}{\mathbf{\varepsilon}_{\mathbf{0}}\mathbf{r}^{\mathbf{2}}}\] | | | between 2 | | | | | | | | | | Oppositely charged | | | | | infinite plane | | | | | parallel sheets with | | | | | uniform surface charge | | | | | density σ. | | | +---------+------------------------+-----------+--------------------------------------------------------------------------------------+ Choose the correct answer from the options given below:',
            'option_a' => '-(III),', 'option_b' => '-(II),', 'option_c' => '-(IV),', 'option_d' => '-(I)',
            'answer' => 'D', 'solution' => '(d) mapping',
            '_normalization_error' => 'Match-the-following options are broken/incomplete mappings; faculty must restore the full mapping options from the source.'];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertStringContainsString('<th>List-I</th><th>List-II</th>', $out['question_html']);
        $this->assertStringContainsString('| List-I | List-II |', $out['question']);
        $this->assertStringContainsString('(A) Electric field inside (distance', $out['question']);
        $this->assertStringContainsString('(III) 0', $out['question']);
        $this->assertStringContainsString('Choose the correct answer from the options given below:', $out['question']);
        // No embedded options to repair from: fragments and error stay,
        // answer untouched, but the table boxes are built.
        $this->assertSame(['-(III),', '-(II),', '-(IV),', '-(I)'],
            [$out['option_a'], $out['option_b'], $out['option_c'], $out['option_d']]);
        $this->assertSame('D', $out['answer']);
        $this->assertArrayHasKey('_normalization_error', $out);
        $this->assertSame($out, $n->normalizeRow($out));

        // GT09 JEE Q33 header shape: "> List-I | List-II" + sub-header row.
        $row['question'] = 'Match List-I with List-II. +---------+-----------------------------------------------------------------------------------------------------------------------------------+-----------+---------------------------------------------------+ | > List-I | List-II | | | | | (Complex) | Magnetic characters) | +---------+-----------------------------------------------------------------------------------------------------------------------------------+-----------+---------------------------------------------------+ | (A) | \[\left\lbrack \mathbf{MnBr}_{\mathbf{4}} \right\rbrack^{\mathbf{2 -}} | (I) | \(\mathbf{d}^{\mathbf{2}}\mathbf{sp}^{\mathbf{3}}\) | | | \] | | & diamagnetic | +---------+-----------------------------------------------------------------------------------------------------------------------------------+-----------+---------------------------------------------------+ | (B) | \[\left\lbrack \mathbf{FeF}_{\mathbf{6}} \right\rbrack^{\mathbf{3 -}}\] | (II) | \(\mathbf{sp}^{\mathbf{3}}\mathbf{d}^{\mathbf{2}}\) | | | | | paramagnetic | +---------+-----------------------------------------------------------------------------------------------------------------------------------+-----------+---------------------------------------------------+ | (C) | \[\left\lbrack \mathbf{Co}\left( \mathbf{C}_{\mathbf{2}}\mathbf{O}_{\mathbf{4}} \right)_{\mathbf{3}} \right\rbrack^{\mathbf{3 -}} | (III) | \(\mathbf{sp}^{\mathbf{3}}\) & diamagnetic | | | \] | | | +---------+-----------------------------------------------------------------------------------------------------------------------------------+-----------+---------------------------------------------------+ | (D) | \[\left\lbrack \mathbf{Ni(CO}\mathbf{)}_{\mathbf{4}} \right\rbrack\] | (IV) | \(\mathbf{sp}^{\mathbf{3}}\mathbf{\&}\) | | | | | paramagnetic | +---------+-----------------------------------------------------------------------------------------------------------------------------------+-----------+---------------------------------------------------+ Choose the correct answer from the options given below:';
        $row['option_a'] = '-(IV),';
        $row['option_b'] = '-(II),';
        $row['option_c'] = '-(I),';
        $row['option_d'] = '-(III)';
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertStringContainsString('&amp; diamagnetic', $out['question_html']);
        $this->assertStringContainsString('(IV)', $out['question']);
        $this->assertSame('D', $out['answer']);
        $this->assertSame($out, $n->normalizeRow($out));
    }

    public function test_match_live_collapsed_inline_q43_q91_and_grid_q129(): void
    {
        $n = app(MockQuestionNormalizer::class);
        // Exact live GT09 JEE Q43: inline pairs + embedded (a)-(d) options
        // with backslash line-breaks; broken fragment options repaired.
        $row = ['subject' => 'Chemistry', 'grade' => 12, 'chapter' => 'GT 09', 'portion' => 'Question 43',
            'difficulty' => 'medium', 'kind' => 'mcq', 'source_number' => 43,
            'question' => 'Match List - I with List - II. List - I List - II (Carbohydrate) (Linkage Source) (A) Amylose (I) \(\mathbf{\beta}\mathbf{-}\mathbf{C}_{\mathbf{1}}\mathbf{-}\mathbf{C}_{\mathbf{4}}\), plant\ (B) Cellulose (II) \(\mathbf{\alpha}\mathbf{-}\mathbf{C}_{\mathbf{1}}\mathbf{-}\mathbf{C}_{\mathbf{4}}\), animal\ (C) Glycogen (III) \(\mathbf{\alpha}\mathbf{-}\mathbf{C}_{\mathbf{1}}\mathbf{-}\mathbf{C}_{\mathbf{4}}\), \(\mathbf{\alpha}\mathbf{-}\mathbf{C}_{\mathbf{1}}\mathbf{-}\mathbf{C}_{\mathbf{6}}\), plant (D) Amylopectin (IV) \(\mathbf{\alpha}\mathbf{-}\mathbf{C}_{\mathbf{1}}\mathbf{-}\mathbf{C}_{\mathbf{4}}\), plant Choose the correct answer form the options given below :\ (a) (A)-(III), (B)-(II), (C)-(I), (D)-(IV)\ (b) (A)-(IV), (B)-(I), (C)-(II), (D)-(III)\ (c) (A)-(II), (B)-(III), (C)-(I), (D)-(IV)\ (d) (A)-(IV), (B)-(I), (C)-(III), (D)-(II)',
            'option_a' => '-(IV),', 'option_b' => '-(I),', 'option_c' => '-(III),', 'option_d' => '-(II)',
            'answer' => 'B', 'solution' => '(b)',
            '_normalization_error' => 'Match-the-following options are broken/incomplete mappings; faculty must restore the full mapping options from the source.'];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertStringContainsString('| (A) Amylose | (I)', $out['question']);
        $this->assertStringContainsString('| (D) Amylopectin | (IV)', $out['question']);
        $this->assertStringNotContainsString('(a) (A)-', $out['question']);
        $this->assertSame('(A)-(III), (B)-(II), (C)-(I), (D)-(IV)', $out['option_a']);
        $this->assertSame('(A)-(IV), (B)-(I), (C)-(II), (D)-(III)', $out['option_b']);
        $this->assertSame('(A)-(IV), (B)-(I), (C)-(III), (D)-(II)', $out['option_d']);
        $this->assertSame('B', $out['answer']);
        $this->assertArrayNotHasKey('_normalization_error', $out);
        $this->assertSame($out, $n->normalizeRow($out));

        // Exact live GT09 NEET Q91: inline dashed, bare labels.
        $options = ['(A-iii), (B-i), (C-ii), (D-iv)', '(A-iv), (B-i), (C-ii), (D-iii)',
            '(A-i), (B-iii), (C-ii), (D-iv)', '(A-iii), (B-ii), (C-i), (D-iv)'];
        $row = ['subject' => 'Biology', 'grade' => 12, 'chapter' => 'GT 09', 'portion' => 'Question 91',
            'difficulty' => 'medium', 'kind' => 'mcq', 'source_number' => 91,
            'question' => 'Match the following and choose the correct option ------- ----------------- --------- ----------------- A Psilopsida i Selaginella B Lycopsida ii Equisetum C Sphenopsida iii Psilotum D Pteropsida iv Adiantum ------- ----------------- --------- -----------------',
            'option_a' => $options[0], 'option_b' => $options[1],
            'option_c' => $options[2], 'option_d' => $options[3],
            'answer' => 'A', 'solution' => '(a) mapping'];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('class="match-table"', $out['question_html']);
        $this->assertStringContainsString('| (A) Psilopsida | (I) Selaginella |', $out['question']);
        $this->assertStringContainsString('| (D) Pteropsida | (IV) Adiantum |', $out['question']);
        $this->assertSame($options, [$out['option_a'], $out['option_b'], $out['option_c'], $out['option_d']]);
        $this->assertSame('A', $out['answer']);
        $this->assertSame($out, $n->normalizeRow($out));

        // Exact live GT09 NEET Q129: collapsed grid, Column-I/II, p/q/r/s.
        $options = ['A-(q); B-(r); C-(s); D-(p)', '\(A - (q);B - (s):C - (r);D - (p)\)',
            'A-(s); B-(r); C-(q); D-(p)', 'A-(s); B-(p): C-(r); D-(q)'];
        $row['question'] = 'Match the following list of microbes and their commercially important products and choose the correct option +------------+-------------------+-----------+-----------+ | ----------------- | --------------- | | Column-I | Column-II | | | | | (Bacterium) | (Product) | | ----------------- | --------------- | +------------+-------------------+-----------+-----------+ | A. | Aspergillus | p. | Lactic | | | niger | | acid | +------------+-------------------+-----------+-----------+ | B. | Acetobacter | q. | Butyric | | | aceti | | acid | +------------+-------------------+-----------+-----------+ | C. | Clostridium | r. | Acetic | | | butylicum | | acid | +------------+-------------------+-----------+-----------+ | D. | Lactobacillus | s. | Citric | | | | | acid | +------------+-------------------+-----------+-----------+';
        $row['option_a'] = $options[0];
        $row['option_b'] = $options[1];
        $row['option_c'] = $options[2];
        $row['option_d'] = $options[3];
        $out = $n->normalizeRow($row);
        $this->assertStringContainsString('<th>Column-I</th><th>Column-II</th>', $out['question_html']);
        $this->assertStringContainsString('| (A) Aspergillus niger | (p) Lactic acid |', $out['question']);
        $this->assertStringContainsString('| (D) Lactobacillus | (s) Citric acid |', $out['question']);
        $this->assertSame($options, [$out['option_a'], $out['option_b'], $out['option_c'], $out['option_d']]);
        $this->assertSame('A', $out['answer']);
        $this->assertSame($out, $n->normalizeRow($out));
        $errors = app(MockQuestionValidator::class)->errors($out, 'neet');
        $this->assertEmpty(array_filter($errors, fn ($e) => str_contains($e, 'two-column')));
    }
}
