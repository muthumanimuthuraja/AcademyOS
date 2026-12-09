<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('academyos:about', function () {
    $this->comment('AcademyOS Stage 1 tenancy foundation');
});

\Illuminate\Support\Facades\Artisan::command('jee:finalize', function () {
    app(\App\Services\JeeMockAttempts::class)->finalizeExpired();
});
\Illuminate\Support\Facades\Schedule::command('jee:finalize')->everyMinute()->withoutOverlapping();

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
