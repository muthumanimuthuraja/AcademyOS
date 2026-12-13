<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MockExamSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
/** Entry countdown HH:MM:SS + calm animation for ALL upcoming exams:
 *  candidate sees card/banner pre-open, non-candidate does not. */
class MockEntryCountdownTest extends TestCase
{
    use RefreshDatabase;

    private function setupExam(string $track, array $settings, bool $candidate = true): array
    {
        $tenant = Tenant::create(['name' => 'School', 'slug' => 'school-'.uniqid(), 'type' => 'academy']);
        $branch = $tenant->branches()->create(['code' => 'MAIN', 'name' => 'Main']);
        $batch = DB::table('academic_batches')->insertGetId(['branch_id' => $branch->id,
            'academic_year' => '2026-2027', 'name' => $track === 'jee' ? 'A - JEE(2026-27)' : 'A - NEET(2026-27)']);
        $user = User::factory()->create();
        $record = DB::table('student_records')->insertGetId(['academic_batch_id' => $batch,
            'roll' => $track === 'jee' ? '12101' : '12201', 'name' => 'Asha']);
        DB::table('student_account_links')->insert(['tenant_id' => $tenant->id,
            'student_record_id' => $record, 'user_id' => $user->id, 'verified_at' => now(),
            'created_at' => now(), 'updated_at' => now()]);
        $mock = DB::table($track.'_mocks')->insertGetId(['tenant_id' => $tenant->id,
            'title' => strtoupper($track).' GT 12', 'grade' => 12, 'seed' => 'seed',
            'questions' => '[]', 'candidates' => json_encode($candidate ? [$record] : []),
            'settings' => json_encode($settings), 'created_at' => now(), 'updated_at' => now()]);
        return [$user, $record, $mock];
    }

    public function test_candidate_sees_countdown_and_calm_animation_pre_open(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 00:01:00', 'Asia/Kolkata'));
        foreach (['jee', 'neet'] as $track) {
            [$user, $record, $mock] = $this->setupExam($track,
                ['exam_date' => '2026-12-14', 'start_time' => '08:00', 'entry_closed' => false]);
            $target = Carbon::parse('2026-12-14 08:00', 'Asia/Kolkata')->timestamp;
            // Lobby: banner under header + card, HH:MM:SS = 07:59:00, server epochs.
            $this->actingAs($user)->get(route($track.'.index'))->assertOk()
                ->assertSee(strtoupper($track).' GT 12')
                ->assertSee('entry opens in')->assertSee('07:59:00')
                ->assertSee('data-entry-countdown', false)
                ->assertSee('data-target="'.$target.'"', false)
                ->assertSee('entry-breath', false)
                ->assertSee('prefers-reduced-motion:reduce', false)
                ->assertSee('breathe in slowly');
            // Waiting page: countdown, no start form yet.
            $this->actingAs($user)->get(route($track.'.attempt', [$mock, $record]))->assertOk()
                ->assertSee('07:59:00')->assertSee('Please wait calmly')
                ->assertDontSee('Start 15-minute reading time');
        }
        Carbon::setTestNow();
    }

    public function test_non_candidate_does_not_see_exam_or_countdown(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 00:01:00', 'Asia/Kolkata'));
        [$user, $record, $mock] = $this->setupExam('jee',
            ['exam_date' => '2026-12-14', 'start_time' => '08:00'], candidate: false);
        $this->actingAs($user)->get(route('jee.index'))->assertOk()
            ->assertDontSee('JEE GT 12')->assertDontSee('data-entry-countdown', false);
        $this->actingAs($user)->get(route('jee.attempt', [$mock, $record]))->assertNotFound();
        Carbon::setTestNow();
    }

    public function test_entry_state_open_closed_upcoming(): void
    {
        $svc = app(MockExamSettings::class);
        $mk = fn (array $s) => (object) ['settings' => json_encode($s)];
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:00', 'Asia/Kolkata'));
        $up = $svc->entryState($mk(['exam_date' => '2026-12-15', 'start_time' => '09:30']));
        $this->assertSame('upcoming', $up['state']);
        $this->assertSame(Carbon::parse('2026-12-15 09:30', 'Asia/Kolkata')->timestamp, $up['target']);
        $this->assertSame(Carbon::parse('2026-12-14 07:00', 'Asia/Kolkata')->timestamp, $up['server_now']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:30', 'Asia/Kolkata'));
        $this->assertSame('open', $svc->entryState($mk(
            ['exam_date' => '2026-12-14', 'start_time' => '08:00']))['state']);
        $this->assertSame('closed', $svc->entryState($mk(
            ['exam_date' => '2026-12-14', 'start_time' => '08:00', 'entry_closed' => true]))['state']);
        $this->assertSame('closed', $svc->entryState($mk(
            ['exam_date' => '2026-12-13', 'start_time' => '08:00']))['state']);
        $this->assertSame('open', $svc->entryState($mk([]))['state']);
        Carbon::setTestNow();
    }

    public function test_open_and_closed_labels_on_lobby_card(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:30', 'Asia/Kolkata'));
        [$user] = $this->setupExam('jee', ['exam_date' => '2026-12-14', 'start_time' => '08:00']);
        $this->actingAs($user)->get(route('jee.index'))->assertOk()->assertSee('Entry open');
        Carbon::setTestNow();
    }
}
