<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Carbon;
Artisan::command('academyos:about', function () {
    $this->comment('AcademyOS Stage 1 tenancy foundation');
});

\Illuminate\Support\Facades\Artisan::command('jee:finalize', function () {
    app(\App\Services\JeeMockAttempts::class)->finalizeExpired();
});
\Illuminate\Support\Facades\Schedule::command('jee:finalize')->everyMinute()->withoutOverlapping();
\Illuminate\Support\Facades\Artisan::command('neet:finalize', function () {
    app(\App\Services\NeetMockAttempts::class)->finalizeExpired();
});
\Illuminate\Support\Facades\Schedule::command('neet:finalize')->everyMinute()->withoutOverlapping(); \Illuminate\Support\Facades\Artisan::command('prime:finalize', function () { app(\App\Services\PrimeMockAttempts::class)->finalizeExpired(); }); \Illuminate\Support\Facades\Schedule::command('prime:finalize')->everyMinute()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command(
    'mock:replace-gt10 {tenant : Tenant slug or id} {--track=both : jee, neet or both} {--grade=12} {--all-grades} {--no-publish} {--batches= : Comma-separated batch ids; default auto-selects eligible batches} {--dry-run} {--force}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) {
            $this->error('Tenant not found.');

            return 1;
        }
        $tracks = $this->option('track') === 'both' ? ['jee', 'neet'] : [$this->option('track')];
        if (array_diff($tracks, ['jee', 'neet'])) {
            $this->error('Track must be jee, neet or both.');

            return 1;
        }
        $grade = $this->option('all-grades') ? null : (int) $this->option('grade');
        $service = app(\App\Services\MockGt10Replacement::class);
        foreach ($tracks as $track) {
            $counts = $service->counts($tenant->id, $track, $grade);
            $this->line(strtoupper($track).": {$counts['questions']} questions, {$counts['mocks']} mocks, {$counts['attempts']} attempts would be deleted for tenant {$tenant->slug}.");
        }
        if ($this->option('dry-run')) {
            $this->info('Dry run only; nothing deleted. Take an external production DB backup before running for real.');

            return 0;
        }
        if (!$this->option('force') && !$this->confirm('External DB backup taken? Delete the above and insert/publish GT-10?', false)) {
            $this->warn('Aborted; nothing deleted.');

            return 1;
        }
        $batches = $this->option('batches')
            ? array_map('intval', explode(',', $this->option('batches'))) : null;
        $result = $service->replace($tenant->id, $tracks, $grade, !$this->option('no-publish'), $batches);
        $this->info('Backup snapshot: '.$result['backup']);
        foreach ($result['inserted'] as $track => $count) {
            $this->info(strtoupper($track).": inserted $count GT-10 questions"
                .(isset($result['published'][$track]) ? ', published mock #'.$result['published'][$track] : ', not published (no eligible candidates)'));
        }
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        return 0;
    }
)->purpose('Replace tenant JEE/NEET questions, mocks and attempts with GT-10 exact papers (backs up first)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt09 {tenant : Tenant slug or id} {--track=both : jee, neet or both} {--batches= : Comma-separated batch ids; default auto-selects restricted classes} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) {
            $this->error('Tenant not found.');

            return 1;
        }
        $tracks = $this->option('track') === 'both' ? ['jee', 'neet'] : [$this->option('track')];
        if (array_diff($tracks, ['jee', 'neet'])) {
            $this->error('Track must be jee, neet or both.');

            return 1;
        }
        $batches = $this->option('batches')
            ? array_map('intval', explode(',', $this->option('batches'))) : null;
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, $tracks, 'gt09', $batches, null, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return 1;
        }
        foreach ($tracks as $track) {
            $this->info(strtoupper($track).' GT 09: '
                .($this->option('dry-run') ? 'dry run, ' : '')
                ."bank inserted {$result['inserted'][$track]}, updated {$result['updated'][$track]}, "
                ."candidates {$result['candidates'][$track]} (12 ".strtoupper($track).' / CVM '.strtoupper($track).' only), '
                .($result['published'][$track] ? 'mock #'.$result['published'][$track] : 'mock not published'));
        }
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }
        $this->line('GT-10 and all attempts were left untouched.');

        return 0;
    }
)->purpose('Publish/update GT-09 exact papers for restricted classes only (idempotent, deletes nothing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt11 {tenant : Tenant slug or id} {--track=both : jee, neet or both} {--batches= : Comma-separated batch ids; default auto-selects A-JEE/A-NEET restricted classes} {--demo-only : Publish hidden: ONLY faculty reviewers (demo + faculty1-50) are candidates; real students see nothing} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) {
            $this->error('Tenant not found.');

            return 1;
        }
        $tracks = $this->option('track') === 'both' ? ['jee', 'neet'] : [$this->option('track')];
        if (array_diff($tracks, ['jee', 'neet'])) {
            $this->error('Track must be jee, neet or both.');

            return 1;
        }
        $batches = $this->option('batches')
            ? array_map('intval', explode(',', $this->option('batches'))) : null;
        // GT-11 publishes with entry CLOSED (Muthu blocked entry for all
        // exams on 2026-12-13) and immediate results; open entry later
        // with mock:close-all-exams --reopen or the exam controls.
        // Sets A/B/C/D/E by roll from GT-11 onwards (Muthu 2026-12-13).
        $settings = ['order' => 'abcde_roll', 'result_mode' => 'immediate',
            'result_posted' => true, 'entry_closed' => true];
        $candidateOverride = null;
        if ($this->option('demo-only')) {
            // ALL faculty reviewers (shared demo + faculty1-50 + any
            // per-faculty accounts) preview GT-11; zero real students.
            $candidateOverride = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
            if (!$candidateOverride) {
                $this->error('No faculty demo/reviewer accounts for this tenant. Run mock:create-faculty-demo and mock:seed-faculty-accounts first.');
                return 1;
            }
        }
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, $tracks, 'gt11', $batches, null,
                    (bool) $this->option('dry-run'), $settings, $candidateOverride);
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return 1;
        }
        foreach ($tracks as $track) {
            $this->info(strtoupper($track).' GT 11: '
                .($this->option('dry-run') ? 'dry run, ' : '')
                ."bank inserted {$result['inserted'][$track]}, updated {$result['updated'][$track]}, "
                ."candidates {$result['candidates'][$track]} ".($this->option('demo-only') ? '(all faculty reviewers only, hidden from students)' : '(A-'.strtoupper($track).' restricted + faculty reviewers)').', '
                .($result['published'][$track] ? 'mock #'.$result['published'][$track] : 'mock not published')
                .', entry CLOSED, result immediate');
        }
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }
        $this->line('Other mocks and all attempts were left untouched.');

        return 0;
    }
)->purpose('Publish/update GT-11 exact papers for A-JEE/A-NEET only, entry closed (idempotent, deletes nothing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt12 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // GT-12 JEE only (Muthu 2026-12-15): exam Wed 16.12.2026,
        // Simplify JEE only entry from 08:00 IST (countdown in lobby),
        // A-JEE/other batches closed, faculty proofread preview anytime,
        // student results 16:00 IST that day, admin immediate.
        // ALL other exam gates closed; exams still shown, submitted
        // students keep results, others see Entry closed.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aJee = $batchIds('A - JEE(2026-27)');
        $simplify = $batchIds(\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH);
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aJee, $simplify, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => false,
            'exam_date' => '2026-12-16', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH =>
                ['opens_at' => \Illuminate\Support\Carbon::parse('2026-12-16 08:00', 'Asia/Kolkata')->utc()->toIso8601String()]],
            'result_mode' => 'later', 'result_posted' => false, 'result_publish_mode' => null,
            'result_publish_at' => \Illuminate\Support\Carbon::parse('2026-12-16 16:00', 'Asia/Kolkata')->utc()->toIso8601String()];
        $aNeet = $batchIds('A - NEET(2026-27)');
        $neetCandidates = array_values(array_unique(array_merge($aNeet, $faculty)));
        $neetSettings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-16', 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false, 'result_publish_mode' => null,
            'result_publish_at' => \Illuminate\Support\Carbon::parse('2026-12-16 16:00', 'Asia/Kolkata')->utc()->toIso8601String()];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'gt12', null, null, $dry, $settings, $candidates);
            $neetResult = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'gt12', null, null, $dry, $neetSettings, $neetCandidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        // Muthu clarification 2026-12-15: already-done exams as-is;
        // GT01-GT11 entry OPEN home self-test (submitted result,
        // not-submitted enter/resume), immediate results/solutions.
        $opened = 0;
        if (!$dry) {
            $examSettings = app(\App\Services\MockExamSettings::class);
            foreach (['jee', 'neet'] as $track) {
                $paperCandidates = $track === 'jee' ? $candidates
                    : array_values(array_unique(array_merge($aNeet, $faculty)));
                foreach (\Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)->get() as $mock) {
                    if (!preg_match('/^'.strtoupper($track).' GT (0[1-9]|1[01])$/', $mock->title)) continue;
                    $st = $examSettings->get($mock);
                    $opened++;
                    \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('id', $mock->id)
                        ->update(['candidates' => json_encode($paperCandidates),
                            'settings' => json_encode(array_merge($st, [
                                'order' => 'abcde_roll', 'entry_closed' => false,
                                'entry_batch_rules' => null, 'exam_date' => null,
                                'start_time' => null, 'end_time' => null,
                                'result_mode' => 'immediate', 'result_posted' => true,
                                'result_publish_at' => null, 'result_publish_mode' => null])),
                            'updated_at' => now()]);
                }
            }
        }
        $this->info('JEE GT 12: '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (A-JEE '.count($aJee).' closed + Simplify JEE '
            .count($simplify).' entry 16.12.2026 08:00 IST + faculty '.count($faculty).'), '
            .($result['published']['jee'] ? 'mock #'.$result['published']['jee'] : 'mock not published')
            .", results 16.12.2026 16:00 IST, GT01-11 entry opened: $opened");
        $this->info('NEET GT 12: candidates '.count($neetCandidates).' (A-NEET '.count($aNeet).' + faculty '.count($faculty).'), entry CLOSED until Muthu opens, faculty proofread preview');
        foreach (array_merge($result['warnings'], $neetResult['warnings']) as $warning) $this->warn($warning);
        $this->line('Attempts/questions of other exams untouched; submitted results stay visible.');
        return 0;
    }
)->purpose('Publish GT-12 JEE, Simplify JEE 16.12.2026 08:00 entry, open GT01-11 entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt13 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE GT-13 (Muthu 2026-12-18): entry LOCKED, results Post
        // later/not posted, Sets A-E, candidates same as GT-12
        // (A-JEE + Simplify JEE + faculty). Open entry/date/results
        // later from Emergency Panel. Other exams untouched.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aJee = $batchIds('A - JEE(2026-27)');
        $simplify = $batchIds(\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH);
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aJee, $simplify, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => null, 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'gt13', null, null, $dry, $settings, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 13: '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (A-JEE '.count($aJee)
            .' + Simplify JEE '.count($simplify).' + faculty '.count($faculty).'), '
            .($result['published']['jee'] ? 'mock #'.$result['published']['jee'] : 'mock not published')
            .', entry LOCKED, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams/attempts untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE GT-13 entry locked, results post-later (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt14 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE GT-14 (Muthu 2026-12-21): entry LOCKED, results Post
        // later/not posted, Sets A-E, candidates same as GT-12
        // (A-JEE + Simplify JEE + faculty). No schedule/date/batch given yet — leave
        // unscheduled locked until Muthu says. Other exams untouched.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aJee = $batchIds('A - JEE(2026-27)');
        $simplify = $batchIds(\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH);
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aJee, $simplify, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => null, 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'gt14', null, null, $dry, $settings, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 14: '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (A-JEE '.count($aJee)
            .' + Simplify JEE '.count($simplify).' + faculty '.count($faculty).'), '
            .($result['published']['jee'] ? 'mock #'.$result['published']['jee'] : 'mock not published')
            .', entry LOCKED, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams/attempts untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE GT-14 entry locked, results post-later (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt15 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE GT-15 (Muthu 2026-12-26): A batch only (A-JEE + A-NEET,
        // 100 students) + faculty, Sets A-E, results Post later/not
        // posted. Entry date-gated: locked until 2026-12-27 09:00 IST,
        // then open to candidates automatically. Other exams untouched
        // here; close them separately per Muthu order.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aJee = $batchIds('A - JEE(2026-27)');
        $aNeet = $batchIds('A - NEET(2026-27)');
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aJee, $aNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => false,
            'exam_date' => '2026-12-27', 'start_time' => '09:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'gt15', null, null, $dry, $settings, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 15: '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (A-JEE '.count($aJee)
            .' + A-NEET '.count($aNeet).' + faculty '.count($faculty).'), '
            .($result['published']['jee'] ? 'mock #'.$result['published']['jee'] : 'mock not published')
            .', entry 2026-12-27 09:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams/attempts untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE GT-15 A batch, entry 2026-12-27 09:00 IST (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-fpot1 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE FP OT 1, Class 11 (Muthu 2026-12-27): AA (Grade 11 MVM-1,
        // 11-JEE + 11-NEET) + BB (Grade 11 MVM-2) students + faculty/demo,
        // Sets A-E by roll, results Post later/not posted. Entry
        // date-gated: locked until 2026-12-28 08:00 IST, then open to
        // candidates automatically (entry_closed=false + future
        // exam_date/start_time, same as GT-15). All OTHER JEE/NEET/Prime
        // exams entry-closed. Idempotent re-run refreshes in place.
        $batchIds = function (array $names) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->whereIn('b.name', $names)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aa = $batchIds(['11-JEE-(2026-2027)', '11-NEET-2026-2027']);
        $bb = $batchIds(['MVM-2 GR.11 JEE (2026 - 27)', 'MVM-2 GR.11 NEET (2026 - 27)']);
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aa, $bb, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => false,
            'exam_date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'fpot1', null, null, $dry, $settings, $candidates, 11, 'JEE FP OT 1');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['jee'] ?? null;
        // Close entry on every other JEE/NEET/Prime exam (reversible
        // entry_closed flag only; attempts/results untouched).
        $closed = 0; $already = 0;
        $examSettings = app(\App\Services\MockExamSettings::class);
        foreach (['jee_mocks', 'neet_mocks', 'prime_mocks'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            foreach (\Illuminate\Support\Facades\DB::table($table)
                ->where('tenant_id', $tenant->id)->orderBy('id')->get() as $mock) {
                if ($table === 'jee_mocks' && $mockId && (int) $mock->id === (int) $mockId) continue;
                $before = $examSettings->get($mock);
                if (!empty($before['entry_closed'])) { $already++; continue; }
                $closed++;
                if (!$dry) {
                    \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                        'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $this->info('JEE FP OT 1 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (AA '.count($aa)
            .' + BB '.count($bb).' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry 2026-12-28 08:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other JEE/NEET/Prime exams entry-closed: '.$closed
            .($dry ? ' would be newly closed' : ' newly closed')
            .' ('.$already.' already closed); attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE FP OT 1 Class 11 AA+BB, entry 2026-12-28 08:00 IST, close other exams (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-neet-fpot1 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // NEET FP OT 1, Class 11 (Muthu 2026-12-27): AA NEET only
        // (11-NEET-2026-2027, 35) + faculty/demo (36) = 71, Sets A-E
        // by roll, results Post later/not posted. Entry date-gated:
        // locked until 2026-12-28 08:00 IST, then open to candidates
        // automatically (entry_closed=false + future exam_date/
        // start_time, same as JEE FP OT 1). All OTHER NEET/JEE/Prime
        // exams entry-closed EXCEPT JEE FP OT 1, which stays open
        // (its own date gate still applies). Idempotent re-run
        // refreshes in place.
        $aaNeet = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->where('b.name', '11-NEET-2026-2027')
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aaNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => false,
            'exam_date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'fpot1', null, null, $dry, $settings, $candidates, 11, 'NEET FP OT 1');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['neet'] ?? null;
        // Close entry on every other NEET/JEE/Prime exam (reversible
        // entry_closed flag only; attempts/results untouched), except
        // JEE FP OT 1 (grade 11), which is preserved open.
        $closed = 0; $already = 0; $preserved = 0;
        $examSettings = app(\App\Services\MockExamSettings::class);
        foreach (['neet_mocks', 'jee_mocks', 'prime_mocks'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            foreach (\Illuminate\Support\Facades\DB::table($table)
                ->where('tenant_id', $tenant->id)->orderBy('id')->get() as $mock) {
                if ($table === 'neet_mocks' && $mockId && (int) $mock->id === (int) $mockId) continue;
                $before = $examSettings->get($mock);
                if ($table === 'jee_mocks' && $mock->title === 'JEE FP OT 1'
                    && (int) $mock->grade === 11) {
                    $preserved++;
                    if (!empty($before['entry_closed']) && !$dry) {
                        \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                            'settings' => json_encode(array_merge($before, ['entry_closed' => false])),
                            'updated_at' => now(),
                        ]);
                    }
                    continue;
                }
                if (!empty($before['entry_closed'])) { $already++; continue; }
                $closed++;
                if (!$dry) {
                    \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                        'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $this->info('NEET FP OT 1 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['neet']}, updated {$result['updated']['neet']}, "
            .'candidates '.count($candidates).' (AA NEET '.count($aaNeet)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry 2026-12-28 08:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other NEET/JEE/Prime exams entry-closed: '.$closed
            .($dry ? ' would be newly closed' : ' newly closed')
            .' ('.$already.' already closed); JEE FP OT 1 preserved open: '.$preserved
            .'; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish NEET FP OT 1 Class 11 AA NEET+faculty, entry 2026-12-28 08:00 IST, close other exams except JEE FP OT 1 (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-neet-fpot2 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // NEET FP OT 2, Class 11 (Muthu 2026-12-28): AA NEET only
        // + faculty/demo, Sets A-E by roll, results Post later/not
        // posted, entry LOCKED (entry_closed=true) for faculty
        // proofread first; open only on Muthu's order. Other exams
        // untouched (live exam running). Idempotent.
        $aaNeet = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->where('b.name', '11-NEET-2026-2027')
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aaNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-29', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'fpot2', null, null, $dry, $settings, $candidates, 11, 'NEET FP OT 2');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['neet'] ?? null;
        $this->info('NEET FP OT 2 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['neet']}, updated {$result['updated']['neet']}, "
            .'candidates '.count($candidates).' (AA NEET '.count($aaNeet)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry LOCKED, exam_date 2026-12-29, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams untouched; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish NEET FP OT 2 Class 11 AA NEET+faculty, entry LOCKED for faculty proofread (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-jee-fpot2 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE FP OT 2, Class 11 (Muthu 2026-12-29): AA only
        // (11-JEE + 11-NEET) + faculty/demo, Sets A-E by roll,
        // results Post later/not posted, entry LOCKED initially;
        // open only on Muthu's order. Other exams untouched.
        $aa = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->whereIn('b.name', ['11-JEE-(2026-2027)', '11-NEET-2026-2027'])
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aa, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-29', 'start_time' => '00:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => null];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'fpot2', null, null, $dry, $settings, $candidates, 11, 'JEE FP OT 2');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['jee'] ?? null;
        $this->info('JEE FP OT 2 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (AA '.count($aa)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry LOCKED, exam_date 2026-12-29, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams untouched; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE FP OT 2 Class 11 AA+faculty, entry LOCKED (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-prime-ot08 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        foreach (app(\App\Services\PrimeOt08Publisher::class)->publish($tenant->id, $dry) as $r) {
            $this->info($r['title'].': '.($dry ? 'dry run, ' : '').$r['questions'].'Q, candidates '.$r['candidates'].' ('.$r['batch'].' + faculty)'
                .', entry LOCKED, results Post later, 5+75 min, +1/0, Sets A-E, FACULTY KEY PENDING');
        }
        $this->line('Answer key pending (blank in source); do not open until faculty key verified.');
        return 0;
    }
)->purpose('Publish SPF PRIME OT-08 Gr6-10 entry locked (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:prime-clean-candidates {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $rows = app(\App\Services\PrimeCleanCandidates::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach ($rows as $r) $this->info($r['title'].' ('.$r['batch'].'): candidates '
            .$r['before'].' -> '.$r['after'].' (removed '.$r['removed'].', added '.$r['added'].')'
            .($dry ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Prime OT-08 candidates: keep only grade F-batch students, remove faculty/demo/other (idempotent)');



\Illuminate\Support\Facades\Artisan::command(
    'mock:round-integer-answers {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $r = app(\App\Services\MockRoundIntegerAnswers::class)->run($tenant->id, $dry);
        foreach ($r['changes'] as $c) $this->info(strtoupper($c['track']).' '.$c['where']
            .' Q'.($c['q'] ?? '?').': '.$c['from'].' -> '.$c['to'].($dry ? ' [dry run]' : ''));
        $this->info(count($r['changes']).' numerical answers rounded to nearest integer'
            .($dry ? ' (dry run, nothing written)' : ', '.$r['recalculated'].' submitted attempt scores recalculated').'.');
        return 0;
    }
)->purpose('Round every decimal integer/numerical answer to nearest integer in live mocks+bank, recalc scores (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt13-schedule {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockGt13Schedule::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $s = $r['settings_after'];
        $this->info('JEE GT 13 schedule'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']}, date {$s['exam_date']}, entry from {$s['start_time']} IST"
            .', entry end none, allowed batch Simplify JEE only, results post-later '
            .\Illuminate\Support\Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('Y-m-d H:i').' IST'
            .", {$r['reading_minutes']}+{$r['writing_minutes']} min, Sets A-E, candidates {$r['candidates']}"
            .', entry '.($r['entry_open_now'] ? 'OPEN' : 'LOCKED now'));
        $this->line('Verified settings: '.json_encode($s));
        $this->line('Questions/candidates/attempts/other exams untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Schedule JEE GT-13 Mon 2026-12-21 13:00 Simplify JEE only, results 18:00, entry locked (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt02-seven-students {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockGt02SevenStudents::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} '{$st['old_name']}' -> '{$st['new_name']}' (record #{$st['record_id']} "
                .($st['record_changed'] ? 'renamed' : 'already correct')
                .', user '.($st['user_id'] ? "#{$st['user_id']} ".($st['user_changed'] ? 'renamed' : 'already correct') : 'no linked user').')');
        }
        $this->info('JEE GT 02'.($dry ? ' (dry run)' : '')
            .": mock #{$r['gt02']['mock_id']}, candidates {$r['gt02']['candidates']}"
            .' (added '.count($r['gt02']['added']).'), GT-13 candidates '.$r['gt13']['candidates']
            .' (added '.count($r['gt13']['added']).')'
            .", Sun 2026-12-20 entry from 08:00 IST no end, ONLY rolls "
            .implode(',', array_keys(\App\Services\MockGt02SevenStudents::STUDENTS))
            .", results IMMEDIATE, {$r['reading_minutes']}+{$r['writing_minutes']} min, Sets A-E"
            .", allowed entry state now: {$r['allowed_entry_state_now']}");
        $this->line('Verified settings: '.json_encode($r['settings_after']));
        $this->line('GT-13 schedule/entry, GT-01 and other exams untouched; faculty proofread bypass anytime.');
        return 0;
    }
)->purpose('Name rolls 13022-13028, JEE GT-02 Sun 2026-12-20 08:00 only those 7, results immediate (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:add-simplify-jee-three {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockAddSimplifyJeeThree::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} {$st['name']}"
                .($st['record_id'] ? " (record #{$st['record_id']})" : '')
                .": {$st['action']}, login {$st['login']}");
        }
        foreach ($r['papers'] as $p) {
            $this->info("{$p['title']} mock #{$p['mock_id']}: candidates {$p['candidates']}"
                .' ('.($dry ? 'would add ' : 'added ').$p['candidates_added'].')');
        }
        foreach ($r['gates'] as $g) {
            $fmt = fn (array $x) => 'entry_closed='.($x['entry_closed'] ? 'yes' : 'no')
                .' date='.($x['exam_date'] ?? '-').' '.($x['start_time'] ?? '-')
                .' rolls='.($x['roll_rules_rolls'] ? implode(',', $x['roll_rules_rolls']) : 'none')
                .' result='.($x['result_mode'] ?? '-')
                .' violation_limits='.($x['violation_roll_limits'] ? json_encode($x['violation_roll_limits']) : 'none');
            $this->info("{$g['title']} gate: ".$fmt($g['before']).' -> '.$fmt($g['after'])
                .($g['changed'] ? '' : ' (already set)'));
        }
        $this->line($dry ? 'Dry run only: nothing written.'
            : 'GT-01 entry unchanged open for all; GT-02/03/04 open only for 13031-13033; rolls 13031-13033 violation limit 10 total on GT-01..GT-04, others 3; GT-05..GT-14 unchanged locked; results unchanged.');
        return 0;
    }
)->purpose('Add Simplify JEE 13031-13033 named + 13034-13038 spare seats, candidates JEE GT 01-14, GT-02/03/04 open only for 13031-13033, violation limit 10 for them on GT-01..04 (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:refresh-gt02 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // Refresh bundled GT-02 questions in place ONLY: settings null
        // preserves the Sun 20 Dec 08:00 rolls-13022-28-only immediate-
        // results schedule, and the existing candidate list is passed
        // back unchanged (attempts/seed/mock id preserved by publisher).
        $existing = \Illuminate\Support\Facades\DB::table('jee_mocks')
            ->where('tenant_id', $tenant->id)->where('title', 'JEE GT 02')->where('grade', 12)
            ->orderBy('id')->first();
        if (!$existing) { $this->error('JEE GT 02 mock not found; nothing refreshed.'); return 1; }
        $candidates = array_map('intval', json_decode($existing->candidates, true) ?: []);
        try {
            $r = app(\App\Services\MockGtPaperPublisher::class)->publish(
                $tenant->id, ['jee'], 'gt02', null, null, $dry, null, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $after = \Illuminate\Support\Facades\DB::table('jee_mocks')->where('id', $existing->id)->first();
        $this->info('JEE GT 02 refresh'.($dry ? ' (dry run)' : '')
            .": mock #{$existing->id}, bank inserted {$r['inserted']['jee']}, updated {$r['updated']['jee']}"
            .', candidates '.count($candidates).' preserved');
        $this->line('Settings preserved: '.($after->settings ?? ''));
        $this->line('Schedule/candidates/attempts/other exams untouched.');
        return 0;
    }
)->purpose('Refresh JEE GT-02 bundled questions preserving schedule/candidates (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:reset-gt02-seven {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockGt02ResetSeven::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} {$st['name']} (record #{$st['record_id']}): {$st['status']}, answered {$st['answered']}");
        }
        $sum = fn (array $s) => 'entry_closed='.(!empty($s['entry_closed']) ? 'yes' : 'no')
            .' exam='.($s['exam_date'] ?? '-').' '.($s['start_time'] ?? '-')
            .' result_mode='.($s['result_mode'] ?? '-')
            .' batch_rules='.(empty($s['entry_batch_rules']) ? 'none' : implode(',', array_keys($s['entry_batch_rules'])))
            .' roll_rules='.(empty($s['entry_roll_rules']['rolls']) ? 'none' : implode(',', $s['entry_roll_rules']['rolls']));
        $this->info('JEE GT 02 reset'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']}, jee_attempts ".($dry ? 'to delete ' : 'deleted ').$r['attempts_to_delete']
            .', mock_answer_changes '.($dry ? 'to delete ' : 'deleted ').$r['answer_changes_to_delete']
            .", attempts remaining on mock {$r['attempts_remaining']} (faculty/others untouched)");
        $this->line('Settings before: '.$sum($r['settings_before']));
        $this->line('Settings after:  '.$sum($r['settings_after']));
        $this->line($dry ? 'Dry run only: nothing written.'
            : 'Entry CLOSED (postponed) until rescheduled; questions/candidates/seed/rules/results preserved; GT-13/GT-01 untouched.');
        return 0;
    }
)->purpose('Reset JEE GT-02 rolls 13022-13028 attempts (exam postponed), close entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:refresh-all-gt {tenant : Tenant slug or id} {--dry-run} {--only= : e.g. jee-gt01,neet-gt01}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));
        // Refresh bundled questions in place ONLY, every existing GT mock:
        // settings null preserves entry/results/schedule, the existing
        // candidate list is passed back unchanged, mock id/seed/attempts
        // are preserved by the publisher. Missing mocks are reported and
        // skipped, never created (creating one could open a locked paper).
        $papers = [];
        foreach (range(1, 15) as $n) { $papers[] = ['jee', sprintf('gt%02d', $n)]; }
        foreach (range(1, 12) as $n) { $papers[] = ['neet', sprintf('gt%02d', $n)]; }
        $failures = 0;
        foreach ($papers as [$track, $gt]) {
            if ($only && !in_array($track.'-'.$gt, $only, true)) { continue; }
            $title = strtoupper($track).' GT '.substr($gt, 2);
            $existing = \Illuminate\Support\Facades\DB::table($track.'_mocks')
                ->where('tenant_id', $tenant->id)->where('title', $title)->where('grade', 12)
                ->orderBy('id')->first();
            if (!$existing) {
                $this->warn("$title: MISSING mock, skipped (not created).");
                $failures++;
                continue;
            }
            $candidates = array_map('intval', json_decode($existing->candidates, true) ?: []);
            $settings = json_decode((string) $existing->settings, true) ?: [];
            $attempts = \Illuminate\Support\Facades\DB::table($track.'_attempts')
                ->where($track.'_mock_id', $existing->id)->count();
            $summary = 'entry_closed='.(!empty($settings['entry_closed']) ? 'yes' : 'no')
                .' exam='.($settings['exam_date'] ?? '-').' '.($settings['start_time'] ?? '-')
                .' result_mode='.($settings['result_mode'] ?? '-')
                .' result_posted='.(!empty($settings['result_posted']) ? 'yes' : 'no')
                .' batch_rules='.(empty($settings['entry_batch_rules']) ? 'none' : implode(',', array_keys($settings['entry_batch_rules'])))
                .' roll_rules='.(empty($settings['entry_roll_rules']['rolls']) ? 'none' : implode(',', $settings['entry_roll_rules']['rolls']));
            try {
                $r = app(\App\Services\MockGtPaperPublisher::class)->publish(
                    $tenant->id, [$track], $gt, null, null, $dry, null, $candidates);
            } catch (\Throwable $exception) {
                $this->error("$title: ".$exception->getMessage());
                $failures++;
                continue;
            }
            $after = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('id', $existing->id)->first();
            $unchanged = ($after->settings ?? null) === $existing->settings
                && ($after->candidates ?? null) === $existing->candidates
                && ($after->seed ?? null) === $existing->seed;
            $this->info("$title refresh".($dry ? ' (dry run)' : '')
                .": mock #{$existing->id}, bank inserted {$r['inserted'][$track]}, updated {$r['updated'][$track]}"
                .', candidates '.count($candidates).", attempts $attempts, $summary"
                .', settings/candidates/seed '.($unchanged ? 'UNCHANGED' : 'CHANGED!'));
            if (!$unchanged) { $failures++; }
        }
        $this->line($dry ? 'Dry run only: nothing written.' : 'Refresh complete.');
        return $failures ? 1 : 0;
    }
)->purpose('Refresh all existing GT mocks from bundled papers preserving settings/candidates/attempts (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-gt12-q27 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt12Q27Fix::class)->run($tenant->id, $dry);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 12 Q27 fix'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']} ".($r['mock_changed'] ? 'option C + answer C applied' : 'already fixed')
            .", bank rows changed {$r['bank_changed']}"
            .'. Candidates/settings/attempts/other questions untouched.');
        return 0;
    }
)->purpose('Fix GT-12 JEE Q27 option C = A-III, B-IV, C-I, D-II, answer C (idempotent, audited)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-gt06-maths-keys {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt06MathsKeyFix::class)->run($tenant->id, $dry);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 06 maths keys Q54/Q57'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']} ".($r['mock_changed'] ? 'answers C->B applied' : 'already fixed')
            .", bank rows changed {$r['bank_changed']}"
            .", submitted attempts rescored {$r['rescored']}"
            .'. Candidates/settings/answers/other questions untouched.');
        foreach ($r['score_changes'] as $change) {
            $this->line("  attempt #{$change['attempt_id']}: {$change['from']} -> {$change['to']}");
        }
        return 0;
    }
)->purpose('Fix GT-06 JEE maths Q54 (x+y+z=5) and Q57 (coeff 3360) keys to B and rescore submitted attempts (idempotent, audited)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt-library {tenant : Tenant slug or id} {--papers= : Comma list e.g. jee-gt01,neet-gt03; default all GT01-08 both tracks} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // Home self-test library GT01-08 (Muthu 2026-12-15): entry OPEN,
        // immediate results/solutions, Sets A-E by roll. GT09-11 entry
        // opened by mock:publish-gt12; GT-12 stays locked on top.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $jeeCandidates = array_values(array_unique(array_merge(
            $batchIds('A - JEE(2026-27)'),
            $batchIds(\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH), $faculty)));
        $neetCandidates = array_values(array_unique(array_merge(
            $batchIds('A - NEET(2026-27)'), $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => false,
            'exam_date' => null, 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => null, 'result_mode' => 'immediate',
            'result_posted' => true, 'result_publish_mode' => null,
            'result_publish_at' => null];
        $papers = $this->option('papers')
            ? array_map('trim', explode(',', $this->option('papers')))
            : collect(range(1, 8))->flatMap(fn ($n) => ['jee-gt0'.$n, 'neet-gt0'.$n])->all();
        foreach ($papers as $paper) {
            if (!preg_match('/^(jee|neet)-(gt0[1-8])$/', $paper, $m)) {
                $this->error("Bad paper $paper (want jee-gt01..neet-gt08)"); return 1;
            }
            [, $track, $gt] = $m;
            try {
                $result = app(\App\Services\MockGtPaperPublisher::class)->publish(
                    $tenant->id, [$track], $gt, null, null, $dry, $settings,
                    $track === 'jee' ? $jeeCandidates : $neetCandidates);
            } catch (\Throwable $exception) { $this->error("$paper: ".$exception->getMessage()); return 1; }
            $this->info(strtoupper($track).' '.strtoupper($gt).': '.($dry ? 'dry run, ' : '')
                ."bank inserted {$result['inserted'][$track]}, updated {$result['updated'][$track]}, "
                .'candidates '.$result['candidates'][$track].', '
                .($result['published'][$track] ? 'mock #'.$result['published'][$track] : 'mock not published')
                .', entry OPEN self-test, immediate results');
            foreach ($result['warnings'] as $warning) $this->warn($warning);
        }
        $this->line('Attempts of other exams untouched; GT-12 remains locked.');
        return 0;
    }
)->purpose('Publish GT01-08 JEE+NEET home self-test library, entry open (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:normalize-questions {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) {
            $this->error('Tenant not found.');

            return 1;
        }
        $dryRun = (bool) $this->option('dry-run');
        if (!$dryRun) {
            $this->warn('Take an external production DB backup before running for real; this command does not back up.');
        }
        $report = app(\App\Services\MockQuestionNormalizer::class)->normalizeTenant($tenant->id, $dryRun);
        foreach ($report['tracks'] as $track => $stats) {
            $this->info(strtoupper($track).($dryRun ? ' (dry run)' : '')
                .": bank changed {$stats['bank_changed']}, imports changed {$stats['imports_changed']}, "
                ."normalization errors {$stats['errors']}, attempts on changed mocks {$stats['attempts_on_changed_mocks']}");
            foreach ($stats['mocks'] as $mock) {
                $this->line("  mock #{$mock['id']} {$mock['title']}: {$mock['changed']} questions changed, {$mock['attempts']} attempts already started (attempts untouched; answer remapping affects future scoring)");
            }
        }
        $this->line($dryRun ? 'Dry run only; nothing written.' : 'Normalization complete; attempts were not touched.');

        return 0;
    }
)->purpose('Apply fixed Assertion/Reason options and logical match display to bank, mocks and imports (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-a-batches {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        foreach (app(\App\Services\MockBatchRename::class)->run($tenant->id, $dry) as $old => $r) {
            $this->info(($dry ? '[dry-run] ' : '')."$old -> {$r['new']}: {$r['batches']} batch(es), {$r['students']} students, {$r['conflicts_skipped']} conflict(s) skipped, {$r['label_updates']} label update(s). Nothing deleted.");
        }
        return 0;
    }
)->purpose('Rename 12JEE/12NEET batches to A - JEE/A - NEET (idempotent, deletes nothing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-a-rosters {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockRosterFix::class)->run($tenant->id, $dry);
        $this->info(($dry ? '[dry-run] ' : '')."Removed NEET A 12109 Niranjan M: {$r['removed_neet_12109']} "
            ."(from {$r['removed_from_mocks']} NEET mocks). JEE 12109 kept.");
        foreach (['jee', 'neet'] as $t) {
            $this->info(strtoupper($t).": SIMPLIFY 1-10 added {$r['added'][$t]}, already present {$r['existing'][$t]}, "
                .", candidate seats added {$r['candidates_added'][$t]}, logins repaired ".($r['repaired'][$t] ?? 0)." across mocks [".implode(', ', $r['mocks'][$t]).'].');
        }
        $this->line('SIMPLIFY spare-seat login password = roll number (works directly, no must-change). Question data untouched.');
        return 0;
    }
)->purpose('Remove wrong NEET 12109, add SIMPLIFY 1-10 to A JEE/NEET + GT-09/GT-10 candidates (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:set-gt09-schedule {tenant : Tenant slug or id} {--date=2026-12-10} {--start=09:00} {--end=13:00} {--result-at=2026-12-10 16:00} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $patch = ['exam_date' => $this->option('date') ?: null,
            'start_time' => $this->option('start') ?: null,
            'end_time' => $this->option('end') ?: null,
            'result_publish_at' => $this->option('result-at')
                ? \Illuminate\Support\Carbon::parse($this->option('result-at'), $tenant->timezone ?? 'Asia/Kolkata')->utc()->toIso8601String()
                : null,
            'result_mode' => 'later', 'result_posted' => false];
        if ((bool) $patch['start_time'] xor (bool) $patch['end_time']) {
            $this->error('Set both --start and --end, or neither.'); return 1;
        }
        foreach (['jee', 'neet'] as $track) {
            $mocks = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->where('title', 'like', '%GT 09%')->orWhere('title', 'like', '%GT-09%'))
                ->get(['id', 'title']);
            foreach ($mocks as $m) {
                $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." {$m->title} (#{$m->id}): date {$patch['exam_date']}"
                    .($patch['start_time'] ? ", entry {$patch['start_time']}-{$patch['end_time']}" : ', open all day')
                    .($patch['result_publish_at'] ? ", results {$patch['result_publish_at']}" : ', result mode unchanged'));
                if (!$dry) app(\App\Services\MockExamSettings::class)->update($track, $tenant->id, $m->id, $patch);
            }
            if ($mocks->isEmpty()) $this->warn(strtoupper($track).' GT 09 mock not found.');
        }
        return 0;
    }
)->purpose('Set GT-09 schedule (default 2026-12-10, entry 09:00-13:00 IST, student results 16:00 IST; admin immediate)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:set-gt10-abc-sets {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $settings = app(\App\Services\MockExamSettings::class);
        foreach (['jee', 'neet'] as $track) {
            $mocks = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->where('title', 'like', '%GT 10%')->orWhere('title', 'like', '%GT-10%'))
                ->get();
            foreach ($mocks as $m) {
                $map = $settings->abcAssignments($m);
                $counts = ['A' => 0, 'B' => 0, 'C' => 0];
                foreach ($map as $a) $counts[$a['set']]++;
                $first = collect($map)->sortBy('position')->take(6)
                    ->map(fn ($a) => $a['roll'].'='.$a['set'])->implode(', ');
                $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." {$m->title} (#{$m->id}): order=abc_roll"
                    ." (Sets A/B/C by roll) A={$counts['A']} B={$counts['B']} C={$counts['C']}; first: $first");
                if (!$dry) $settings->update($track, $tenant->id, $m->id, ['order' => 'abc_roll']);
            }
            if ($mocks->isEmpty()) $this->warn(strtoupper($track).' GT 10 mock not found.');
        }
        $this->line('Existing attempts keep their stored paper set; only new attempts get A/B/C by roll.');
        return 0;
    }
)->purpose('Set GT-10 JEE+NEET to Sets A/B/C by consecutive roll numbers');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-simplify-jee {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockSimplifyJee::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE batch #{$r['batch_id']}".($r['batch_created'] ? ' (created)' : ' (exists)')
            .": students added {$r['added']}, existing {$r['existing']}, logins repaired {$r['repaired']}.");
        $this->info(($dry ? '[dry-run] ' : '')."Mock '{$r['mock_id']}' ".\App\Services\MockSimplifyJee::MOCK_TITLE
            .($r['mock_created'] ? ' (created)' : ' (updated)').": {$r['mock_questions']} questions, {$r['candidates']} candidates, "
            ."sets A={$r['sets']['A']} B={$r['sets']['B']} C={$r['sets']['C']}, order=abc_roll, no entry band, student results 16:00 IST on submit day.");
        $this->info("Practice mock '{$r['practice']['action']}'".($r['practice']['id'] ? " (#{$r['practice']['id']}, {$r['practice']['attempts']} attempts)" : ''));
        $this->line('Login password = roll number for all 30. GT-09/GT-10 mocks and bank questions untouched.');
        return 0;
    }
)->purpose('Create Simplify JEE batch (13001-13030) + JEE GT-10 clone mock, Sets A/B/C by roll, any-time entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:open-all-exams {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockOpenAllExams::class)->run($tenant->id, $dry);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." #{$m['id']} {$m['title']}"
                .($m['simplify'] ? ' (Simplify JEE: candidates kept)' : '')
                .": candidates {$m['candidates_before']} -> {$m['candidates_after']}"
                .($m['restored'] ? " (restored {$m['restored']} from A batch)" : '')
                .'; gates cleared: '.($m['gates_cleared'] ? implode(', ', $m['gates_cleared']) : 'none')
                ."; attempts {$m['attempts']} (untouched)");
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .'All exams: no exam date/entry band, results Immediate/posted for students. '
            .'Note: restored lists are the A batch only (earlier GT-09/GT-10 JEE had 88 incl. CVM assignees).');
        return 0;
    }
)->purpose('Open all JEE/NEET exams: clear entry+result gates, restore cleared candidate lists from A batches (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:clean-trailing-backslashes {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockQuestionNormalizer::class)->cleanTrailingBackslashesTenant($tenant->id, $dry);
        foreach ($r['tracks'] as $track => $s) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)
                .": bank {$s['bank_fields']} fields in {$s['bank_rows']} rows, imports {$s['import_fields']} fields in {$s['imports_changed']} imports");
            foreach ($s['mocks'] as $m) {
                $this->line("  mock #{$m['id']} {$m['title']}: {$m['fields']} fields cleaned, {$m['attempts']} attempts (untouched)");
            }
        }
        $this->line($dry ? 'Dry run only; nothing written.'
            : 'Trailing-backslash cleanup complete; answers and attempts untouched.');
        return 0;
    }
)->purpose('Remove stray trailing backslash artifacts from question/option/solution text in bank, mocks, imports (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:repair-question-formatting {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockQuestionFormattingRepair::class)->run($tenant->id, $dry);
        foreach ($r['tracks'] as $track => $s) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)
                .": synced from bundled {$s['synced']}, normalized {$s['normalized']}"
                .', bank rows changed '.count($s['bank']).', imports changed '.count($s['imports']));
            foreach ($s['bank'] as $b) {
                $this->line("  bank #{$b['id']} Q{$b['question']}: errors {$b['errors_before']} -> {$b['errors_after']}"
                    .($b['synced_from_bundled'] ? ' (synced from bundled paper)' : ''));
            }
            foreach ($s['mocks'] as $m) {
                $qs = collect($m['changed'])->map(fn ($c) => 'Q'.$c['question']
                    ." ({$c['errors_before']}->{$c['errors_after']}"
                    .($c['synced_from_bundled'] ? ', bundled sync' : '').')')->implode(', ');
                $this->line("  mock #{$m['id']} {$m['title']}: $qs; {$m['attempts']} attempts (untouched)");
            }
            foreach ($s['synced_options_only'] ?? [] as $note) {
                $this->line('  OPTIONS RESTORED: '.$note);
            }
            foreach ($s['skipped_answer_mismatch'] as $skip) {
                $this->warn('  SKIPPED (answer mismatch, faculty verify): '.$skip);
            }
            foreach ($s['still_flagged'] as $flag) {
                $this->warn('  STILL FLAGGED: '.$flag);
            }
        }
        foreach ($r['normalization_errors'] as $error) {
            $this->warn('Normalization error: '.$error);
        }
        $this->line($dry ? 'Dry run only; nothing written.'
            : 'Formatting repair complete; answers and attempts untouched.');
        return 0;
    }
)->purpose('Repair live question formatting: rebuild stale html, sync flagged GT questions from bundled papers (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:close-all-exams {tenant : Tenant slug or id} {--dry-run} {--reopen}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $reopen = (bool) $this->option('reopen');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockCloseAllExams::class)->run($tenant->id, $dry, $reopen);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." #{$m['id']} {$m['title']}"
                .": candidates {$m['candidates']} (kept); attempts {$m['attempts']} (untouched); entry "
                .($m['entry_closed_before'] ? 'closed' : 'open').' -> '
                .($m['entry_closed_after'] ? 'CLOSED' : 'OPEN')
                .($m['changed'] ? '' : ' (no change)'));
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .($reopen
                ? 'Entry reopened on all exams; date/time bands and result settings unchanged.'
                : 'Entry closed on all exams: no new attempt can start. In-progress attempts continue; submitted results stay visible. Reopen with --reopen.'));
        return 0;
    }
)->purpose('Close entry on all JEE/NEET exams (reversible entry_closed flag; --reopen restores open entry)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:close-all-gt {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockCloseAllGt::class)->run($tenant->id, $dry);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." GT-".str_pad($m['gt'],2,'0',STR_PAD_LEFT)
                ." #{$m['id']} {$m['title']}: attempts {$m['attempts']} (untouched); entry "
                .($m['entry_closed_before'] ? 'locked' : 'open').' -> LOCKED'
                .($m['changed'] ? '' : ' (no change)'));
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .count($r['mocks']).' GT exams, '.$r['changed'].' newly locked. '
            .'Open one-by-one in Emergency Panel > Exam Entry Locks. Faculty proofread preview still works.');
        return 0;
    }
)->purpose('Lock entry on ALL GT01-12 JEE+NEET exams (idempotent; attempts/results untouched)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-faculty-demo {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockFacultyDemo::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '').'Faculty demo user '.($r['user_created'] ? 'created' : 'exists')
            .' (#'.($r['user_id'] ?? 'new').'), password '.($r['password_reset'] ? 'reset to username' : 'already correct')
            .'; record '.($r['record_created'] ? 'created' : 'exists').' (#'.($r['record_id'] ?? 'new')
            .', roll '.\App\Services\MockFacultyDemo::ROLL.'); membership role '.$r['membership'].' (question editor only).');
        foreach (['jee', 'neet'] as $track) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track).": {$r['mocks'][$track]} mocks, "
                ."candidacy added {$r['candidacy_added'][$track]}, already present {$r['candidacy_present'][$track]}.");
        }
        $this->line('Login: Faculty/Admin tab, username and password both "studentadminsimplify". '
            .'Demo bypasses entry gates, no time limit, results/solutions always visible, excluded from results/rankings. '
            .'Shared faculty credential: it can see answers and edit questions - faculty only.');
        return 0;
    }
)->purpose('Create/update faculty demo account (student view, editor-only admin, candidate in every mock; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-principal {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $r = app(\App\Services\PrincipalDashboard::class)->seed($tenant->id, (bool) $this->option('dry-run'));
        $this->info('Principal view-only account mvmprincipal '.($r['created'] ? 'created' : 'exists').' (#'.($r['user_id'] ?? 'new').'). Login Faculty/Admin tab, username and password both mvmprincipal.');
        return 0;
    }
)->purpose('Create/update MVM principal view-only dashboard account (A school + Prime A only)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-faculty-reviewer {tenant : Tenant slug or id} {--username= : Login username} {--password= : Login password} {--name= : Faculty name} {--subject= : Physics, Chemistry, Mathematics or Biology} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        foreach (['username', 'password', 'name'] as $required) {
            if (!$this->option($required)) { $this->error("--$required is required."); return 1; }
        }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $identity = \App\Services\MockFacultyDemo::reviewerIdentity(
                $this->option('username'), $this->option('password'),
                $this->option('name'), $this->option('subject'));
            $r = app(\App\Services\MockFacultyDemo::class)->run($tenant->id, $dry, $identity);
        } catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Faculty reviewer {$identity['name']} ({$identity['username']}"
            .($identity['subject'] ? ', '.$identity['subject'] : '').') '
            .($r['user_created'] ? 'created' : 'updated').'; candidate in JEE '
            ."{$r['mocks']['jee']} mocks, NEET {$r['mocks']['neet']} mocks "
            ."(added {$r['candidacy_added']['jee']}/{$r['candidacy_added']['neet']}).");
        $this->line('Same powers as faculty demo: student view everywhere incl. hidden GT-11, no time limit, '
            .'question editor + error reports, excluded from results/rankings. Password not shown.');
        return 0;
    }
)->purpose('Create/update one faculty reviewer account (student view + editor; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:list-faculty-reviewers {tenant : Tenant slug or id}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $rows = \App\Services\MockFacultyDemo::reviewers($tenant->id);
        if (!$rows) { $this->line('No faculty reviewer accounts yet.'); return 0; }
        foreach ($rows as $r) {
            $this->line("{$r['name']} · username {$r['username']} · subject ".($r['faculty_subject'] ?? '-')
                ." · role {$r['role']} · active ".($r['active'] ? 'yes' : 'no'));
        }
        $this->line('Passwords are never listed.');
        return 0;
    }
)->purpose('List faculty reviewer/demo accounts (no passwords)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:seed-faculty-accounts {tenant : Tenant slug or id} {--count=50} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $count = max(1, min(200, (int) $this->option('count')));
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockFacultyDemo::class)->seedFaculty($tenant->id, $count, $dry);
        $this->info(($dry ? '[dry-run] ' : '')."Faculty accounts faculty1..faculty$count: "
            .count($r['created'])." created, {$r['existing']} existing (passwords and edited data preserved).");
        if ($r['created']) {
            $this->line('Initial credentials (shown once, save for handover; pattern faculty{N}@123):');
            foreach ($r['created'] as $c) $this->line("  {$c['username']},{$c['password']}");
        }
        $this->line('Edit name/emp id/school/subject/status on the admin Faculty page or via Excel upload. '
            .'Predictable initial passwords: ask faculties to keep them private; admin can reset anytime.');
        return 0;
    }
)->purpose('Seed faculty1..faculty50 reviewer accounts (idempotent, never resets existing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:open-gt11-exam-day {tenant : Tenant slug or id} {--date=2026-12-14} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt11ExamDay::class)->run($tenant->id, $dry, $this->option('date'));
        } catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach ($r['tracks'] as $track => $t) {
            $batches = collect($t['batches'])->map(fn ($n, $name) => "$name=$n")->implode(', ');
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." GT 11 mock #{$t['mock_id']}: "
                ."candidates {$t['candidates_before']} -> {$t['candidates']} "
                ."($batches, faculty={$t['faculty']}); attempts {$t['attempts']} (untouched); "
                ."entry {$r['date']} 08:00 IST onwards (no end time), entry_closed=false; "
                ."Sets A-E by roll; student marks 16:00 IST, admin immediate.");
        }
        $this->line("Other exams entry-closed: {$r['others_closed']} newly closed (rest already closed). "
            .'CVM batches not included. Questions/attempts untouched.');
        return 0;
    }
)->purpose('Open GT-11 gate exam day: A-JEE+Simplify / A-NEET + faculty, 8 AM entry, 4 PM student marks (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt11-gate-1300 {tenant : Tenant slug or id} {--dry-run} {--reopen-rest} {--only-simplify-jee}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r=app(\App\Services\MockGt11Gate1300::class)->run($tenant->id,$dry,(bool)$this->option('reopen-rest'),(bool)$this->option('only-simplify-jee')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track)." GT 11 #{$t['mock_id']} attempts {$t['attempts']} untouched; settings -> ".json_encode($t['after']));
        $this->line($r['reopen_rest'] ? 'All GT-11 entry reopened for every batch.' :
            ($r['only_simplify_jee'] ? 'Entry OPEN now ONLY for Simplify JEE (rolls 13001-13030) in JEE GT 11. A-JEE + NEET + every other exam/batch closed until --reopen-rest. Faculty/demo unaffected.' :
            'Entry closed until 2026-12-14 13:00 IST; then ONLY A - JEE(2026-27). Simplify JEE + NEET + others closed until --reopen-rest. Faculty/demo unaffected.'));
        return 0;
    }
)->purpose('GT-11 gate: closed till 1 PM then A-JEE only; --only-simplify-jee opens Simplify JEE only now; --reopen-rest reopens all');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-simplify-jee-13020 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockRenameSimplifyJee13020::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE roll {$r['roll']} record #{$r['record_id']}: "
            ."'{$r['old_name']}' -> '{$r['new_name']}' (record ".($r['record_changed'] ? 'renamed' : 'already correct')
            .', user '.($r['user_id'] ? "#{$r['user_id']} ".($r['user_changed'] ? 'renamed' : 'already correct') : 'no linked user')
            .'). Roll/password/batch/attempts untouched.');
        return 0;
    }
)->purpose('Rename Simplify JEE roll 13020 to ABIVARSHINI A (record + linked user; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-simplify-jee-13021 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockRenameSimplifyJee13021::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE roll {$r['roll']} record #{$r['record_id']}: "
            ."'{$r['old_name']}' -> '{$r['new_name']}' (record ".($r['record_changed'] ? 'renamed' : 'already correct')
            .', user '.($r['user_id'] ? "#{$r['user_id']} ".($r['user_changed'] ? 'renamed' : 'already correct') : 'no linked user')
            .'). Roll/password/batch/attempts untouched.');
        return 0;
    }
)->purpose('Rename Simplify JEE roll 13021 to HARRISH D (record + linked user; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:exam-emergency-extend {tenant : Tenant slug or id} {--minutes=5} {--violations=3} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockExamEmergencyExtend::class)->run($tenant->id,(int)$this->option('minutes'),(int)$this->option('violations'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track).": in-progress today {$t['in_progress_today']}, extended {$t['applied']}, already applied {$t['already_applied']}, mocks {$t['mocks']} (+{$r['minutes']} min deadline, +{$r['violations']} violation limit). Submitted/answers untouched.");
        return 0;
    }
)->purpose('Power-cut emergency: extend today in-progress JEE+NEET attempts deadline + violation limit (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:reopen-student {tenant : Tenant slug or id} {--roll=} {--violations=3} {--extra-minutes=10} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        if (!$this->option('roll')) { $this->error('--roll is required.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockReopenStudent::class)->run($tenant->id,(string)$this->option('roll'),(int)$this->option('violations'),(int)$this->option('extra-minutes'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        if ($r['already_reopened']) { $this->info("Roll {$r['roll']} {$r['name']} already reopened (attempt #{$r['attempt_id']}, {$r['answers']} saved answers, violation limit {$r['violation_limit']}). No change."); return 0; }
        $this->info(($dry?'[dry-run] ':'')."Reopened roll {$r['roll']} {$r['name']} JEE mock #{$r['mock_id']} attempt #{$r['attempt_id']}: {$r['answers']} saved answers kept, remaining at submit ".round($r['remaining_at_submit_seconds']/60,1)." min + extra => ".round($r['granted_seconds']/60,1)." min from now, violations {$r['violations_before']} -> limit {$r['violation_limit']}. Others untouched.");
        return 0;
    }
)->purpose('Reopen one Simplify JEE student submitted JEE attempt today: saved answers, remaining+extra time, +violations');


\Illuminate\Support\Facades\Artisan::command(
    'mock:exam-blanket-reopen {tenant : Tenant slug or id} {--violations=10} {--extra-minutes=15} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockExamBlanketReopen::class)->run($tenant->id,(int)$this->option('violations'),(int)$this->option('extra-minutes'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track).": today {$t['today']}, submitted reopened {$t['submitted_reopened']}, in-progress extended {$t['in_progress_extended']}, already applied {$t['already_applied']}, answers preserved {$t['answers_preserved']}, mocks {$t['mocks']} (+{$r['extra_minutes']} min, violation limit {$r['violations']} total for next 3h). Faculty/demo excluded.");
        return 0;
    }
)->purpose('Blanket today: reopen ALL submitted JEE+NEET attempts, +extra minutes, violation limit N total 3h (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt11-publish-1800 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockGt11Publish1800::class)->run($tenant->id,$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track)." GT 11 #{$t['mock_id']} attempts {$t['attempts']} untouched; student publish -> {$r['publish_at_ist']} post-later, admin immediate, entry unchanged ".json_encode($t['entry_before']));
        return 0;
    }
)->purpose('GT-11 JEE+NEET student marks publish 2026-12-14 18:00 IST post-later, admin immediate, entry unchanged');

\Illuminate\Support\Facades\Artisan::command(
    'staff:assign-roles {tenant : Tenant slug or id} {--create-logins : Create/link separate staff logins for creators + administrators, username=password=Emp ID lowercase} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        $r = \App\Services\StaffRoles::assignRoles($tenant->id, $dry);
        $prefix = $dry ? '[dry-run] ' : '';
        $this->info($prefix.'Schedule Creators: '.collect($r['creators'])->pluck('emp_id')->implode(', '));
        $this->info($prefix.'Owner: '.($r['owner']?->emp_id ?? 'not found'));
        $this->info($prefix.'Administrators: '.collect($r['administrators'])->pluck('emp_id')->implode(', '));
        foreach ($r['hods'] as $department => $hod) {
            $this->info($prefix."HOD {$department}: {$hod->emp_id} (initial assignment, editable in Staff directory)");
        }
        if ($r['missing']) $this->warn('Missing staff emp IDs: '.implode(', ', $r['missing']));
        if ($r['departments_without_hod']) {
            $this->warn('Departments without HOD (assign in Staff directory): '
                .implode(', ', $r['departments_without_hod']));
        }
        if ($this->option('create-logins') && !$dry) {
            $targets = collect($r['creators'])->merge($r['administrators'])
                ->unique('id')->values();
            foreach ($targets as $staff) {
                $fresh = \Illuminate\Support\Facades\DB::table('staff_members')->find($staff->id);
                $result = \App\Services\StaffRoles::createLogin($tenant->id, $fresh);
                if ($result['state'] === 'created') {
                    $this->info("Login created {$fresh->emp_id}: username {$result['username']} (password = Emp ID lowercase, separate staff login)");
                } elseif ($result['state'] === 'linked') {
                    $this->info("Login linked {$fresh->emp_id}: username {$result['username']} (password = Emp ID lowercase)");
                } elseif ($result['state'] === 'existing') {
                    $this->info("Login already linked {$fresh->emp_id}: username {$result['username']} (unchanged)");
                } else {
                    $this->warn("Username {$result['username']} taken for {$fresh->emp_id}; nothing changed.");
                }
            }
        }
        return 0;
    }
)->purpose('Assign staff roles: creators SES001/2/3/8, Owner SES008, Administrators SES013/14 + admin designation, initial HODs (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'pwa:vapid-setup',
    function () {
        // One-time, server-side only: generate the free VAPID key pair and
        // write it into .env. The private key is never printed.
        if (\App\Services\PwaPushSender::configured()) {
            $this->info('VAPID keys already set; nothing changed. Subscriptions: '
                .\App\Services\PwaPushSender::subscriptionCount());
            return 0;
        }
        $envPath = base_path('.env');
        $env = is_file($envPath) ? file_get_contents($envPath) : '';
        if (preg_match('/^VAPID_(PUBLIC|PRIVATE)_KEY=.+/m', $env)) {
            $this->error('VAPID key lines already exist in .env but config is empty; clear config cache and retry. Nothing written.');
            return 1;
        }
        $keys = \App\Services\PwaPushSender::generateKeys();
        $env = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=.*\n?/m', '', $env);
        $env = rtrim($env)."\nVAPID_PUBLIC_KEY=".$keys['public']
            ."\nVAPID_PRIVATE_KEY=".$keys['private']
            ."\nVAPID_SUBJECT=mailto:support@simplifyconnect.in\n";
        if (file_put_contents($envPath, $env) === false) {
            $this->error('Could not write .env; nothing changed.');
            return 1;
        }
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        $this->info('VAPID keys generated and saved to server .env (private key not shown). '
            .'Notifications button is now live; subscriptions so far: '
            .\App\Services\PwaPushSender::subscriptionCount());
        return 0;
    }
)->purpose('Generate free Web Push VAPID keys into server .env once (idempotent, private key never printed)');

\Illuminate\Support\Facades\Artisan::command(
    'pwa:send-alert {title : Notification title} {body : Notification body} {--url=/mock-tests : Page opened on tap} {--dry-run}',
    function () {
        $count = \App\Services\PwaPushSender::subscriptionCount();
        if (!\App\Services\PwaPushSender::configured()) {
            $this->error('VAPID keys not set yet; run pwa:vapid-setup first. Nothing sent.');
            return 1;
        }
        if ($this->option('dry-run')) {
            $this->info("[dry-run] Would send \"{$this->argument('title')}\" to {$count} subscription(s); nothing sent.");
            return 0;
        }
        $r = \App\Services\PwaPushSender::sendToAll(
            $this->argument('title'), $this->argument('body'), $this->option('url'));
        $this->info("Push alert: sent {$r['sent']}, pruned dead {$r['pruned']}, failed {$r['failed']} of {$r['total']} subscription(s).");
        return $r['failed'] > 0 && $r['sent'] === 0 && $r['total'] > 0 ? 1 : 0;
    }
)->purpose('Send a free Web Push alert to all subscribed students/faculty (dead subscriptions pruned)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:subject-time-report {tenant : Tenant slug or id} {mock : Mock title or id} {--track=jee : jee or neet}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int)$this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found'); return 1; }
        $r = app(\App\Services\MockSubjectTimeReport::class)->report($tenant, (string)$this->argument('mock'), (string)$this->option('track'));
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('JSON per-student time per subject estimated from answer-change timestamps');

\Illuminate\Support\Facades\Artisan::command(
    'mock:export-students {tenant : Tenant slug or id}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int)$this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found'); return 1; }
        $rows = app(\App\Services\MockExportStudents::class)->rows($tenant->id);
        $this->line(json_encode(['count' => count($rows), 'rows' => $rows], JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('JSON export all student records: batch, roll, name (read-only)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:regroup-students {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockRegroupStudents::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Regroup students under Simplify JEE + Prime Foundation heads with prefixed rolls (Excel 2026-12-22; backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:delete-simplify-spares {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockDeleteSimplifySpares::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Delete SIMPLIFY - 1..10 spare logins A-12169..178 + A-12233..242 (refuses if attempts exist; backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:faculty-password-empid {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockFacultyPasswordEmpid::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Set 35 staff faculty (SES001..SES035) login passwords to EMPID in small letters (username also small); shared demo unchanged (backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:restrict-gt05 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try { $r = app(\App\Services\MockGt05RestrictCandidates::class)
            ->run($tenant->id, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info('JEE GT 05 candidates '.$r['before'].' -> '.$r['after']
            .' (E-12102/E-12109/E-12204 + faculty '.$r['faculty'].'), removed '.$r['removed']
            .', attempts preserved '.$r['attempts_preserved'].($r['dry_run'] ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Restrict JEE GT-05 candidates to E-12102/E-12109/E-12204 + faculty, attempts untouched');

\Illuminate\Support\Facades\Artisan::command(
    'mock:restrict-fpot1-aa {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try { $r = app(\App\Services\MockFpot1RestrictAa::class)
            ->run($tenant->id, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info('JEE FP OT 1 candidates '.$r['before'].' -> '.$r['after']
            .' (AA '.$r['aa'].' + faculty '.$r['faculty'].'), removed '.$r['removed']
            .', attempts preserved '.$r['attempts_preserved'].($r['dry_run'] ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Restrict JEE FP OT 1 candidates to AA school only + faculty, attempts/settings untouched');

Artisan::command(
    'mock:publish-gt16 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE GT-16 (Muthu 2026-12-26): A batch only (A-JEE + A-NEET,
        // 100 students) + faculty, Sets A-E, results Post later/not
        // posted. Entry date-gated: locked until 2026-12-31 09:00 IST,
        // then open to candidates automatically. Other exams untouched
        // here; close them separately per Muthu order.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aJee = $batchIds('A - JEE(2026-27)');
        $aNeet = $batchIds('A - NEET(2026-27)');
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aJee, $aNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-31', 'start_time' => '09:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2026-12-31 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'gt16', null, null, $dry, $settings, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 16: '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (A-JEE '.count($aJee)
            .' + A-NEET '.count($aNeet).' + faculty '.count($faculty).'), '
            .($result['published']['jee'] ? 'mock #'.$result['published']['jee'] : 'mock not published')
            .', entry 2026-12-31 09:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams/attempts untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE GT-16 A batch, entry 2026-12-31 09:00 IST (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-fpot1 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE FP OT 1, Class 11 (Muthu 2026-12-31): AA (Grade 11 MVM-1,
        // 11-JEE + 11-NEET) + BB (Grade 11 MVM-2) students + faculty/demo,
        // Sets A-E by roll, results Post later/not posted. Entry
        // date-gated: locked until 2026-12-28 08:00 IST, then open to
        // candidates automatically (entry_closed=false + future
        // exam_date/start_time, same as GT-16). All OTHER JEE/NEET/Prime
        // exams entry-closed. Idempotent re-run refreshes in place.
        $batchIds = function (array $names) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->whereIn('b.name', $names)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aa = $batchIds(['11-JEE-(2026-2027)', '11-NEET-2026-2027']);
        $bb = $batchIds(['MVM-2 GR.11 JEE (2026 - 27)', 'MVM-2 GR.11 NEET (2026 - 27)']);
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aa, $bb, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2026-12-31 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'fpot1', null, null, $dry, $settings, $candidates, 11, 'JEE FP OT 1');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['jee'] ?? null;
        // Close entry on every other JEE/NEET/Prime exam (reversible
        // entry_closed flag only; attempts/results untouched).
        $closed = 0; $already = 0;
        $examSettings = app(\App\Services\MockExamSettings::class);
        foreach (['jee_mocks', 'neet_mocks', 'prime_mocks'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            foreach (\Illuminate\Support\Facades\DB::table($table)
                ->where('tenant_id', $tenant->id)->orderBy('id')->get() as $mock) {
                if ($table === 'jee_mocks' && $mockId && (int) $mock->id === (int) $mockId) continue;
                $before = $examSettings->get($mock);
                if (!empty($before['entry_closed'])) { $already++; continue; }
                $closed++;
                if (!$dry) {
                    \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                        'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $this->info('JEE FP OT 1 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (AA '.count($aa)
            .' + BB '.count($bb).' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry 2026-12-28 08:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other JEE/NEET/Prime exams entry-closed: '.$closed
            .($dry ? ' would be newly closed' : ' newly closed')
            .' ('.$already.' already closed); attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE FP OT 1 Class 11 AA+BB, entry 2026-12-28 08:00 IST, close other exams (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-neet-fpot1 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // NEET FP OT 1, Class 11 (Muthu 2026-12-31): AA NEET only
        // (11-NEET-2026-2027, 35) + faculty/demo (36) = 71, Sets A-E
        // by roll, results Post later/not posted. Entry date-gated:
        // locked until 2026-12-28 08:00 IST, then open to candidates
        // automatically (entry_closed=false + future exam_date/
        // start_time, same as JEE FP OT 1). All OTHER NEET/JEE/Prime
        // exams entry-closed EXCEPT JEE FP OT 1, which stays open
        // (its own date gate still applies). Idempotent re-run
        // refreshes in place.
        $aaNeet = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->where('b.name', '11-NEET-2026-2027')
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aaNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2026-12-31 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'fpot1', null, null, $dry, $settings, $candidates, 11, 'NEET FP OT 1');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['neet'] ?? null;
        // Close entry on every other NEET/JEE/Prime exam (reversible
        // entry_closed flag only; attempts/results untouched), except
        // JEE FP OT 1 (grade 11), which is preserved open.
        $closed = 0; $already = 0; $preserved = 0;
        $examSettings = app(\App\Services\MockExamSettings::class);
        foreach (['neet_mocks', 'jee_mocks', 'prime_mocks'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            foreach (\Illuminate\Support\Facades\DB::table($table)
                ->where('tenant_id', $tenant->id)->orderBy('id')->get() as $mock) {
                if ($table === 'neet_mocks' && $mockId && (int) $mock->id === (int) $mockId) continue;
                $before = $examSettings->get($mock);
                if ($table === 'jee_mocks' && $mock->title === 'JEE FP OT 1'
                    && (int) $mock->grade === 11) {
                    $preserved++;
                    if (!empty($before['entry_closed']) && !$dry) {
                        \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                            'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                            'updated_at' => now(),
                        ]);
                    }
                    continue;
                }
                if (!empty($before['entry_closed'])) { $already++; continue; }
                $closed++;
                if (!$dry) {
                    \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                        'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $this->info('NEET FP OT 1 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['neet']}, updated {$result['updated']['neet']}, "
            .'candidates '.count($candidates).' (AA NEET '.count($aaNeet)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry 2026-12-28 08:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other NEET/JEE/Prime exams entry-closed: '.$closed
            .($dry ? ' would be newly closed' : ' newly closed')
            .' ('.$already.' already closed); JEE FP OT 1 preserved open: '.$preserved
            .'; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish NEET FP OT 1 Class 11 AA NEET+faculty, entry 2026-12-28 08:00 IST, close other exams except JEE FP OT 1 (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-neet-fpot2 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // NEET FP OT 2, Class 11 (Muthu 2026-12-28): AA NEET only
        // + faculty/demo, Sets A-E by roll, results Post later/not
        // posted, entry LOCKED (entry_closed=true) for faculty
        // proofread first; open only on Muthu's order. Other exams
        // untouched (live exam running). Idempotent.
        $aaNeet = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->where('b.name', '11-NEET-2026-2027')
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aaNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-29', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2026-12-31 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'fpot2', null, null, $dry, $settings, $candidates, 11, 'NEET FP OT 2');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['neet'] ?? null;
        $this->info('NEET FP OT 2 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['neet']}, updated {$result['updated']['neet']}, "
            .'candidates '.count($candidates).' (AA NEET '.count($aaNeet)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry LOCKED, exam_date 2026-12-29, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams untouched; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish NEET FP OT 2 Class 11 AA NEET+faculty, entry LOCKED for faculty proofread (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-jee-fpot2 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE FP OT 2, Class 11 (Muthu 2026-12-29): AA only
        // (11-JEE + 11-NEET) + faculty/demo, Sets A-E by roll,
        // results Post later/not posted, entry LOCKED initially;
        // open only on Muthu's order. Other exams untouched.
        $aa = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->whereIn('b.name', ['11-JEE-(2026-2027)', '11-NEET-2026-2027'])
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aa, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-29', 'start_time' => '00:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2026-12-31 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'fpot2', null, null, $dry, $settings, $candidates, 11, 'JEE FP OT 2');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['jee'] ?? null;
        $this->info('JEE FP OT 2 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (AA '.count($aa)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry LOCKED, exam_date 2026-12-29, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams untouched; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE FP OT 2 Class 11 AA+faculty, entry LOCKED (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-prime-ot08 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        foreach (app(\App\Services\PrimeOt08Publisher::class)->publish($tenant->id, $dry) as $r) {
            $this->info($r['title'].': '.($dry ? 'dry run, ' : '').$r['questions'].'Q, candidates '.$r['candidates'].' ('.$r['batch'].' + faculty)'
                .', entry LOCKED, results Post later, 5+75 min, +1/0, Sets A-E, FACULTY KEY PENDING');
        }
        $this->line('Answer key pending (blank in source); do not open until faculty key verified.');
        return 0;
    }
)->purpose('Publish SPF PRIME OT-08 Gr6-10 entry locked (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:prime-clean-candidates {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $rows = app(\App\Services\PrimeCleanCandidates::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach ($rows as $r) $this->info($r['title'].' ('.$r['batch'].'): candidates '
            .$r['before'].' -> '.$r['after'].' (removed '.$r['removed'].', added '.$r['added'].')'
            .($dry ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Prime OT-08 candidates: keep only grade F-batch students, remove faculty/demo/other (idempotent)');



\Illuminate\Support\Facades\Artisan::command(
    'mock:round-integer-answers {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $r = app(\App\Services\MockRoundIntegerAnswers::class)->run($tenant->id, $dry);
        foreach ($r['changes'] as $c) $this->info(strtoupper($c['track']).' '.$c['where']
            .' Q'.($c['q'] ?? '?').': '.$c['from'].' -> '.$c['to'].($dry ? ' [dry run]' : ''));
        $this->info(count($r['changes']).' numerical answers rounded to nearest integer'
            .($dry ? ' (dry run, nothing written)' : ', '.$r['recalculated'].' submitted attempt scores recalculated').'.');
        return 0;
    }
)->purpose('Round every decimal integer/numerical answer to nearest integer in live mocks+bank, recalc scores (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt13-schedule {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockGt13Schedule::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $s = $r['settings_after'];
        $this->info('JEE GT 13 schedule'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']}, date {$s['exam_date']}, entry from {$s['start_time']} IST"
            .', entry end none, allowed batch Simplify JEE only, results post-later '
            .\Illuminate\Support\Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('Y-m-d H:i').' IST'
            .", {$r['reading_minutes']}+{$r['writing_minutes']} min, Sets A-E, candidates {$r['candidates']}"
            .', entry '.($r['entry_open_now'] ? 'OPEN' : 'LOCKED now'));
        $this->line('Verified settings: '.json_encode($s));
        $this->line('Questions/candidates/attempts/other exams untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Schedule JEE GT-13 Mon 2026-12-21 13:00 Simplify JEE only, results 18:00, entry locked (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt02-seven-students {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockGt02SevenStudents::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} '{$st['old_name']}' -> '{$st['new_name']}' (record #{$st['record_id']} "
                .($st['record_changed'] ? 'renamed' : 'already correct')
                .', user '.($st['user_id'] ? "#{$st['user_id']} ".($st['user_changed'] ? 'renamed' : 'already correct') : 'no linked user').')');
        }
        $this->info('JEE GT 02'.($dry ? ' (dry run)' : '')
            .": mock #{$r['gt02']['mock_id']}, candidates {$r['gt02']['candidates']}"
            .' (added '.count($r['gt02']['added']).'), GT-13 candidates '.$r['gt13']['candidates']
            .' (added '.count($r['gt13']['added']).')'
            .", Sun 2026-12-20 entry from 08:00 IST no end, ONLY rolls "
            .implode(',', array_keys(\App\Services\MockGt02SevenStudents::STUDENTS))
            .", results IMMEDIATE, {$r['reading_minutes']}+{$r['writing_minutes']} min, Sets A-E"
            .", allowed entry state now: {$r['allowed_entry_state_now']}");
        $this->line('Verified settings: '.json_encode($r['settings_after']));
        $this->line('GT-13 schedule/entry, GT-01 and other exams untouched; faculty proofread bypass anytime.');
        return 0;
    }
)->purpose('Name rolls 13022-13028, JEE GT-02 Sun 2026-12-20 08:00 only those 7, results immediate (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:add-simplify-jee-three {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockAddSimplifyJeeThree::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} {$st['name']}"
                .($st['record_id'] ? " (record #{$st['record_id']})" : '')
                .": {$st['action']}, login {$st['login']}");
        }
        foreach ($r['papers'] as $p) {
            $this->info("{$p['title']} mock #{$p['mock_id']}: candidates {$p['candidates']}"
                .' ('.($dry ? 'would add ' : 'added ').$p['candidates_added'].')');
        }
        foreach ($r['gates'] as $g) {
            $fmt = fn (array $x) => 'entry_closed='.($x['entry_closed'] ? 'yes' : 'no')
                .' date='.($x['exam_date'] ?? '-').' '.($x['start_time'] ?? '-')
                .' rolls='.($x['roll_rules_rolls'] ? implode(',', $x['roll_rules_rolls']) : 'none')
                .' result='.($x['result_mode'] ?? '-')
                .' violation_limits='.($x['violation_roll_limits'] ? json_encode($x['violation_roll_limits']) : 'none');
            $this->info("{$g['title']} gate: ".$fmt($g['before']).' -> '.$fmt($g['after'])
                .($g['changed'] ? '' : ' (already set)'));
        }
        $this->line($dry ? 'Dry run only: nothing written.'
            : 'GT-01 entry unchanged open for all; GT-02/03/04 open only for 13031-13033; rolls 13031-13033 violation limit 10 total on GT-01..GT-04, others 3; GT-05..GT-14 unchanged locked; results unchanged.');
        return 0;
    }
)->purpose('Add Simplify JEE 13031-13033 named + 13034-13038 spare seats, candidates JEE GT 01-14, GT-02/03/04 open only for 13031-13033, violation limit 10 for them on GT-01..04 (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:refresh-gt02 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // Refresh bundled GT-02 questions in place ONLY: settings null
        // preserves the Sun 20 Dec 08:00 rolls-13022-28-only immediate-
        // results schedule, and the existing candidate list is passed
        // back unchanged (attempts/seed/mock id preserved by publisher).
        $existing = \Illuminate\Support\Facades\DB::table('jee_mocks')
            ->where('tenant_id', $tenant->id)->where('title', 'JEE GT 02')->where('grade', 12)
            ->orderBy('id')->first();
        if (!$existing) { $this->error('JEE GT 02 mock not found; nothing refreshed.'); return 1; }
        $candidates = array_map('intval', json_decode($existing->candidates, true) ?: []);
        try {
            $r = app(\App\Services\MockGtPaperPublisher::class)->publish(
                $tenant->id, ['jee'], 'gt02', null, null, $dry, null, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $after = \Illuminate\Support\Facades\DB::table('jee_mocks')->where('id', $existing->id)->first();
        $this->info('JEE GT 02 refresh'.($dry ? ' (dry run)' : '')
            .": mock #{$existing->id}, bank inserted {$r['inserted']['jee']}, updated {$r['updated']['jee']}"
            .', candidates '.count($candidates).' preserved');
        $this->line('Settings preserved: '.($after->settings ?? ''));
        $this->line('Schedule/candidates/attempts/other exams untouched.');
        return 0;
    }
)->purpose('Refresh JEE GT-02 bundled questions preserving schedule/candidates (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:reset-gt02-seven {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockGt02ResetSeven::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} {$st['name']} (record #{$st['record_id']}): {$st['status']}, answered {$st['answered']}");
        }
        $sum = fn (array $s) => 'entry_closed='.(!empty($s['entry_closed']) ? 'yes' : 'no')
            .' exam='.($s['exam_date'] ?? '-').' '.($s['start_time'] ?? '-')
            .' result_mode='.($s['result_mode'] ?? '-')
            .' batch_rules='.(empty($s['entry_batch_rules']) ? 'none' : implode(',', array_keys($s['entry_batch_rules'])))
            .' roll_rules='.(empty($s['entry_roll_rules']['rolls']) ? 'none' : implode(',', $s['entry_roll_rules']['rolls']));
        $this->info('JEE GT 02 reset'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']}, jee_attempts ".($dry ? 'to delete ' : 'deleted ').$r['attempts_to_delete']
            .', mock_answer_changes '.($dry ? 'to delete ' : 'deleted ').$r['answer_changes_to_delete']
            .", attempts remaining on mock {$r['attempts_remaining']} (faculty/others untouched)");
        $this->line('Settings before: '.$sum($r['settings_before']));
        $this->line('Settings after:  '.$sum($r['settings_after']));
        $this->line($dry ? 'Dry run only: nothing written.'
            : 'Entry CLOSED (postponed) until rescheduled; questions/candidates/seed/rules/results preserved; GT-13/GT-01 untouched.');
        return 0;
    }
)->purpose('Reset JEE GT-02 rolls 13022-13028 attempts (exam postponed), close entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:refresh-all-gt {tenant : Tenant slug or id} {--dry-run} {--only= : e.g. jee-gt01,neet-gt01}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));
        // Refresh bundled questions in place ONLY, every existing GT mock:
        // settings null preserves entry/results/schedule, the existing
        // candidate list is passed back unchanged, mock id/seed/attempts
        // are preserved by the publisher. Missing mocks are reported and
        // skipped, never created (creating one could open a locked paper).
        $papers = [];
        foreach (range(1, 15) as $n) { $papers[] = ['jee', sprintf('gt%02d', $n)]; }
        foreach (range(1, 12) as $n) { $papers[] = ['neet', sprintf('gt%02d', $n)]; }
        $failures = 0;
        foreach ($papers as [$track, $gt]) {
            if ($only && !in_array($track.'-'.$gt, $only, true)) { continue; }
            $title = strtoupper($track).' GT '.substr($gt, 2);
            $existing = \Illuminate\Support\Facades\DB::table($track.'_mocks')
                ->where('tenant_id', $tenant->id)->where('title', $title)->where('grade', 12)
                ->orderBy('id')->first();
            if (!$existing) {
                $this->warn("$title: MISSING mock, skipped (not created).");
                $failures++;
                continue;
            }
            $candidates = array_map('intval', json_decode($existing->candidates, true) ?: []);
            $settings = json_decode((string) $existing->settings, true) ?: [];
            $attempts = \Illuminate\Support\Facades\DB::table($track.'_attempts')
                ->where($track.'_mock_id', $existing->id)->count();
            $summary = 'entry_closed='.(!empty($settings['entry_closed']) ? 'yes' : 'no')
                .' exam='.($settings['exam_date'] ?? '-').' '.($settings['start_time'] ?? '-')
                .' result_mode='.($settings['result_mode'] ?? '-')
                .' result_posted='.(!empty($settings['result_posted']) ? 'yes' : 'no')
                .' batch_rules='.(empty($settings['entry_batch_rules']) ? 'none' : implode(',', array_keys($settings['entry_batch_rules'])))
                .' roll_rules='.(empty($settings['entry_roll_rules']['rolls']) ? 'none' : implode(',', $settings['entry_roll_rules']['rolls']));
            try {
                $r = app(\App\Services\MockGtPaperPublisher::class)->publish(
                    $tenant->id, [$track], $gt, null, null, $dry, null, $candidates);
            } catch (\Throwable $exception) {
                $this->error("$title: ".$exception->getMessage());
                $failures++;
                continue;
            }
            $after = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('id', $existing->id)->first();
            $unchanged = ($after->settings ?? null) === $existing->settings
                && ($after->candidates ?? null) === $existing->candidates
                && ($after->seed ?? null) === $existing->seed;
            $this->info("$title refresh".($dry ? ' (dry run)' : '')
                .": mock #{$existing->id}, bank inserted {$r['inserted'][$track]}, updated {$r['updated'][$track]}"
                .', candidates '.count($candidates).", attempts $attempts, $summary"
                .', settings/candidates/seed '.($unchanged ? 'UNCHANGED' : 'CHANGED!'));
            if (!$unchanged) { $failures++; }
        }
        $this->line($dry ? 'Dry run only: nothing written.' : 'Refresh complete.');
        return $failures ? 1 : 0;
    }
)->purpose('Refresh all existing GT mocks from bundled papers preserving settings/candidates/attempts (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-gt12-q27 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt12Q27Fix::class)->run($tenant->id, $dry);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 12 Q27 fix'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']} ".($r['mock_changed'] ? 'option C + answer C applied' : 'already fixed')
            .", bank rows changed {$r['bank_changed']}"
            .'. Candidates/settings/attempts/other questions untouched.');
        return 0;
    }
)->purpose('Fix GT-12 JEE Q27 option C = A-III, B-IV, C-I, D-II, answer C (idempotent, audited)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-gt06-maths-keys {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt06MathsKeyFix::class)->run($tenant->id, $dry);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 06 maths keys Q54/Q57'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']} ".($r['mock_changed'] ? 'answers C->B applied' : 'already fixed')
            .", bank rows changed {$r['bank_changed']}"
            .", submitted attempts rescored {$r['rescored']}"
            .'. Candidates/settings/answers/other questions untouched.');
        foreach ($r['score_changes'] as $change) {
            $this->line("  attempt #{$change['attempt_id']}: {$change['from']} -> {$change['to']}");
        }
        return 0;
    }
)->purpose('Fix GT-06 JEE maths Q54 (x+y+z=5) and Q57 (coeff 3360) keys to B and rescore submitted attempts (idempotent, audited)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt-library {tenant : Tenant slug or id} {--papers= : Comma list e.g. jee-gt01,neet-gt03; default all GT01-08 both tracks} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // Home self-test library GT01-08 (Muthu 2026-12-15): entry OPEN,
        // immediate results/solutions, Sets A-E by roll. GT09-11 entry
        // opened by mock:publish-gt12; GT-12 stays locked on top.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $jeeCandidates = array_values(array_unique(array_merge(
            $batchIds('A - JEE(2026-27)'),
            $batchIds(\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH), $faculty)));
        $neetCandidates = array_values(array_unique(array_merge(
            $batchIds('A - NEET(2026-27)'), $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => null, 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => null, 'result_mode' => 'immediate',
            'result_posted' => true, 'result_publish_mode' => null,
            'result_publish_at' => Carbon::parse('2026-12-31 16:00', 'Asia/Kolkata')];
        $papers = $this->option('papers')
            ? array_map('trim', explode(',', $this->option('papers')))
            : collect(range(1, 8))->flatMap(fn ($n) => ['jee-gt0'.$n, 'neet-gt0'.$n])->all();
        foreach ($papers as $paper) {
            if (!preg_match('/^(jee|neet)-(gt0[1-8])$/', $paper, $m)) {
                $this->error("Bad paper $paper (want jee-gt01..neet-gt08)"); return 1;
            }
            [, $track, $gt] = $m;
            try {
                $result = app(\App\Services\MockGtPaperPublisher::class)->publish(
                    $tenant->id, [$track], $gt, null, null, $dry, $settings,
                    $track === 'jee' ? $jeeCandidates : $neetCandidates);
            } catch (\Throwable $exception) { $this->error("$paper: ".$exception->getMessage()); return 1; }
            $this->info(strtoupper($track).' '.strtoupper($gt).': '.($dry ? 'dry run, ' : '')
                ."bank inserted {$result['inserted'][$track]}, updated {$result['updated'][$track]}, "
                .'candidates '.$result['candidates'][$track].', '
                .($result['published'][$track] ? 'mock #'.$result['published'][$track] : 'mock not published')
                .', entry OPEN self-test, immediate results');
            foreach ($result['warnings'] as $warning) $this->warn($warning);
        }
        $this->line('Attempts of other exams untouched; GT-12 remains locked.');
        return 0;
    }
)->purpose('Publish GT01-08 JEE+NEET home self-test library, entry open (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:normalize-questions {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) {
            $this->error('Tenant not found.');

            return 1;
        }
        $dryRun = (bool) $this->option('dry-run');
        if (!$dryRun) {
            $this->warn('Take an external production DB backup before running for real; this command does not back up.');
        }
        $report = app(\App\Services\MockQuestionNormalizer::class)->normalizeTenant($tenant->id, $dryRun);
        foreach ($report['tracks'] as $track => $stats) {
            $this->info(strtoupper($track).($dryRun ? ' (dry run)' : '')
                .": bank changed {$stats['bank_changed']}, imports changed {$stats['imports_changed']}, "
                ."normalization errors {$stats['errors']}, attempts on changed mocks {$stats['attempts_on_changed_mocks']}");
            foreach ($stats['mocks'] as $mock) {
                $this->line("  mock #{$mock['id']} {$mock['title']}: {$mock['changed']} questions changed, {$mock['attempts']} attempts already started (attempts untouched; answer remapping affects future scoring)");
            }
        }
        $this->line($dryRun ? 'Dry run only; nothing written.' : 'Normalization complete; attempts were not touched.');

        return 0;
    }
)->purpose('Apply fixed Assertion/Reason options and logical match display to bank, mocks and imports (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-a-batches {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        foreach (app(\App\Services\MockBatchRename::class)->run($tenant->id, $dry) as $old => $r) {
            $this->info(($dry ? '[dry-run] ' : '')."$old -> {$r['new']}: {$r['batches']} batch(es), {$r['students']} students, {$r['conflicts_skipped']} conflict(s) skipped, {$r['label_updates']} label update(s). Nothing deleted.");
        }
        return 0;
    }
)->purpose('Rename 12JEE/12NEET batches to A - JEE/A - NEET (idempotent, deletes nothing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-a-rosters {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockRosterFix::class)->run($tenant->id, $dry);
        $this->info(($dry ? '[dry-run] ' : '')."Removed NEET A 12109 Niranjan M: {$r['removed_neet_12109']} "
            ."(from {$r['removed_from_mocks']} NEET mocks). JEE 12109 kept.");
        foreach (['jee', 'neet'] as $t) {
            $this->info(strtoupper($t).": SIMPLIFY 1-10 added {$r['added'][$t]}, already present {$r['existing'][$t]}, "
                .", candidate seats added {$r['candidates_added'][$t]}, logins repaired ".($r['repaired'][$t] ?? 0)." across mocks [".implode(', ', $r['mocks'][$t]).'].');
        }
        $this->line('SIMPLIFY spare-seat login password = roll number (works directly, no must-change). Question data untouched.');
        return 0;
    }
)->purpose('Remove wrong NEET 12109, add SIMPLIFY 1-10 to A JEE/NEET + GT-09/GT-10 candidates (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:set-gt09-schedule {tenant : Tenant slug or id} {--date=2026-12-10} {--start=09:00} {--end=13:00} {--result-at=2026-12-10 16:00} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $patch = ['exam_date' => $this->option('date') ?: null,
            'start_time' => $this->option('start') ?: null,
            'end_time' => $this->option('end') ?: null,
            'result_publish_at' => $this->option('result-at')
                ? \Illuminate\Support\Carbon::parse($this->option('result-at'), $tenant->timezone ?? 'Asia/Kolkata')->utc()->toIso8601String()
                : null,
            'result_mode' => 'later', 'result_posted' => false];
        if ((bool) $patch['start_time'] xor (bool) $patch['end_time']) {
            $this->error('Set both --start and --end, or neither.'); return 1;
        }
        foreach (['jee', 'neet'] as $track) {
            $mocks = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->where('title', 'like', '%GT 09%')->orWhere('title', 'like', '%GT-09%'))
                ->get(['id', 'title']);
            foreach ($mocks as $m) {
                $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." {$m->title} (#{$m->id}): date {$patch['exam_date']}"
                    .($patch['start_time'] ? ", entry {$patch['start_time']}-{$patch['end_time']}" : ', open all day')
                    .($patch['result_publish_at'] ? ", results {$patch['result_publish_at']}" : ', result mode unchanged'));
                if (!$dry) app(\App\Services\MockExamSettings::class)->update($track, $tenant->id, $m->id, $patch);
            }
            if ($mocks->isEmpty()) $this->warn(strtoupper($track).' GT 09 mock not found.');
        }
        return 0;
    }
)->purpose('Set GT-09 schedule (default 2026-12-10, entry 09:00-13:00 IST, student results 16:00 IST; admin immediate)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:set-gt10-abc-sets {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $settings = app(\App\Services\MockExamSettings::class);
        foreach (['jee', 'neet'] as $track) {
            $mocks = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->where('title', 'like', '%GT 10%')->orWhere('title', 'like', '%GT-10%'))
                ->get();
            foreach ($mocks as $m) {
                $map = $settings->abcAssignments($m);
                $counts = ['A' => 0, 'B' => 0, 'C' => 0];
                foreach ($map as $a) $counts[$a['set']]++;
                $first = collect($map)->sortBy('position')->take(6)
                    ->map(fn ($a) => $a['roll'].'='.$a['set'])->implode(', ');
                $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." {$m->title} (#{$m->id}): order=abc_roll"
                    ." (Sets A/B/C by roll) A={$counts['A']} B={$counts['B']} C={$counts['C']}; first: $first");
                if (!$dry) $settings->update($track, $tenant->id, $m->id, ['order' => 'abc_roll']);
            }
            if ($mocks->isEmpty()) $this->warn(strtoupper($track).' GT 10 mock not found.');
        }
        $this->line('Existing attempts keep their stored paper set; only new attempts get A/B/C by roll.');
        return 0;
    }
)->purpose('Set GT-10 JEE+NEET to Sets A/B/C by consecutive roll numbers');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-simplify-jee {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockSimplifyJee::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE batch #{$r['batch_id']}".($r['batch_created'] ? ' (created)' : ' (exists)')
            .": students added {$r['added']}, existing {$r['existing']}, logins repaired {$r['repaired']}.");
        $this->info(($dry ? '[dry-run] ' : '')."Mock '{$r['mock_id']}' ".\App\Services\MockSimplifyJee::MOCK_TITLE
            .($r['mock_created'] ? ' (created)' : ' (updated)').": {$r['mock_questions']} questions, {$r['candidates']} candidates, "
            ."sets A={$r['sets']['A']} B={$r['sets']['B']} C={$r['sets']['C']}, order=abc_roll, no entry band, student results 16:00 IST on submit day.");
        $this->info("Practice mock '{$r['practice']['action']}'".($r['practice']['id'] ? " (#{$r['practice']['id']}, {$r['practice']['attempts']} attempts)" : ''));
        $this->line('Login password = roll number for all 30. GT-09/GT-10 mocks and bank questions untouched.');
        return 0;
    }
)->purpose('Create Simplify JEE batch (13001-13030) + JEE GT-10 clone mock, Sets A/B/C by roll, any-time entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:open-all-exams {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockOpenAllExams::class)->run($tenant->id, $dry);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." #{$m['id']} {$m['title']}"
                .($m['simplify'] ? ' (Simplify JEE: candidates kept)' : '')
                .": candidates {$m['candidates_before']} -> {$m['candidates_after']}"
                .($m['restored'] ? " (restored {$m['restored']} from A batch)" : '')
                .'; gates cleared: '.($m['gates_cleared'] ? implode(', ', $m['gates_cleared']) : 'none')
                ."; attempts {$m['attempts']} (untouched)");
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .'All exams: no exam date/entry band, results Immediate/posted for students. '
            .'Note: restored lists are the A batch only (earlier GT-09/GT-10 JEE had 88 incl. CVM assignees).');
        return 0;
    }
)->purpose('Open all JEE/NEET exams: clear entry+result gates, restore cleared candidate lists from A batches (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:clean-trailing-backslashes {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockQuestionNormalizer::class)->cleanTrailingBackslashesTenant($tenant->id, $dry);
        foreach ($r['tracks'] as $track => $s) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)
                .": bank {$s['bank_fields']} fields in {$s['bank_rows']} rows, imports {$s['import_fields']} fields in {$s['imports_changed']} imports");
            foreach ($s['mocks'] as $m) {
                $this->line("  mock #{$m['id']} {$m['title']}: {$m['fields']} fields cleaned, {$m['attempts']} attempts (untouched)");
            }
        }
        $this->line($dry ? 'Dry run only; nothing written.'
            : 'Trailing-backslash cleanup complete; answers and attempts untouched.');
        return 0;
    }
)->purpose('Remove stray trailing backslash artifacts from question/option/solution text in bank, mocks, imports (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:repair-question-formatting {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockQuestionFormattingRepair::class)->run($tenant->id, $dry);
        foreach ($r['tracks'] as $track => $s) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)
                .": synced from bundled {$s['synced']}, normalized {$s['normalized']}"
                .', bank rows changed '.count($s['bank']).', imports changed '.count($s['imports']));
            foreach ($s['bank'] as $b) {
                $this->line("  bank #{$b['id']} Q{$b['question']}: errors {$b['errors_before']} -> {$b['errors_after']}"
                    .($b['synced_from_bundled'] ? ' (synced from bundled paper)' : ''));
            }
            foreach ($s['mocks'] as $m) {
                $qs = collect($m['changed'])->map(fn ($c) => 'Q'.$c['question']
                    ." ({$c['errors_before']}->{$c['errors_after']}"
                    .($c['synced_from_bundled'] ? ', bundled sync' : '').')')->implode(', ');
                $this->line("  mock #{$m['id']} {$m['title']}: $qs; {$m['attempts']} attempts (untouched)");
            }
            foreach ($s['synced_options_only'] ?? [] as $note) {
                $this->line('  OPTIONS RESTORED: '.$note);
            }
            foreach ($s['skipped_answer_mismatch'] as $skip) {
                $this->warn('  SKIPPED (answer mismatch, faculty verify): '.$skip);
            }
            foreach ($s['still_flagged'] as $flag) {
                $this->warn('  STILL FLAGGED: '.$flag);
            }
        }
        foreach ($r['normalization_errors'] as $error) {
            $this->warn('Normalization error: '.$error);
        }
        $this->line($dry ? 'Dry run only; nothing written.'
            : 'Formatting repair complete; answers and attempts untouched.');
        return 0;
    }
)->purpose('Repair live question formatting: rebuild stale html, sync flagged GT questions from bundled papers (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:close-all-exams {tenant : Tenant slug or id} {--dry-run} {--reopen}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $reopen = (bool) $this->option('reopen');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockCloseAllExams::class)->run($tenant->id, $dry, $reopen);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." #{$m['id']} {$m['title']}"
                .": candidates {$m['candidates']} (kept); attempts {$m['attempts']} (untouched); entry "
                .($m['entry_closed_before'] ? 'closed' : 'open').' -> '
                .($m['entry_closed_after'] ? 'CLOSED' : 'OPEN')
                .($m['changed'] ? '' : ' (no change)'));
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .($reopen
                ? 'Entry reopened on all exams; date/time bands and result settings unchanged.'
                : 'Entry closed on all exams: no new attempt can start. In-progress attempts continue; submitted results stay visible. Reopen with --reopen.'));
        return 0;
    }
)->purpose('Close entry on all JEE/NEET exams (reversible entry_closed flag; --reopen restores open entry)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:close-all-gt {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockCloseAllGt::class)->run($tenant->id, $dry);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." GT-".str_pad($m['gt'],2,'0',STR_PAD_LEFT)
                ." #{$m['id']} {$m['title']}: attempts {$m['attempts']} (untouched); entry "
                .($m['entry_closed_before'] ? 'locked' : 'open').' -> LOCKED'
                .($m['changed'] ? '' : ' (no change)'));
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .count($r['mocks']).' GT exams, '.$r['changed'].' newly locked. '
            .'Open one-by-one in Emergency Panel > Exam Entry Locks. Faculty proofread preview still works.');
        return 0;
    }
)->purpose('Lock entry on ALL GT01-12 JEE+NEET exams (idempotent; attempts/results untouched)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-faculty-demo {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockFacultyDemo::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '').'Faculty demo user '.($r['user_created'] ? 'created' : 'exists')
            .' (#'.($r['user_id'] ?? 'new').'), password '.($r['password_reset'] ? 'reset to username' : 'already correct')
            .'; record '.($r['record_created'] ? 'created' : 'exists').' (#'.($r['record_id'] ?? 'new')
            .', roll '.\App\Services\MockFacultyDemo::ROLL.'); membership role '.$r['membership'].' (question editor only).');
        foreach (['jee', 'neet'] as $track) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track).": {$r['mocks'][$track]} mocks, "
                ."candidacy added {$r['candidacy_added'][$track]}, already present {$r['candidacy_present'][$track]}.");
        }
        $this->line('Login: Faculty/Admin tab, username and password both "studentadminsimplify". '
            .'Demo bypasses entry gates, no time limit, results/solutions always visible, excluded from results/rankings. '
            .'Shared faculty credential: it can see answers and edit questions - faculty only.');
        return 0;
    }
)->purpose('Create/update faculty demo account (student view, editor-only admin, candidate in every mock; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-principal {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $r = app(\App\Services\PrincipalDashboard::class)->seed($tenant->id, (bool) $this->option('dry-run'));
        $this->info('Principal view-only account mvmprincipal '.($r['created'] ? 'created' : 'exists').' (#'.($r['user_id'] ?? 'new').'). Login Faculty/Admin tab, username and password both mvmprincipal.');
        return 0;
    }
)->purpose('Create/update MVM principal view-only dashboard account (A school + Prime A only)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-faculty-reviewer {tenant : Tenant slug or id} {--username= : Login username} {--password= : Login password} {--name= : Faculty name} {--subject= : Physics, Chemistry, Mathematics or Biology} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        foreach (['username', 'password', 'name'] as $required) {
            if (!$this->option($required)) { $this->error("--$required is required."); return 1; }
        }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $identity = \App\Services\MockFacultyDemo::reviewerIdentity(
                $this->option('username'), $this->option('password'),
                $this->option('name'), $this->option('subject'));
            $r = app(\App\Services\MockFacultyDemo::class)->run($tenant->id, $dry, $identity);
        } catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Faculty reviewer {$identity['name']} ({$identity['username']}"
            .($identity['subject'] ? ', '.$identity['subject'] : '').') '
            .($r['user_created'] ? 'created' : 'updated').'; candidate in JEE '
            ."{$r['mocks']['jee']} mocks, NEET {$r['mocks']['neet']} mocks "
            ."(added {$r['candidacy_added']['jee']}/{$r['candidacy_added']['neet']}).");
        $this->line('Same powers as faculty demo: student view everywhere incl. hidden GT-11, no time limit, '
            .'question editor + error reports, excluded from results/rankings. Password not shown.');
        return 0;
    }
)->purpose('Create/update one faculty reviewer account (student view + editor; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:list-faculty-reviewers {tenant : Tenant slug or id}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $rows = \App\Services\MockFacultyDemo::reviewers($tenant->id);
        if (!$rows) { $this->line('No faculty reviewer accounts yet.'); return 0; }
        foreach ($rows as $r) {
            $this->line("{$r['name']} · username {$r['username']} · subject ".($r['faculty_subject'] ?? '-')
                ." · role {$r['role']} · active ".($r['active'] ? 'yes' : 'no'));
        }
        $this->line('Passwords are never listed.');
        return 0;
    }
)->purpose('List faculty reviewer/demo accounts (no passwords)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:seed-faculty-accounts {tenant : Tenant slug or id} {--count=50} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $count = max(1, min(200, (int) $this->option('count')));
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockFacultyDemo::class)->seedFaculty($tenant->id, $count, $dry);
        $this->info(($dry ? '[dry-run] ' : '')."Faculty accounts faculty1..faculty$count: "
            .count($r['created'])." created, {$r['existing']} existing (passwords and edited data preserved).");
        if ($r['created']) {
            $this->line('Initial credentials (shown once, save for handover; pattern faculty{N}@123):');
            foreach ($r['created'] as $c) $this->line("  {$c['username']},{$c['password']}");
        }
        $this->line('Edit name/emp id/school/subject/status on the admin Faculty page or via Excel upload. '
            .'Predictable initial passwords: ask faculties to keep them private; admin can reset anytime.');
        return 0;
    }
)->purpose('Seed faculty1..faculty50 reviewer accounts (idempotent, never resets existing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:open-gt11-exam-day {tenant : Tenant slug or id} {--date=2026-12-14} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt11ExamDay::class)->run($tenant->id, $dry, $this->option('date'));
        } catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach ($r['tracks'] as $track => $t) {
            $batches = collect($t['batches'])->map(fn ($n, $name) => "$name=$n")->implode(', ');
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." GT 11 mock #{$t['mock_id']}: "
                ."candidates {$t['candidates_before']} -> {$t['candidates']} "
                ."($batches, faculty={$t['faculty']}); attempts {$t['attempts']} (untouched); "
                ."entry {$r['date']} 08:00 IST onwards (no end time), entry_closed=false; "
                ."Sets A-E by roll; student marks 16:00 IST, admin immediate.");
        }
        $this->line("Other exams entry-closed: {$r['others_closed']} newly closed (rest already closed). "
            .'CVM batches not included. Questions/attempts untouched.');
        return 0;
    }
)->purpose('Open GT-11 gate exam day: A-JEE+Simplify / A-NEET + faculty, 8 AM entry, 4 PM student marks (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt11-gate-1300 {tenant : Tenant slug or id} {--dry-run} {--reopen-rest} {--only-simplify-jee}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r=app(\App\Services\MockGt11Gate1300::class)->run($tenant->id,$dry,(bool)$this->option('reopen-rest'),(bool)$this->option('only-simplify-jee')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track)." GT 11 #{$t['mock_id']} attempts {$t['attempts']} untouched; settings -> ".json_encode($t['after']));
        $this->line($r['reopen_rest'] ? 'All GT-11 entry reopened for every batch.' :
            ($r['only_simplify_jee'] ? 'Entry OPEN now ONLY for Simplify JEE (rolls 13001-13030) in JEE GT 11. A-JEE + NEET + every other exam/batch closed until --reopen-rest. Faculty/demo unaffected.' :
            'Entry closed until 2026-12-14 13:00 IST; then ONLY A - JEE(2026-27). Simplify JEE + NEET + others closed until --reopen-rest. Faculty/demo unaffected.'));
        return 0;
    }
)->purpose('GT-11 gate: closed till 1 PM then A-JEE only; --only-simplify-jee opens Simplify JEE only now; --reopen-rest reopens all');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-simplify-jee-13020 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockRenameSimplifyJee13020::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE roll {$r['roll']} record #{$r['record_id']}: "
            ."'{$r['old_name']}' -> '{$r['new_name']}' (record ".($r['record_changed'] ? 'renamed' : 'already correct')
            .', user '.($r['user_id'] ? "#{$r['user_id']} ".($r['user_changed'] ? 'renamed' : 'already correct') : 'no linked user')
            .'). Roll/password/batch/attempts untouched.');
        return 0;
    }
)->purpose('Rename Simplify JEE roll 13020 to ABIVARSHINI A (record + linked user; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-simplify-jee-13021 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockRenameSimplifyJee13021::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE roll {$r['roll']} record #{$r['record_id']}: "
            ."'{$r['old_name']}' -> '{$r['new_name']}' (record ".($r['record_changed'] ? 'renamed' : 'already correct')
            .', user '.($r['user_id'] ? "#{$r['user_id']} ".($r['user_changed'] ? 'renamed' : 'already correct') : 'no linked user')
            .'). Roll/password/batch/attempts untouched.');
        return 0;
    }
)->purpose('Rename Simplify JEE roll 13021 to HARRISH D (record + linked user; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:exam-emergency-extend {tenant : Tenant slug or id} {--minutes=5} {--violations=3} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockExamEmergencyExtend::class)->run($tenant->id,(int)$this->option('minutes'),(int)$this->option('violations'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track).": in-progress today {$t['in_progress_today']}, extended {$t['applied']}, already applied {$t['already_applied']}, mocks {$t['mocks']} (+{$r['minutes']} min deadline, +{$r['violations']} violation limit). Submitted/answers untouched.");
        return 0;
    }
)->purpose('Power-cut emergency: extend today in-progress JEE+NEET attempts deadline + violation limit (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:reopen-student {tenant : Tenant slug or id} {--roll=} {--violations=3} {--extra-minutes=10} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        if (!$this->option('roll')) { $this->error('--roll is required.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockReopenStudent::class)->run($tenant->id,(string)$this->option('roll'),(int)$this->option('violations'),(int)$this->option('extra-minutes'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        if ($r['already_reopened']) { $this->info("Roll {$r['roll']} {$r['name']} already reopened (attempt #{$r['attempt_id']}, {$r['answers']} saved answers, violation limit {$r['violation_limit']}). No change."); return 0; }
        $this->info(($dry?'[dry-run] ':'')."Reopened roll {$r['roll']} {$r['name']} JEE mock #{$r['mock_id']} attempt #{$r['attempt_id']}: {$r['answers']} saved answers kept, remaining at submit ".round($r['remaining_at_submit_seconds']/60,1)." min + extra => ".round($r['granted_seconds']/60,1)." min from now, violations {$r['violations_before']} -> limit {$r['violation_limit']}. Others untouched.");
        return 0;
    }
)->purpose('Reopen one Simplify JEE student submitted JEE attempt today: saved answers, remaining+extra time, +violations');


\Illuminate\Support\Facades\Artisan::command(
    'mock:exam-blanket-reopen {tenant : Tenant slug or id} {--violations=10} {--extra-minutes=15} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockExamBlanketReopen::class)->run($tenant->id,(int)$this->option('violations'),(int)$this->option('extra-minutes'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track).": today {$t['today']}, submitted reopened {$t['submitted_reopened']}, in-progress extended {$t['in_progress_extended']}, already applied {$t['already_applied']}, answers preserved {$t['answers_preserved']}, mocks {$t['mocks']} (+{$r['extra_minutes']} min, violation limit {$r['violations']} total for next 3h). Faculty/demo excluded.");
        return 0;
    }
)->purpose('Blanket today: reopen ALL submitted JEE+NEET attempts, +extra minutes, violation limit N total 3h (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt11-publish-1800 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockGt11Publish1800::class)->run($tenant->id,$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track)." GT 11 #{$t['mock_id']} attempts {$t['attempts']} untouched; student publish -> {$r['publish_at_ist']} post-later, admin immediate, entry unchanged ".json_encode($t['entry_before']));
        return 0;
    }
)->purpose('GT-11 JEE+NEET student marks publish 2026-12-14 18:00 IST post-later, admin immediate, entry unchanged');

\Illuminate\Support\Facades\Artisan::command(
    'staff:assign-roles {tenant : Tenant slug or id} {--create-logins : Create/link separate staff logins for creators + administrators, username=password=Emp ID lowercase} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        $r = \App\Services\StaffRoles::assignRoles($tenant->id, $dry);
        $prefix = $dry ? '[dry-run] ' : '';
        $this->info($prefix.'Schedule Creators: '.collect($r['creators'])->pluck('emp_id')->implode(', '));
        $this->info($prefix.'Owner: '.($r['owner']?->emp_id ?? 'not found'));
        $this->info($prefix.'Administrators: '.collect($r['administrators'])->pluck('emp_id')->implode(', '));
        foreach ($r['hods'] as $department => $hod) {
            $this->info($prefix."HOD {$department}: {$hod->emp_id} (initial assignment, editable in Staff directory)");
        }
        if ($r['missing']) $this->warn('Missing staff emp IDs: '.implode(', ', $r['missing']));
        if ($r['departments_without_hod']) {
            $this->warn('Departments without HOD (assign in Staff directory): '
                .implode(', ', $r['departments_without_hod']));
        }
        if ($this->option('create-logins') && !$dry) {
            $targets = collect($r['creators'])->merge($r['administrators'])
                ->unique('id')->values();
            foreach ($targets as $staff) {
                $fresh = \Illuminate\Support\Facades\DB::table('staff_members')->find($staff->id);
                $result = \App\Services\StaffRoles::createLogin($tenant->id, $fresh);
                if ($result['state'] === 'created') {
                    $this->info("Login created {$fresh->emp_id}: username {$result['username']} (password = Emp ID lowercase, separate staff login)");
                } elseif ($result['state'] === 'linked') {
                    $this->info("Login linked {$fresh->emp_id}: username {$result['username']} (password = Emp ID lowercase)");
                } elseif ($result['state'] === 'existing') {
                    $this->info("Login already linked {$fresh->emp_id}: username {$result['username']} (unchanged)");
                } else {
                    $this->warn("Username {$result['username']} taken for {$fresh->emp_id}; nothing changed.");
                }
            }
        }
        return 0;
    }
)->purpose('Assign staff roles: creators SES001/2/3/8, Owner SES008, Administrators SES013/14 + admin designation, initial HODs (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'pwa:vapid-setup',
    function () {
        // One-time, server-side only: generate the free VAPID key pair and
        // write it into .env. The private key is never printed.
        if (\App\Services\PwaPushSender::configured()) {
            $this->info('VAPID keys already set; nothing changed. Subscriptions: '
                .\App\Services\PwaPushSender::subscriptionCount());
            return 0;
        }
        $envPath = base_path('.env');
        $env = is_file($envPath) ? file_get_contents($envPath) : '';
        if (preg_match('/^VAPID_(PUBLIC|PRIVATE)_KEY=.+/m', $env)) {
            $this->error('VAPID key lines already exist in .env but config is empty; clear config cache and retry. Nothing written.');
            return 1;
        }
        $keys = \App\Services\PwaPushSender::generateKeys();
        $env = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=.*\n?/m', '', $env);
        $env = rtrim($env)."\nVAPID_PUBLIC_KEY=".$keys['public']
            ."\nVAPID_PRIVATE_KEY=".$keys['private']
            ."\nVAPID_SUBJECT=mailto:support@simplifyconnect.in\n";
        if (file_put_contents($envPath, $env) === false) {
            $this->error('Could not write .env; nothing changed.');
            return 1;
        }
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        $this->info('VAPID keys generated and saved to server .env (private key not shown). '
            .'Notifications button is now live; subscriptions so far: '
            .\App\Services\PwaPushSender::subscriptionCount());
        return 0;
    }
)->purpose('Generate free Web Push VAPID keys into server .env once (idempotent, private key never printed)');

\Illuminate\Support\Facades\Artisan::command(
    'pwa:send-alert {title : Notification title} {body : Notification body} {--url=/mock-tests : Page opened on tap} {--dry-run}',
    function () {
        $count = \App\Services\PwaPushSender::subscriptionCount();
        if (!\App\Services\PwaPushSender::configured()) {
            $this->error('VAPID keys not set yet; run pwa:vapid-setup first. Nothing sent.');
            return 1;
        }
        if ($this->option('dry-run')) {
            $this->info("[dry-run] Would send \"{$this->argument('title')}\" to {$count} subscription(s); nothing sent.");
            return 0;
        }
        $r = \App\Services\PwaPushSender::sendToAll(
            $this->argument('title'), $this->argument('body'), $this->option('url'));
        $this->info("Push alert: sent {$r['sent']}, pruned dead {$r['pruned']}, failed {$r['failed']} of {$r['total']} subscription(s).");
        return $r['failed'] > 0 && $r['sent'] === 0 && $r['total'] > 0 ? 1 : 0;
    }
)->purpose('Send a free Web Push alert to all subscribed students/faculty (dead subscriptions pruned)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:subject-time-report {tenant : Tenant slug or id} {mock : Mock title or id} {--track=jee : jee or neet}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int)$this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found'); return 1; }
        $r = app(\App\Services\MockSubjectTimeReport::class)->report($tenant, (string)$this->argument('mock'), (string)$this->option('track'));
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('JSON per-student time per subject estimated from answer-change timestamps');

\Illuminate\Support\Facades\Artisan::command(
    'mock:export-students {tenant : Tenant slug or id}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int)$this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found'); return 1; }
        $rows = app(\App\Services\MockExportStudents::class)->rows($tenant->id);
        $this->line(json_encode(['count' => count($rows), 'rows' => $rows], JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('JSON export all student records: batch, roll, name (read-only)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:regroup-students {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockRegroupStudents::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Regroup students under Simplify JEE + Prime Foundation heads with prefixed rolls (Excel 2026-12-22; backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:delete-simplify-spares {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockDeleteSimplifySpares::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Delete SIMPLIFY - 1..10 spare logins A-12169..178 + A-12233..242 (refuses if attempts exist; backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:faculty-password-empid {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockFacultyPasswordEmpid::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Set 35 staff faculty (SES001..SES035) login passwords to EMPID in small letters (username also small); shared demo unchanged (backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:restrict-gt05 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try { $r = app(\App\Services\MockGt05RestrictCandidates::class)
            ->run($tenant->id, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info('JEE GT 05 candidates '.$r['before'].' -> '.$r['after']
            .' (E-12102/E-12109/E-12204 + faculty '.$r['faculty'].'), removed '.$r['removed']
            .', attempts preserved '.$r['attempts_preserved'].($r['dry_run'] ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Restrict JEE GT-05 candidates to E-12102/E-12109/E-12204 + faculty, attempts untouched');

\Illuminate\Support\Facades\Artisan::command(
    'mock:restrict-fpot1-aa {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try { $r = app(\App\Services\MockFpot1RestrictAa::class)
            ->run($tenant->id, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info('JEE FP OT 1 candidates '.$r['before'].' -> '.$r['after']
            .' (AA '.$r['aa'].' + faculty '.$r['faculty'].'), removed '.$r['removed']
            .', attempts preserved '.$r['attempts_preserved'].($r['dry_run'] ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Restrict JEE FP OT 1 candidates to AA school only + faculty, attempts/settings untouched');

Artisan::command(
    'mock:publish-gt17 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE GT-17 (Muthu 2026-12-26): A batch only (A-JEE + A-NEET,
        // 100 students) + faculty, Sets A-E, results Post later/not
        // posted. Entry date-gated: locked until 2027-01-03 09:00 IST,
        // then open to candidates automatically. Other exams untouched
        // here; close them separately per Muthu order.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aJee = $batchIds('A - JEE(2026-27)');
        $aNeet = $batchIds('A - NEET(2026-27)');
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aJee, $aNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2027-01-03', 'start_time' => '09:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2027-01-03 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'gt17', null, null, $dry, $settings, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 17: '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (A-JEE '.count($aJee)
            .' + A-NEET '.count($aNeet).' + faculty '.count($faculty).'), '
            .($result['published']['jee'] ? 'mock #'.$result['published']['jee'] : 'mock not published')
            .', entry 2027-01-03 09:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams/attempts untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE GT-17 A batch, entry 2027-01-03 09:00 IST (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-fpot1 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE FP OT 1, Class 11 (Muthu 2027-01-03): AA (Grade 11 MVM-1,
        // 11-JEE + 11-NEET) + BB (Grade 11 MVM-2) students + faculty/demo,
        // Sets A-E by roll, results Post later/not posted. Entry
        // date-gated: locked until 2026-12-28 08:00 IST, then open to
        // candidates automatically (entry_closed=false + future
        // exam_date/start_time, same as GT-17). All OTHER JEE/NEET/Prime
        // exams entry-closed. Idempotent re-run refreshes in place.
        $batchIds = function (array $names) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->whereIn('b.name', $names)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $aa = $batchIds(['11-JEE-(2026-2027)', '11-NEET-2026-2027']);
        $bb = $batchIds(['MVM-2 GR.11 JEE (2026 - 27)', 'MVM-2 GR.11 NEET (2026 - 27)']);
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aa, $bb, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2027-01-03 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'fpot1', null, null, $dry, $settings, $candidates, 11, 'JEE FP OT 1');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['jee'] ?? null;
        // Close entry on every other JEE/NEET/Prime exam (reversible
        // entry_closed flag only; attempts/results untouched).
        $closed = 0; $already = 0;
        $examSettings = app(\App\Services\MockExamSettings::class);
        foreach (['jee_mocks', 'neet_mocks', 'prime_mocks'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            foreach (\Illuminate\Support\Facades\DB::table($table)
                ->where('tenant_id', $tenant->id)->orderBy('id')->get() as $mock) {
                if ($table === 'jee_mocks' && $mockId && (int) $mock->id === (int) $mockId) continue;
                $before = $examSettings->get($mock);
                if (!empty($before['entry_closed'])) { $already++; continue; }
                $closed++;
                if (!$dry) {
                    \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                        'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $this->info('JEE FP OT 1 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (AA '.count($aa)
            .' + BB '.count($bb).' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry 2026-12-28 08:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other JEE/NEET/Prime exams entry-closed: '.$closed
            .($dry ? ' would be newly closed' : ' newly closed')
            .' ('.$already.' already closed); attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE FP OT 1 Class 11 AA+BB, entry 2026-12-28 08:00 IST, close other exams (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-neet-fpot1 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // NEET FP OT 1, Class 11 (Muthu 2027-01-03): AA NEET only
        // (11-NEET-2026-2027, 35) + faculty/demo (36) = 71, Sets A-E
        // by roll, results Post later/not posted. Entry date-gated:
        // locked until 2026-12-28 08:00 IST, then open to candidates
        // automatically (entry_closed=false + future exam_date/
        // start_time, same as JEE FP OT 1). All OTHER NEET/JEE/Prime
        // exams entry-closed EXCEPT JEE FP OT 1, which stays open
        // (its own date gate still applies). Idempotent re-run
        // refreshes in place.
        $aaNeet = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->where('b.name', '11-NEET-2026-2027')
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aaNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2027-01-03 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'fpot1', null, null, $dry, $settings, $candidates, 11, 'NEET FP OT 1');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['neet'] ?? null;
        // Close entry on every other NEET/JEE/Prime exam (reversible
        // entry_closed flag only; attempts/results untouched), except
        // JEE FP OT 1 (grade 11), which is preserved open.
        $closed = 0; $already = 0; $preserved = 0;
        $examSettings = app(\App\Services\MockExamSettings::class);
        foreach (['neet_mocks', 'jee_mocks', 'prime_mocks'] as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            foreach (\Illuminate\Support\Facades\DB::table($table)
                ->where('tenant_id', $tenant->id)->orderBy('id')->get() as $mock) {
                if ($table === 'neet_mocks' && $mockId && (int) $mock->id === (int) $mockId) continue;
                $before = $examSettings->get($mock);
                if ($table === 'jee_mocks' && $mock->title === 'JEE FP OT 1'
                    && (int) $mock->grade === 11) {
                    $preserved++;
                    if (!empty($before['entry_closed']) && !$dry) {
                        \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                            'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                            'updated_at' => now(),
                        ]);
                    }
                    continue;
                }
                if (!empty($before['entry_closed'])) { $already++; continue; }
                $closed++;
                if (!$dry) {
                    \Illuminate\Support\Facades\DB::table($table)->where('id', $mock->id)->update([
                        'settings' => json_encode(array_merge($before, ['entry_closed' => true])),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
        $this->info('NEET FP OT 1 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['neet']}, updated {$result['updated']['neet']}, "
            .'candidates '.count($candidates).' (AA NEET '.count($aaNeet)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry 2026-12-28 08:00 IST (locked before), results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other NEET/JEE/Prime exams entry-closed: '.$closed
            .($dry ? ' would be newly closed' : ' newly closed')
            .' ('.$already.' already closed); JEE FP OT 1 preserved open: '.$preserved
            .'; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish NEET FP OT 1 Class 11 AA NEET+faculty, entry 2026-12-28 08:00 IST, close other exams except JEE FP OT 1 (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-neet-fpot2 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // NEET FP OT 2, Class 11 (Muthu 2026-12-28): AA NEET only
        // + faculty/demo, Sets A-E by roll, results Post later/not
        // posted, entry LOCKED (entry_closed=true) for faculty
        // proofread first; open only on Muthu's order. Other exams
        // untouched (live exam running). Idempotent.
        $aaNeet = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->where('b.name', '11-NEET-2026-2027')
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aaNeet, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-29', 'start_time' => '08:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2027-01-03 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['neet'], 'fpot2', null, null, $dry, $settings, $candidates, 11, 'NEET FP OT 2');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['neet'] ?? null;
        $this->info('NEET FP OT 2 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['neet']}, updated {$result['updated']['neet']}, "
            .'candidates '.count($candidates).' (AA NEET '.count($aaNeet)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry LOCKED, exam_date 2026-12-29, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams untouched; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish NEET FP OT 2 Class 11 AA NEET+faculty, entry LOCKED for faculty proofread (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-jee-fpot2 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // JEE FP OT 2, Class 11 (Muthu 2026-12-29): AA only
        // (11-JEE + 11-NEET) + faculty/demo, Sets A-E by roll,
        // results Post later/not posted, entry LOCKED initially;
        // open only on Muthu's order. Other exams untouched.
        $aa = \Illuminate\Support\Facades\DB::table('student_records as s')
            ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
            ->join('branches as br', 'br.id', '=', 'b.branch_id')
            ->where('br.tenant_id', $tenant->id)
            ->whereIn('b.name', ['11-JEE-(2026-2027)', '11-NEET-2026-2027'])
            ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $candidates = array_values(array_unique(array_merge($aa, $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => '2026-12-29', 'start_time' => '00:00', 'end_time' => null,
            'entry_batch_rules' => [],
            'result_mode' => 'later', 'result_posted' => false,
            'result_publish_mode' => null, 'result_publish_at' => Carbon::parse('2027-01-03 16:00', 'Asia/Kolkata')];
        try {
            $result = app(\App\Services\MockGtPaperPublisher::class)
                ->publish($tenant->id, ['jee'], 'fpot2', null, null, $dry, $settings, $candidates, 11, 'JEE FP OT 2');
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $mockId = $result['published']['jee'] ?? null;
        $this->info('JEE FP OT 2 (Class 11): '.($dry ? 'dry run, ' : '')
            ."bank inserted {$result['inserted']['jee']}, updated {$result['updated']['jee']}, "
            .'candidates '.count($candidates).' (AA '.count($aa)
            .' + faculty '.count($faculty).'), '
            .($mockId ? 'mock #'.$mockId : 'mock not published')
            .', entry LOCKED, exam_date 2026-12-29, results Post later/not posted, Sets A-E');
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->line('Other exams untouched; attempts/results untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Publish JEE FP OT 2 Class 11 AA+faculty, entry LOCKED (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-prime-ot08 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        foreach (app(\App\Services\PrimeOt08Publisher::class)->publish($tenant->id, $dry) as $r) {
            $this->info($r['title'].': '.($dry ? 'dry run, ' : '').$r['questions'].'Q, candidates '.$r['candidates'].' ('.$r['batch'].' + faculty)'
                .', entry LOCKED, results Post later, 5+75 min, +1/0, Sets A-E, FACULTY KEY PENDING');
        }
        $this->line('Answer key pending (blank in source); do not open until faculty key verified.');
        return 0;
    }
)->purpose('Publish SPF PRIME OT-08 Gr6-10 entry locked (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:prime-clean-candidates {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $rows = app(\App\Services\PrimeCleanCandidates::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach ($rows as $r) $this->info($r['title'].' ('.$r['batch'].'): candidates '
            .$r['before'].' -> '.$r['after'].' (removed '.$r['removed'].', added '.$r['added'].')'
            .($dry ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Prime OT-08 candidates: keep only grade F-batch students, remove faculty/demo/other (idempotent)');



\Illuminate\Support\Facades\Artisan::command(
    'mock:round-integer-answers {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $r = app(\App\Services\MockRoundIntegerAnswers::class)->run($tenant->id, $dry);
        foreach ($r['changes'] as $c) $this->info(strtoupper($c['track']).' '.$c['where']
            .' Q'.($c['q'] ?? '?').': '.$c['from'].' -> '.$c['to'].($dry ? ' [dry run]' : ''));
        $this->info(count($r['changes']).' numerical answers rounded to nearest integer'
            .($dry ? ' (dry run, nothing written)' : ', '.$r['recalculated'].' submitted attempt scores recalculated').'.');
        return 0;
    }
)->purpose('Round every decimal integer/numerical answer to nearest integer in live mocks+bank, recalc scores (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt13-schedule {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockGt13Schedule::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $s = $r['settings_after'];
        $this->info('JEE GT 13 schedule'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']}, date {$s['exam_date']}, entry from {$s['start_time']} IST"
            .', entry end none, allowed batch Simplify JEE only, results post-later '
            .\Illuminate\Support\Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('Y-m-d H:i').' IST'
            .", {$r['reading_minutes']}+{$r['writing_minutes']} min, Sets A-E, candidates {$r['candidates']}"
            .', entry '.($r['entry_open_now'] ? 'OPEN' : 'LOCKED now'));
        $this->line('Verified settings: '.json_encode($s));
        $this->line('Questions/candidates/attempts/other exams untouched; faculty proofread preview anytime.');
        return 0;
    }
)->purpose('Schedule JEE GT-13 Mon 2026-12-21 13:00 Simplify JEE only, results 18:00, entry locked (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt02-seven-students {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockGt02SevenStudents::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} '{$st['old_name']}' -> '{$st['new_name']}' (record #{$st['record_id']} "
                .($st['record_changed'] ? 'renamed' : 'already correct')
                .', user '.($st['user_id'] ? "#{$st['user_id']} ".($st['user_changed'] ? 'renamed' : 'already correct') : 'no linked user').')');
        }
        $this->info('JEE GT 02'.($dry ? ' (dry run)' : '')
            .": mock #{$r['gt02']['mock_id']}, candidates {$r['gt02']['candidates']}"
            .' (added '.count($r['gt02']['added']).'), GT-13 candidates '.$r['gt13']['candidates']
            .' (added '.count($r['gt13']['added']).')'
            .", Sun 2026-12-20 entry from 08:00 IST no end, ONLY rolls "
            .implode(',', array_keys(\App\Services\MockGt02SevenStudents::STUDENTS))
            .", results IMMEDIATE, {$r['reading_minutes']}+{$r['writing_minutes']} min, Sets A-E"
            .", allowed entry state now: {$r['allowed_entry_state_now']}");
        $this->line('Verified settings: '.json_encode($r['settings_after']));
        $this->line('GT-13 schedule/entry, GT-01 and other exams untouched; faculty proofread bypass anytime.');
        return 0;
    }
)->purpose('Name rolls 13022-13028, JEE GT-02 Sun 2026-12-20 08:00 only those 7, results immediate (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:add-simplify-jee-three {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        try { $r = app(\App\Services\MockAddSimplifyJeeThree::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} {$st['name']}"
                .($st['record_id'] ? " (record #{$st['record_id']})" : '')
                .": {$st['action']}, login {$st['login']}");
        }
        foreach ($r['papers'] as $p) {
            $this->info("{$p['title']} mock #{$p['mock_id']}: candidates {$p['candidates']}"
                .' ('.($dry ? 'would add ' : 'added ').$p['candidates_added'].')');
        }
        foreach ($r['gates'] as $g) {
            $fmt = fn (array $x) => 'entry_closed='.($x['entry_closed'] ? 'yes' : 'no')
                .' date='.($x['exam_date'] ?? '-').' '.($x['start_time'] ?? '-')
                .' rolls='.($x['roll_rules_rolls'] ? implode(',', $x['roll_rules_rolls']) : 'none')
                .' result='.($x['result_mode'] ?? '-')
                .' violation_limits='.($x['violation_roll_limits'] ? json_encode($x['violation_roll_limits']) : 'none');
            $this->info("{$g['title']} gate: ".$fmt($g['before']).' -> '.$fmt($g['after'])
                .($g['changed'] ? '' : ' (already set)'));
        }
        $this->line($dry ? 'Dry run only: nothing written.'
            : 'GT-01 entry unchanged open for all; GT-02/03/04 open only for 13031-13033; rolls 13031-13033 violation limit 10 total on GT-01..GT-04, others 3; GT-05..GT-14 unchanged locked; results unchanged.');
        return 0;
    }
)->purpose('Add Simplify JEE 13031-13033 named + 13034-13038 spare seats, candidates JEE GT 01-14, GT-02/03/04 open only for 13031-13033, violation limit 10 for them on GT-01..04 (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:refresh-gt02 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // Refresh bundled GT-02 questions in place ONLY: settings null
        // preserves the Sun 20 Dec 08:00 rolls-13022-28-only immediate-
        // results schedule, and the existing candidate list is passed
        // back unchanged (attempts/seed/mock id preserved by publisher).
        $existing = \Illuminate\Support\Facades\DB::table('jee_mocks')
            ->where('tenant_id', $tenant->id)->where('title', 'JEE GT 02')->where('grade', 12)
            ->orderBy('id')->first();
        if (!$existing) { $this->error('JEE GT 02 mock not found; nothing refreshed.'); return 1; }
        $candidates = array_map('intval', json_decode($existing->candidates, true) ?: []);
        try {
            $r = app(\App\Services\MockGtPaperPublisher::class)->publish(
                $tenant->id, ['jee'], 'gt02', null, null, $dry, null, $candidates);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $after = \Illuminate\Support\Facades\DB::table('jee_mocks')->where('id', $existing->id)->first();
        $this->info('JEE GT 02 refresh'.($dry ? ' (dry run)' : '')
            .": mock #{$existing->id}, bank inserted {$r['inserted']['jee']}, updated {$r['updated']['jee']}"
            .', candidates '.count($candidates).' preserved');
        $this->line('Settings preserved: '.($after->settings ?? ''));
        $this->line('Schedule/candidates/attempts/other exams untouched.');
        return 0;
    }
)->purpose('Refresh JEE GT-02 bundled questions preserving schedule/candidates (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:reset-gt02-seven {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockGt02ResetSeven::class)->run($tenant->id, $dry); }
        catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        foreach ($r['students'] as $st) {
            $this->info("{$st['roll']} {$st['name']} (record #{$st['record_id']}): {$st['status']}, answered {$st['answered']}");
        }
        $sum = fn (array $s) => 'entry_closed='.(!empty($s['entry_closed']) ? 'yes' : 'no')
            .' exam='.($s['exam_date'] ?? '-').' '.($s['start_time'] ?? '-')
            .' result_mode='.($s['result_mode'] ?? '-')
            .' batch_rules='.(empty($s['entry_batch_rules']) ? 'none' : implode(',', array_keys($s['entry_batch_rules'])))
            .' roll_rules='.(empty($s['entry_roll_rules']['rolls']) ? 'none' : implode(',', $s['entry_roll_rules']['rolls']));
        $this->info('JEE GT 02 reset'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']}, jee_attempts ".($dry ? 'to delete ' : 'deleted ').$r['attempts_to_delete']
            .', mock_answer_changes '.($dry ? 'to delete ' : 'deleted ').$r['answer_changes_to_delete']
            .", attempts remaining on mock {$r['attempts_remaining']} (faculty/others untouched)");
        $this->line('Settings before: '.$sum($r['settings_before']));
        $this->line('Settings after:  '.$sum($r['settings_after']));
        $this->line($dry ? 'Dry run only: nothing written.'
            : 'Entry CLOSED (postponed) until rescheduled; questions/candidates/seed/rules/results preserved; GT-13/GT-01 untouched.');
        return 0;
    }
)->purpose('Reset JEE GT-02 rolls 13022-13028 attempts (exam postponed), close entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:refresh-all-gt {tenant : Tenant slug or id} {--dry-run} {--only= : e.g. jee-gt01,neet-gt01}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));
        // Refresh bundled questions in place ONLY, every existing GT mock:
        // settings null preserves entry/results/schedule, the existing
        // candidate list is passed back unchanged, mock id/seed/attempts
        // are preserved by the publisher. Missing mocks are reported and
        // skipped, never created (creating one could open a locked paper).
        $papers = [];
        foreach (range(1, 15) as $n) { $papers[] = ['jee', sprintf('gt%02d', $n)]; }
        foreach (range(1, 12) as $n) { $papers[] = ['neet', sprintf('gt%02d', $n)]; }
        $failures = 0;
        foreach ($papers as [$track, $gt]) {
            if ($only && !in_array($track.'-'.$gt, $only, true)) { continue; }
            $title = strtoupper($track).' GT '.substr($gt, 2);
            $existing = \Illuminate\Support\Facades\DB::table($track.'_mocks')
                ->where('tenant_id', $tenant->id)->where('title', $title)->where('grade', 12)
                ->orderBy('id')->first();
            if (!$existing) {
                $this->warn("$title: MISSING mock, skipped (not created).");
                $failures++;
                continue;
            }
            $candidates = array_map('intval', json_decode($existing->candidates, true) ?: []);
            $settings = json_decode((string) $existing->settings, true) ?: [];
            $attempts = \Illuminate\Support\Facades\DB::table($track.'_attempts')
                ->where($track.'_mock_id', $existing->id)->count();
            $summary = 'entry_closed='.(!empty($settings['entry_closed']) ? 'yes' : 'no')
                .' exam='.($settings['exam_date'] ?? '-').' '.($settings['start_time'] ?? '-')
                .' result_mode='.($settings['result_mode'] ?? '-')
                .' result_posted='.(!empty($settings['result_posted']) ? 'yes' : 'no')
                .' batch_rules='.(empty($settings['entry_batch_rules']) ? 'none' : implode(',', array_keys($settings['entry_batch_rules'])))
                .' roll_rules='.(empty($settings['entry_roll_rules']['rolls']) ? 'none' : implode(',', $settings['entry_roll_rules']['rolls']));
            try {
                $r = app(\App\Services\MockGtPaperPublisher::class)->publish(
                    $tenant->id, [$track], $gt, null, null, $dry, null, $candidates);
            } catch (\Throwable $exception) {
                $this->error("$title: ".$exception->getMessage());
                $failures++;
                continue;
            }
            $after = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('id', $existing->id)->first();
            $unchanged = ($after->settings ?? null) === $existing->settings
                && ($after->candidates ?? null) === $existing->candidates
                && ($after->seed ?? null) === $existing->seed;
            $this->info("$title refresh".($dry ? ' (dry run)' : '')
                .": mock #{$existing->id}, bank inserted {$r['inserted'][$track]}, updated {$r['updated'][$track]}"
                .', candidates '.count($candidates).", attempts $attempts, $summary"
                .', settings/candidates/seed '.($unchanged ? 'UNCHANGED' : 'CHANGED!'));
            if (!$unchanged) { $failures++; }
        }
        $this->line($dry ? 'Dry run only: nothing written.' : 'Refresh complete.');
        return $failures ? 1 : 0;
    }
)->purpose('Refresh all existing GT mocks from bundled papers preserving settings/candidates/attempts (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-gt12-q27 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt12Q27Fix::class)->run($tenant->id, $dry);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 12 Q27 fix'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']} ".($r['mock_changed'] ? 'option C + answer C applied' : 'already fixed')
            .", bank rows changed {$r['bank_changed']}"
            .'. Candidates/settings/attempts/other questions untouched.');
        return 0;
    }
)->purpose('Fix GT-12 JEE Q27 option C = A-III, B-IV, C-I, D-II, answer C (idempotent, audited)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-gt06-maths-keys {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt06MathsKeyFix::class)->run($tenant->id, $dry);
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->info('JEE GT 06 maths keys Q54/Q57'.($dry ? ' (dry run)' : '')
            .": mock #{$r['mock_id']} ".($r['mock_changed'] ? 'answers C->B applied' : 'already fixed')
            .", bank rows changed {$r['bank_changed']}"
            .", submitted attempts rescored {$r['rescored']}"
            .'. Candidates/settings/answers/other questions untouched.');
        foreach ($r['score_changes'] as $change) {
            $this->line("  attempt #{$change['attempt_id']}: {$change['from']} -> {$change['to']}");
        }
        return 0;
    }
)->purpose('Fix GT-06 JEE maths Q54 (x+y+z=5) and Q57 (coeff 3360) keys to B and rescore submitted attempts (idempotent, audited)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:publish-gt-library {tenant : Tenant slug or id} {--papers= : Comma list e.g. jee-gt01,neet-gt03; default all GT01-08 both tracks} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        // Home self-test library GT01-08 (Muthu 2026-12-15): entry OPEN,
        // immediate results/solutions, Sets A-E by roll. GT09-11 entry
        // opened by mock:publish-gt12; GT-12 stays locked on top.
        $batchIds = function (string $name) use ($tenant) {
            return \Illuminate\Support\Facades\DB::table('student_records as s')
                ->join('academic_batches as b', 'b.id', '=', 's.academic_batch_id')
                ->join('branches as br', 'br.id', '=', 'b.branch_id')
                ->where('br.tenant_id', $tenant->id)->where('b.name', $name)
                ->orderBy('s.id')->pluck('s.id')->map(fn ($i) => (int) $i)->all();
        };
        $faculty = \App\Services\MockFacultyDemo::demoRecordIds($tenant->id);
        $jeeCandidates = array_values(array_unique(array_merge(
            $batchIds('A - JEE(2026-27)'),
            $batchIds(\App\Support\MockClassEligibility::SIMPLIFY_JEE_BATCH), $faculty)));
        $neetCandidates = array_values(array_unique(array_merge(
            $batchIds('A - NEET(2026-27)'), $faculty)));
        $settings = ['order' => 'abcde_roll', 'entry_closed' => true,
            'exam_date' => null, 'start_time' => null, 'end_time' => null,
            'entry_batch_rules' => null, 'result_mode' => 'immediate',
            'result_posted' => true, 'result_publish_mode' => null,
            'result_publish_at' => Carbon::parse('2027-01-03 16:00', 'Asia/Kolkata')];
        $papers = $this->option('papers')
            ? array_map('trim', explode(',', $this->option('papers')))
            : collect(range(1, 8))->flatMap(fn ($n) => ['jee-gt0'.$n, 'neet-gt0'.$n])->all();
        foreach ($papers as $paper) {
            if (!preg_match('/^(jee|neet)-(gt0[1-8])$/', $paper, $m)) {
                $this->error("Bad paper $paper (want jee-gt01..neet-gt08)"); return 1;
            }
            [, $track, $gt] = $m;
            try {
                $result = app(\App\Services\MockGtPaperPublisher::class)->publish(
                    $tenant->id, [$track], $gt, null, null, $dry, $settings,
                    $track === 'jee' ? $jeeCandidates : $neetCandidates);
            } catch (\Throwable $exception) { $this->error("$paper: ".$exception->getMessage()); return 1; }
            $this->info(strtoupper($track).' '.strtoupper($gt).': '.($dry ? 'dry run, ' : '')
                ."bank inserted {$result['inserted'][$track]}, updated {$result['updated'][$track]}, "
                .'candidates '.$result['candidates'][$track].', '
                .($result['published'][$track] ? 'mock #'.$result['published'][$track] : 'mock not published')
                .', entry OPEN self-test, immediate results');
            foreach ($result['warnings'] as $warning) $this->warn($warning);
        }
        $this->line('Attempts of other exams untouched; GT-12 remains locked.');
        return 0;
    }
)->purpose('Publish GT01-08 JEE+NEET home self-test library, entry open (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:normalize-questions {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) {
            $this->error('Tenant not found.');

            return 1;
        }
        $dryRun = (bool) $this->option('dry-run');
        if (!$dryRun) {
            $this->warn('Take an external production DB backup before running for real; this command does not back up.');
        }
        $report = app(\App\Services\MockQuestionNormalizer::class)->normalizeTenant($tenant->id, $dryRun);
        foreach ($report['tracks'] as $track => $stats) {
            $this->info(strtoupper($track).($dryRun ? ' (dry run)' : '')
                .": bank changed {$stats['bank_changed']}, imports changed {$stats['imports_changed']}, "
                ."normalization errors {$stats['errors']}, attempts on changed mocks {$stats['attempts_on_changed_mocks']}");
            foreach ($stats['mocks'] as $mock) {
                $this->line("  mock #{$mock['id']} {$mock['title']}: {$mock['changed']} questions changed, {$mock['attempts']} attempts already started (attempts untouched; answer remapping affects future scoring)");
            }
        }
        $this->line($dryRun ? 'Dry run only; nothing written.' : 'Normalization complete; attempts were not touched.');

        return 0;
    }
)->purpose('Apply fixed Assertion/Reason options and logical match display to bank, mocks and imports (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-a-batches {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        foreach (app(\App\Services\MockBatchRename::class)->run($tenant->id, $dry) as $old => $r) {
            $this->info(($dry ? '[dry-run] ' : '')."$old -> {$r['new']}: {$r['batches']} batch(es), {$r['students']} students, {$r['conflicts_skipped']} conflict(s) skipped, {$r['label_updates']} label update(s). Nothing deleted.");
        }
        return 0;
    }
)->purpose('Rename 12JEE/12NEET batches to A - JEE/A - NEET (idempotent, deletes nothing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:fix-a-rosters {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockRosterFix::class)->run($tenant->id, $dry);
        $this->info(($dry ? '[dry-run] ' : '')."Removed NEET A 12109 Niranjan M: {$r['removed_neet_12109']} "
            ."(from {$r['removed_from_mocks']} NEET mocks). JEE 12109 kept.");
        foreach (['jee', 'neet'] as $t) {
            $this->info(strtoupper($t).": SIMPLIFY 1-10 added {$r['added'][$t]}, already present {$r['existing'][$t]}, "
                .", candidate seats added {$r['candidates_added'][$t]}, logins repaired ".($r['repaired'][$t] ?? 0)." across mocks [".implode(', ', $r['mocks'][$t]).'].');
        }
        $this->line('SIMPLIFY spare-seat login password = roll number (works directly, no must-change). Question data untouched.');
        return 0;
    }
)->purpose('Remove wrong NEET 12109, add SIMPLIFY 1-10 to A JEE/NEET + GT-09/GT-10 candidates (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:set-gt09-schedule {tenant : Tenant slug or id} {--date=2026-12-10} {--start=09:00} {--end=13:00} {--result-at=2026-12-10 16:00} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $patch = ['exam_date' => $this->option('date') ?: null,
            'start_time' => $this->option('start') ?: null,
            'end_time' => $this->option('end') ?: null,
            'result_publish_at' => $this->option('result-at')
                ? \Illuminate\Support\Carbon::parse($this->option('result-at'), $tenant->timezone ?? 'Asia/Kolkata')->utc()->toIso8601String()
                : null,
            'result_mode' => 'later', 'result_posted' => false];
        if ((bool) $patch['start_time'] xor (bool) $patch['end_time']) {
            $this->error('Set both --start and --end, or neither.'); return 1;
        }
        foreach (['jee', 'neet'] as $track) {
            $mocks = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->where('title', 'like', '%GT 09%')->orWhere('title', 'like', '%GT-09%'))
                ->get(['id', 'title']);
            foreach ($mocks as $m) {
                $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." {$m->title} (#{$m->id}): date {$patch['exam_date']}"
                    .($patch['start_time'] ? ", entry {$patch['start_time']}-{$patch['end_time']}" : ', open all day')
                    .($patch['result_publish_at'] ? ", results {$patch['result_publish_at']}" : ', result mode unchanged'));
                if (!$dry) app(\App\Services\MockExamSettings::class)->update($track, $tenant->id, $m->id, $patch);
            }
            if ($mocks->isEmpty()) $this->warn(strtoupper($track).' GT 09 mock not found.');
        }
        return 0;
    }
)->purpose('Set GT-09 schedule (default 2026-12-10, entry 09:00-13:00 IST, student results 16:00 IST; admin immediate)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:set-gt10-abc-sets {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $settings = app(\App\Services\MockExamSettings::class);
        foreach (['jee', 'neet'] as $track) {
            $mocks = \Illuminate\Support\Facades\DB::table($track.'_mocks')->where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->where('title', 'like', '%GT 10%')->orWhere('title', 'like', '%GT-10%'))
                ->get();
            foreach ($mocks as $m) {
                $map = $settings->abcAssignments($m);
                $counts = ['A' => 0, 'B' => 0, 'C' => 0];
                foreach ($map as $a) $counts[$a['set']]++;
                $first = collect($map)->sortBy('position')->take(6)
                    ->map(fn ($a) => $a['roll'].'='.$a['set'])->implode(', ');
                $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." {$m->title} (#{$m->id}): order=abc_roll"
                    ." (Sets A/B/C by roll) A={$counts['A']} B={$counts['B']} C={$counts['C']}; first: $first");
                if (!$dry) $settings->update($track, $tenant->id, $m->id, ['order' => 'abc_roll']);
            }
            if ($mocks->isEmpty()) $this->warn(strtoupper($track).' GT 10 mock not found.');
        }
        $this->line('Existing attempts keep their stored paper set; only new attempts get A/B/C by roll.');
        return 0;
    }
)->purpose('Set GT-10 JEE+NEET to Sets A/B/C by consecutive roll numbers');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-simplify-jee {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockSimplifyJee::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE batch #{$r['batch_id']}".($r['batch_created'] ? ' (created)' : ' (exists)')
            .": students added {$r['added']}, existing {$r['existing']}, logins repaired {$r['repaired']}.");
        $this->info(($dry ? '[dry-run] ' : '')."Mock '{$r['mock_id']}' ".\App\Services\MockSimplifyJee::MOCK_TITLE
            .($r['mock_created'] ? ' (created)' : ' (updated)').": {$r['mock_questions']} questions, {$r['candidates']} candidates, "
            ."sets A={$r['sets']['A']} B={$r['sets']['B']} C={$r['sets']['C']}, order=abc_roll, no entry band, student results 16:00 IST on submit day.");
        $this->info("Practice mock '{$r['practice']['action']}'".($r['practice']['id'] ? " (#{$r['practice']['id']}, {$r['practice']['attempts']} attempts)" : ''));
        $this->line('Login password = roll number for all 30. GT-09/GT-10 mocks and bank questions untouched.');
        return 0;
    }
)->purpose('Create Simplify JEE batch (13001-13030) + JEE GT-10 clone mock, Sets A/B/C by roll, any-time entry (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:open-all-exams {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockOpenAllExams::class)->run($tenant->id, $dry);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." #{$m['id']} {$m['title']}"
                .($m['simplify'] ? ' (Simplify JEE: candidates kept)' : '')
                .": candidates {$m['candidates_before']} -> {$m['candidates_after']}"
                .($m['restored'] ? " (restored {$m['restored']} from A batch)" : '')
                .'; gates cleared: '.($m['gates_cleared'] ? implode(', ', $m['gates_cleared']) : 'none')
                ."; attempts {$m['attempts']} (untouched)");
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .'All exams: no exam date/entry band, results Immediate/posted for students. '
            .'Note: restored lists are the A batch only (earlier GT-09/GT-10 JEE had 88 incl. CVM assignees).');
        return 0;
    }
)->purpose('Open all JEE/NEET exams: clear entry+result gates, restore cleared candidate lists from A batches (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:clean-trailing-backslashes {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockQuestionNormalizer::class)->cleanTrailingBackslashesTenant($tenant->id, $dry);
        foreach ($r['tracks'] as $track => $s) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)
                .": bank {$s['bank_fields']} fields in {$s['bank_rows']} rows, imports {$s['import_fields']} fields in {$s['imports_changed']} imports");
            foreach ($s['mocks'] as $m) {
                $this->line("  mock #{$m['id']} {$m['title']}: {$m['fields']} fields cleaned, {$m['attempts']} attempts (untouched)");
            }
        }
        $this->line($dry ? 'Dry run only; nothing written.'
            : 'Trailing-backslash cleanup complete; answers and attempts untouched.');
        return 0;
    }
)->purpose('Remove stray trailing backslash artifacts from question/option/solution text in bank, mocks, imports (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:repair-question-formatting {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockQuestionFormattingRepair::class)->run($tenant->id, $dry);
        foreach ($r['tracks'] as $track => $s) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)
                .": synced from bundled {$s['synced']}, normalized {$s['normalized']}"
                .', bank rows changed '.count($s['bank']).', imports changed '.count($s['imports']));
            foreach ($s['bank'] as $b) {
                $this->line("  bank #{$b['id']} Q{$b['question']}: errors {$b['errors_before']} -> {$b['errors_after']}"
                    .($b['synced_from_bundled'] ? ' (synced from bundled paper)' : ''));
            }
            foreach ($s['mocks'] as $m) {
                $qs = collect($m['changed'])->map(fn ($c) => 'Q'.$c['question']
                    ." ({$c['errors_before']}->{$c['errors_after']}"
                    .($c['synced_from_bundled'] ? ', bundled sync' : '').')')->implode(', ');
                $this->line("  mock #{$m['id']} {$m['title']}: $qs; {$m['attempts']} attempts (untouched)");
            }
            foreach ($s['synced_options_only'] ?? [] as $note) {
                $this->line('  OPTIONS RESTORED: '.$note);
            }
            foreach ($s['skipped_answer_mismatch'] as $skip) {
                $this->warn('  SKIPPED (answer mismatch, faculty verify): '.$skip);
            }
            foreach ($s['still_flagged'] as $flag) {
                $this->warn('  STILL FLAGGED: '.$flag);
            }
        }
        foreach ($r['normalization_errors'] as $error) {
            $this->warn('Normalization error: '.$error);
        }
        $this->line($dry ? 'Dry run only; nothing written.'
            : 'Formatting repair complete; answers and attempts untouched.');
        return 0;
    }
)->purpose('Repair live question formatting: rebuild stale html, sync flagged GT questions from bundled papers (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:close-all-exams {tenant : Tenant slug or id} {--dry-run} {--reopen}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        $reopen = (bool) $this->option('reopen');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockCloseAllExams::class)->run($tenant->id, $dry, $reopen);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." #{$m['id']} {$m['title']}"
                .": candidates {$m['candidates']} (kept); attempts {$m['attempts']} (untouched); entry "
                .($m['entry_closed_before'] ? 'closed' : 'open').' -> '
                .($m['entry_closed_after'] ? 'CLOSED' : 'OPEN')
                .($m['changed'] ? '' : ' (no change)'));
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .($reopen
                ? 'Entry reopened on all exams; date/time bands and result settings unchanged.'
                : 'Entry closed on all exams: no new attempt can start. In-progress attempts continue; submitted results stay visible. Reopen with --reopen.'));
        return 0;
    }
)->purpose('Close entry on all JEE/NEET exams (reversible entry_closed flag; --reopen restores open entry)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:close-all-gt {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockCloseAllGt::class)->run($tenant->id, $dry);
        foreach ($r['mocks'] as $m) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($m['track'])." GT-".str_pad($m['gt'],2,'0',STR_PAD_LEFT)
                ." #{$m['id']} {$m['title']}: attempts {$m['attempts']} (untouched); entry "
                .($m['entry_closed_before'] ? 'locked' : 'open').' -> LOCKED'
                .($m['changed'] ? '' : ' (no change)'));
        }
        $this->line(($dry ? 'Dry run only; nothing written. ' : '')
            .count($r['mocks']).' GT exams, '.$r['changed'].' newly locked. '
            .'Open one-by-one in Emergency Panel > Exam Entry Locks. Faculty proofread preview still works.');
        return 0;
    }
)->purpose('Lock entry on ALL GT01-12 JEE+NEET exams (idempotent; attempts/results untouched)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-faculty-demo {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockFacultyDemo::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '').'Faculty demo user '.($r['user_created'] ? 'created' : 'exists')
            .' (#'.($r['user_id'] ?? 'new').'), password '.($r['password_reset'] ? 'reset to username' : 'already correct')
            .'; record '.($r['record_created'] ? 'created' : 'exists').' (#'.($r['record_id'] ?? 'new')
            .', roll '.\App\Services\MockFacultyDemo::ROLL.'); membership role '.$r['membership'].' (question editor only).');
        foreach (['jee', 'neet'] as $track) {
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track).": {$r['mocks'][$track]} mocks, "
                ."candidacy added {$r['candidacy_added'][$track]}, already present {$r['candidacy_present'][$track]}.");
        }
        $this->line('Login: Faculty/Admin tab, username and password both "studentadminsimplify". '
            .'Demo bypasses entry gates, no time limit, results/solutions always visible, excluded from results/rankings. '
            .'Shared faculty credential: it can see answers and edit questions - faculty only.');
        return 0;
    }
)->purpose('Create/update faculty demo account (student view, editor-only admin, candidate in every mock; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-principal {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $r = app(\App\Services\PrincipalDashboard::class)->seed($tenant->id, (bool) $this->option('dry-run'));
        $this->info('Principal view-only account mvmprincipal '.($r['created'] ? 'created' : 'exists').' (#'.($r['user_id'] ?? 'new').'). Login Faculty/Admin tab, username and password both mvmprincipal.');
        return 0;
    }
)->purpose('Create/update MVM principal view-only dashboard account (A school + Prime A only)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:create-faculty-reviewer {tenant : Tenant slug or id} {--username= : Login username} {--password= : Login password} {--name= : Faculty name} {--subject= : Physics, Chemistry, Mathematics or Biology} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        foreach (['username', 'password', 'name'] as $required) {
            if (!$this->option($required)) { $this->error("--$required is required."); return 1; }
        }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $identity = \App\Services\MockFacultyDemo::reviewerIdentity(
                $this->option('username'), $this->option('password'),
                $this->option('name'), $this->option('subject'));
            $r = app(\App\Services\MockFacultyDemo::class)->run($tenant->id, $dry, $identity);
        } catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Faculty reviewer {$identity['name']} ({$identity['username']}"
            .($identity['subject'] ? ', '.$identity['subject'] : '').') '
            .($r['user_created'] ? 'created' : 'updated').'; candidate in JEE '
            ."{$r['mocks']['jee']} mocks, NEET {$r['mocks']['neet']} mocks "
            ."(added {$r['candidacy_added']['jee']}/{$r['candidacy_added']['neet']}).");
        $this->line('Same powers as faculty demo: student view everywhere incl. hidden GT-11, no time limit, '
            .'question editor + error reports, excluded from results/rankings. Password not shown.');
        return 0;
    }
)->purpose('Create/update one faculty reviewer account (student view + editor; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:list-faculty-reviewers {tenant : Tenant slug or id}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $rows = \App\Services\MockFacultyDemo::reviewers($tenant->id);
        if (!$rows) { $this->line('No faculty reviewer accounts yet.'); return 0; }
        foreach ($rows as $r) {
            $this->line("{$r['name']} · username {$r['username']} · subject ".($r['faculty_subject'] ?? '-')
                ." · role {$r['role']} · active ".($r['active'] ? 'yes' : 'no'));
        }
        $this->line('Passwords are never listed.');
        return 0;
    }
)->purpose('List faculty reviewer/demo accounts (no passwords)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:seed-faculty-accounts {tenant : Tenant slug or id} {--count=50} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $count = max(1, min(200, (int) $this->option('count')));
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        $r = app(\App\Services\MockFacultyDemo::class)->seedFaculty($tenant->id, $count, $dry);
        $this->info(($dry ? '[dry-run] ' : '')."Faculty accounts faculty1..faculty$count: "
            .count($r['created'])." created, {$r['existing']} existing (passwords and edited data preserved).");
        if ($r['created']) {
            $this->line('Initial credentials (shown once, save for handover; pattern faculty{N}@123):');
            foreach ($r['created'] as $c) $this->line("  {$c['username']},{$c['password']}");
        }
        $this->line('Edit name/emp id/school/subject/status on the admin Faculty page or via Excel upload. '
            .'Predictable initial passwords: ask faculties to keep them private; admin can reset anytime.');
        return 0;
    }
)->purpose('Seed faculty1..faculty50 reviewer accounts (idempotent, never resets existing)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:open-gt11-exam-day {tenant : Tenant slug or id} {--date=2026-12-14} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try {
            $r = app(\App\Services\MockGt11ExamDay::class)->run($tenant->id, $dry, $this->option('date'));
        } catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach ($r['tracks'] as $track => $t) {
            $batches = collect($t['batches'])->map(fn ($n, $name) => "$name=$n")->implode(', ');
            $this->info(($dry ? '[dry-run] ' : '').strtoupper($track)." GT 11 mock #{$t['mock_id']}: "
                ."candidates {$t['candidates_before']} -> {$t['candidates']} "
                ."($batches, faculty={$t['faculty']}); attempts {$t['attempts']} (untouched); "
                ."entry {$r['date']} 08:00 IST onwards (no end time), entry_closed=false; "
                ."Sets A-E by roll; student marks 16:00 IST, admin immediate.");
        }
        $this->line("Other exams entry-closed: {$r['others_closed']} newly closed (rest already closed). "
            .'CVM batches not included. Questions/attempts untouched.');
        return 0;
    }
)->purpose('Open GT-11 gate exam day: A-JEE+Simplify / A-NEET + faculty, 8 AM entry, 4 PM student marks (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt11-gate-1300 {tenant : Tenant slug or id} {--dry-run} {--reopen-rest} {--only-simplify-jee}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r=app(\App\Services\MockGt11Gate1300::class)->run($tenant->id,$dry,(bool)$this->option('reopen-rest'),(bool)$this->option('only-simplify-jee')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track)." GT 11 #{$t['mock_id']} attempts {$t['attempts']} untouched; settings -> ".json_encode($t['after']));
        $this->line($r['reopen_rest'] ? 'All GT-11 entry reopened for every batch.' :
            ($r['only_simplify_jee'] ? 'Entry OPEN now ONLY for Simplify JEE (rolls 13001-13030) in JEE GT 11. A-JEE + NEET + every other exam/batch closed until --reopen-rest. Faculty/demo unaffected.' :
            'Entry closed until 2026-12-14 13:00 IST; then ONLY A - JEE(2026-27). Simplify JEE + NEET + others closed until --reopen-rest. Faculty/demo unaffected.'));
        return 0;
    }
)->purpose('GT-11 gate: closed till 1 PM then A-JEE only; --only-simplify-jee opens Simplify JEE only now; --reopen-rest reopens all');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-simplify-jee-13020 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockRenameSimplifyJee13020::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE roll {$r['roll']} record #{$r['record_id']}: "
            ."'{$r['old_name']}' -> '{$r['new_name']}' (record ".($r['record_changed'] ? 'renamed' : 'already correct')
            .', user '.($r['user_id'] ? "#{$r['user_id']} ".($r['user_changed'] ? 'renamed' : 'already correct') : 'no linked user')
            .'). Roll/password/batch/attempts untouched.');
        return 0;
    }
)->purpose('Rename Simplify JEE roll 13020 to ABIVARSHINI A (record + linked user; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:rename-simplify-jee-13021 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real.');
        try { $r = app(\App\Services\MockRenameSimplifyJee13021::class)->run($tenant->id, $dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info(($dry ? '[dry-run] ' : '')."Simplify JEE roll {$r['roll']} record #{$r['record_id']}: "
            ."'{$r['old_name']}' -> '{$r['new_name']}' (record ".($r['record_changed'] ? 'renamed' : 'already correct')
            .', user '.($r['user_id'] ? "#{$r['user_id']} ".($r['user_changed'] ? 'renamed' : 'already correct') : 'no linked user')
            .'). Roll/password/batch/attempts untouched.');
        return 0;
    }
)->purpose('Rename Simplify JEE roll 13021 to HARRISH D (record + linked user; idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:exam-emergency-extend {tenant : Tenant slug or id} {--minutes=5} {--violations=3} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockExamEmergencyExtend::class)->run($tenant->id,(int)$this->option('minutes'),(int)$this->option('violations'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track).": in-progress today {$t['in_progress_today']}, extended {$t['applied']}, already applied {$t['already_applied']}, mocks {$t['mocks']} (+{$r['minutes']} min deadline, +{$r['violations']} violation limit). Submitted/answers untouched.");
        return 0;
    }
)->purpose('Power-cut emergency: extend today in-progress JEE+NEET attempts deadline + violation limit (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:reopen-student {tenant : Tenant slug or id} {--roll=} {--violations=3} {--extra-minutes=10} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        if (!$this->option('roll')) { $this->error('--roll is required.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockReopenStudent::class)->run($tenant->id,(string)$this->option('roll'),(int)$this->option('violations'),(int)$this->option('extra-minutes'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        if ($r['already_reopened']) { $this->info("Roll {$r['roll']} {$r['name']} already reopened (attempt #{$r['attempt_id']}, {$r['answers']} saved answers, violation limit {$r['violation_limit']}). No change."); return 0; }
        $this->info(($dry?'[dry-run] ':'')."Reopened roll {$r['roll']} {$r['name']} JEE mock #{$r['mock_id']} attempt #{$r['attempt_id']}: {$r['answers']} saved answers kept, remaining at submit ".round($r['remaining_at_submit_seconds']/60,1)." min + extra => ".round($r['granted_seconds']/60,1)." min from now, violations {$r['violations_before']} -> limit {$r['violation_limit']}. Others untouched.");
        return 0;
    }
)->purpose('Reopen one Simplify JEE student submitted JEE attempt today: saved answers, remaining+extra time, +violations');


\Illuminate\Support\Facades\Artisan::command(
    'mock:exam-blanket-reopen {tenant : Tenant slug or id} {--violations=10} {--extra-minutes=15} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockExamBlanketReopen::class)->run($tenant->id,(int)$this->option('violations'),(int)$this->option('extra-minutes'),$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track).": today {$t['today']}, submitted reopened {$t['submitted_reopened']}, in-progress extended {$t['in_progress_extended']}, already applied {$t['already_applied']}, answers preserved {$t['answers_preserved']}, mocks {$t['mocks']} (+{$r['extra_minutes']} min, violation limit {$r['violations']} total for next 3h). Faculty/demo excluded.");
        return 0;
    }
)->purpose('Blanket today: reopen ALL submitted JEE+NEET attempts, +extra minutes, violation limit N total 3h (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:gt11-publish-1800 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry=(bool)$this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        try { $r=app(\App\Services\MockGt11Publish1800::class)->run($tenant->id,$dry); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        foreach($r['tracks'] as $track=>$t) $this->info(($dry?'[dry-run] ':'').strtoupper($track)." GT 11 #{$t['mock_id']} attempts {$t['attempts']} untouched; student publish -> {$r['publish_at_ist']} post-later, admin immediate, entry unchanged ".json_encode($t['entry_before']));
        return 0;
    }
)->purpose('GT-11 JEE+NEET student marks publish 2026-12-14 18:00 IST post-later, admin immediate, entry unchanged');

\Illuminate\Support\Facades\Artisan::command(
    'staff:assign-roles {tenant : Tenant slug or id} {--create-logins : Create/link separate staff logins for creators + administrators, username=password=Emp ID lowercase} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        $dry = (bool) $this->option('dry-run');
        if (!$dry) $this->warn('Take an external production DB backup before running for real (run-artisan workflow does this).');
        $r = \App\Services\StaffRoles::assignRoles($tenant->id, $dry);
        $prefix = $dry ? '[dry-run] ' : '';
        $this->info($prefix.'Schedule Creators: '.collect($r['creators'])->pluck('emp_id')->implode(', '));
        $this->info($prefix.'Owner: '.($r['owner']?->emp_id ?? 'not found'));
        $this->info($prefix.'Administrators: '.collect($r['administrators'])->pluck('emp_id')->implode(', '));
        foreach ($r['hods'] as $department => $hod) {
            $this->info($prefix."HOD {$department}: {$hod->emp_id} (initial assignment, editable in Staff directory)");
        }
        if ($r['missing']) $this->warn('Missing staff emp IDs: '.implode(', ', $r['missing']));
        if ($r['departments_without_hod']) {
            $this->warn('Departments without HOD (assign in Staff directory): '
                .implode(', ', $r['departments_without_hod']));
        }
        if ($this->option('create-logins') && !$dry) {
            $targets = collect($r['creators'])->merge($r['administrators'])
                ->unique('id')->values();
            foreach ($targets as $staff) {
                $fresh = \Illuminate\Support\Facades\DB::table('staff_members')->find($staff->id);
                $result = \App\Services\StaffRoles::createLogin($tenant->id, $fresh);
                if ($result['state'] === 'created') {
                    $this->info("Login created {$fresh->emp_id}: username {$result['username']} (password = Emp ID lowercase, separate staff login)");
                } elseif ($result['state'] === 'linked') {
                    $this->info("Login linked {$fresh->emp_id}: username {$result['username']} (password = Emp ID lowercase)");
                } elseif ($result['state'] === 'existing') {
                    $this->info("Login already linked {$fresh->emp_id}: username {$result['username']} (unchanged)");
                } else {
                    $this->warn("Username {$result['username']} taken for {$fresh->emp_id}; nothing changed.");
                }
            }
        }
        return 0;
    }
)->purpose('Assign staff roles: creators SES001/2/3/8, Owner SES008, Administrators SES013/14 + admin designation, initial HODs (idempotent)');

\Illuminate\Support\Facades\Artisan::command(
    'pwa:vapid-setup',
    function () {
        // One-time, server-side only: generate the free VAPID key pair and
        // write it into .env. The private key is never printed.
        if (\App\Services\PwaPushSender::configured()) {
            $this->info('VAPID keys already set; nothing changed. Subscriptions: '
                .\App\Services\PwaPushSender::subscriptionCount());
            return 0;
        }
        $envPath = base_path('.env');
        $env = is_file($envPath) ? file_get_contents($envPath) : '';
        if (preg_match('/^VAPID_(PUBLIC|PRIVATE)_KEY=.+/m', $env)) {
            $this->error('VAPID key lines already exist in .env but config is empty; clear config cache and retry. Nothing written.');
            return 1;
        }
        $keys = \App\Services\PwaPushSender::generateKeys();
        $env = preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=.*\n?/m', '', $env);
        $env = rtrim($env)."\nVAPID_PUBLIC_KEY=".$keys['public']
            ."\nVAPID_PRIVATE_KEY=".$keys['private']
            ."\nVAPID_SUBJECT=mailto:support@simplifyconnect.in\n";
        if (file_put_contents($envPath, $env) === false) {
            $this->error('Could not write .env; nothing changed.');
            return 1;
        }
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        $this->info('VAPID keys generated and saved to server .env (private key not shown). '
            .'Notifications button is now live; subscriptions so far: '
            .\App\Services\PwaPushSender::subscriptionCount());
        return 0;
    }
)->purpose('Generate free Web Push VAPID keys into server .env once (idempotent, private key never printed)');

\Illuminate\Support\Facades\Artisan::command(
    'pwa:send-alert {title : Notification title} {body : Notification body} {--url=/mock-tests : Page opened on tap} {--dry-run}',
    function () {
        $count = \App\Services\PwaPushSender::subscriptionCount();
        if (!\App\Services\PwaPushSender::configured()) {
            $this->error('VAPID keys not set yet; run pwa:vapid-setup first. Nothing sent.');
            return 1;
        }
        if ($this->option('dry-run')) {
            $this->info("[dry-run] Would send \"{$this->argument('title')}\" to {$count} subscription(s); nothing sent.");
            return 0;
        }
        $r = \App\Services\PwaPushSender::sendToAll(
            $this->argument('title'), $this->argument('body'), $this->option('url'));
        $this->info("Push alert: sent {$r['sent']}, pruned dead {$r['pruned']}, failed {$r['failed']} of {$r['total']} subscription(s).");
        return $r['failed'] > 0 && $r['sent'] === 0 && $r['total'] > 0 ? 1 : 0;
    }
)->purpose('Send a free Web Push alert to all subscribed students/faculty (dead subscriptions pruned)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:subject-time-report {tenant : Tenant slug or id} {mock : Mock title or id} {--track=jee : jee or neet}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int)$this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found'); return 1; }
        $r = app(\App\Services\MockSubjectTimeReport::class)->report($tenant, (string)$this->argument('mock'), (string)$this->option('track'));
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('JSON per-student time per subject estimated from answer-change timestamps');

\Illuminate\Support\Facades\Artisan::command(
    'mock:export-students {tenant : Tenant slug or id}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int)$this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found'); return 1; }
        $rows = app(\App\Services\MockExportStudents::class)->rows($tenant->id);
        $this->line(json_encode(['count' => count($rows), 'rows' => $rows], JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('JSON export all student records: batch, roll, name (read-only)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:regroup-students {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockRegroupStudents::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Regroup students under Simplify JEE + Prime Foundation heads with prefixed rolls (Excel 2026-12-22; backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:delete-simplify-spares {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockDeleteSimplifySpares::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Delete SIMPLIFY - 1..10 spare logins A-12169..178 + A-12233..242 (refuses if attempts exist; backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:faculty-password-empid {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()
            ->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)
            ->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try {
            $r = app(\App\Services\MockFacultyPasswordEmpid::class)
                ->run($tenant->id, (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) { $this->error($exception->getMessage()); return 1; }
        $this->line(json_encode($r, JSON_UNESCAPED_UNICODE));
        return 0;
    }
)->purpose('Set 35 staff faculty (SES001..SES035) login passwords to EMPID in small letters (username also small); shared demo unchanged (backs up sqlite, audit-logged)');

\Illuminate\Support\Facades\Artisan::command(
    'mock:restrict-gt05 {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try { $r = app(\App\Services\MockGt05RestrictCandidates::class)
            ->run($tenant->id, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info('JEE GT 05 candidates '.$r['before'].' -> '.$r['after']
            .' (E-12102/E-12109/E-12204 + faculty '.$r['faculty'].'), removed '.$r['removed']
            .', attempts preserved '.$r['attempts_preserved'].($r['dry_run'] ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Restrict JEE GT-05 candidates to E-12102/E-12109/E-12204 + faculty, attempts untouched');

\Illuminate\Support\Facades\Artisan::command(
    'mock:restrict-fpot1-aa {tenant : Tenant slug or id} {--dry-run}',
    function () {
        $tenant = \App\Models\Tenant::query()->where('slug', $this->argument('tenant'))
            ->orWhere('id', is_numeric($this->argument('tenant')) ? (int) $this->argument('tenant') : 0)->first();
        if (!$tenant) { $this->error('Tenant not found.'); return 1; }
        try { $r = app(\App\Services\MockFpot1RestrictAa::class)
            ->run($tenant->id, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return 1; }
        $this->info('JEE FP OT 1 candidates '.$r['before'].' -> '.$r['after']
            .' (AA '.$r['aa'].' + faculty '.$r['faculty'].'), removed '.$r['removed']
            .', attempts preserved '.$r['attempts_preserved'].($r['dry_run'] ? ' [dry run]' : ''));
        return 0;
    }
)->purpose('Restrict JEE FP OT 1 candidates to AA school only + faculty, attempts/settings untouched');

Artisan::command('mock:reset-student-demo-attempts {--dry-run}', function () {
    $ids = \App\Services\MockFacultyDemo::demoRecordIds();
    $ids = array_values(array_filter($ids, fn ($id) => \App\Services\MockFacultyDemo::isStudentDemoRecord($id)));
    foreach (['jee','neet','prime'] as $t) {
        $q = DB::table($t.'_attempts')->whereIn('student_record_id', $ids ?: [0]);
        $this->line($t.': '.$q->count());
        if (!$this->option('dry-run')) $q->delete();
    }
})->purpose('Reset studentadminsimplify attempts to exact-student fresh state');

Artisan::command('mock:no-reading-fpot1 {tenant} {--dry-run}', function () {
 $t=$this->argument('tenant'); $tenant=is_numeric($t)?DB::table('tenants')->find((int)$t):DB::table('tenants')->where('slug',$t)->first();
 if(!$tenant){$this->error('Tenant not found');return 1;}
 foreach(app(\App\Services\MockNoReadingFpot1::class)->run((int)$tenant->id,(bool)$this->option('dry-run')) as $r)
  $this->info("{$r['title']} #{$r['id']}: reading ".var_export($r['before'],true)." -> 0, writing 180, candidates {$r['candidates']}".($this->option('dry-run')?' (dry)':''));
})->purpose('Temporary today: 11th JEE+NEET FP OT 1 no reading time, direct 3h');

Artisan::command('mock:open-fpot1-now {tenant} {--dry-run}', function () {
 $t=$this->argument('tenant'); $tenant=is_numeric($t)?DB::table('tenants')->find((int)$t):DB::table('tenants')->where('slug',$t)->first();
 if(!$tenant){$this->error('Tenant not found');return 1;}
 foreach(app(\App\Services\MockOpenFpot1Now::class)->run((int)$tenant->id,(bool)$this->option('dry-run')) as $r)
  $this->info("{$r['title']} #{$r['id']}: batch_rules {$r['before']} -> {$r['after']}, entry open now, candidates {$r['candidates']}".($this->option('dry-run')?' (dry)':''));
})->purpose('Urgent: clear FP OT 1 batch opens_at gates, open writing now');

Artisan::command('mock:fix-neet-fpot1-q42 {tenant} {--dry-run}', function () {
 $t=$this->argument('tenant'); $tenant=is_numeric($t)?DB::table('tenants')->find((int)$t):DB::table('tenants')->where('slug',$t)->first();
 if(!$tenant){$this->error('Tenant not found');return 1;}
 $r=app(\App\Services\MockNeetFpot1Q42Fix::class)->run((int)$tenant->id,(bool)$this->option('dry-run'));
 $this->info("NEET FP OT 1 #{$r['mock_id']} Q42: mock_changed=".($r['mock_changed']?'yes':'no')." bank_changed={$r['bank_changed']} answer B".($this->option('dry-run')?' (dry)':''));
})->purpose('Live fix NEET FP OT 1 Q42 match wording, answer B, attempts untouched');

Artisan::command('mock:import-gr11-analytics {tenant} {--dry-run}', function () {
 $t=$this->argument('tenant'); $tenant=is_numeric($t)?DB::table('tenants')->find((int)$t):DB::table('tenants')->where('slug',$t)->first();
 if(!$tenant){$this->error('Tenant not found');return 1;}
 $r=app(\App\Services\Gr11AnalyticsImport::class)->run((int)$tenant->id,(bool)$this->option('dry-run'));
 $this->info("GR11 import: students={$r['students']} objective={$r['objective']} subjective={$r['subjective']} missing=".implode(',',$r['missing']).($this->option('dry-run')?' (dry)':''));
})->purpose('Import Grade 11 AA Excel analytics by roll (idempotent, live exam untouched)');
