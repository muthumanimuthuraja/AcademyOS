<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicDemoTest extends TestCase
{
    public function test_public_workspace_does_not_query_the_database_or_create_a_session(): void
    {
        $home = $this->get('/')->assertOk()->assertCookieMissing(config('session.cookie'));
        foreach (['For students' => 'examinations', 'For academies' => 'admissions', 'For schools' => 'reports'] as $label => $section) {
            $url = route('demo', ['section' => $section]);
            $home->assertSee($label)->assertSee('href="'.e($url).'"', false);
            $this->get($url)->assertOk()->assertSee('Fictional records')->assertCookieMissing(config('session.cookie'));
        }
        $home->assertSee('href="'.e(route('login')).'"', false);
        $this->get('/demo?section=students&q=D001')->assertOk()->assertSee('Demo Student A')->assertDontSee('Demo Student B');
        $this->get('/demo?section=students&q=missing')->assertOk()->assertSee('No sample records');
        $this->get('/demo?section=unknown')->assertNotFound();
        $this->assertGuest();
        $this->assertSame([], DB::getConnections());
    }

    public function test_guest_can_score_both_programmes_and_download_the_synthetic_results(): void
    {
        $this->get('/demo?section=examinations&answer=B')->assertOk()->assertSee('12 / 12');
        $this->get('/demo?section=examinations&program=jee&answer=A')->assertOk()->assertSee('7 / 12');
        $this->get('/demo?section=examinations&program=jee')->assertOk()->assertSee('8 / 12');
        $this->get('/demo?section=analytics&program=jee&answer=B')->assertOk()->assertSee('Mathematics');
        $download = $this->get('/demo?section=reports&program=jee&answer=B&format=csv')
            ->assertOk()->assertDownload('academyos-demo-scores.csv');

        $this->assertStringContainsString('1,"Demo Student A",12,3,0,0', $download->streamedContent());
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
