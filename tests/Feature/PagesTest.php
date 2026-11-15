<?php

namespace Tests\Feature;

use App\Domain\Match\MatchService;
use App\Domain\Match\QueueService;
use App\Domain\Reports\ReportBuilder;
use App\Domain\Tournament\TournamentService;
use App\Models\GameMatch;
use Tests\Feature\Concerns\ClubFixtures;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use ClubFixtures;

    public function test_every_page_renders_for_admin_and_member(): void
    {
        $admin = $this->staff();
        $players = $this->players(4);
        foreach ($players as $p) {
            app(QueueService::class)->join($p);
        }
        $m = GameMatch::query()->firstOrFail();
        app(MatchService::class)->start($m, $admin);
        app(MatchService::class)->recordPoint($m, $players[0]->id, $admin);
        $t = app(TournamentService::class)->create(['name' => 'Cup', 'format' => 'knockout', 'entry_fee' => 0, 'fee_mode' => 'free'], $admin);

        $memberPages = ['/home', '/profile', '/queue', '/live', '/leaderboard', '/wallet', '/tournaments', "/tournaments/{$t->id}",
            '/notifications', "/players/{$players[0]->id}", "/matches/{$m->id}", '/tv', '/manifest.webmanifest', '/offline'];
        foreach ($memberPages as $url) {
            $this->actingAs($players[1])->get($url)->assertOk();
        }
        $adminPages = ['/admin', '/admin/console', '/admin/matches', '/admin/members', '/admin/topups', '/admin/wallets', "/admin/wallets?member={$players[0]->id}",
            '/admin/finance', '/admin/finance?tab=entries', '/admin/finance?tab=accounts', '/admin/finance?tab=funds', '/admin/finance?tab=loans',
            '/admin/reports', '/admin/tournaments', "/admin/tournaments/{$t->id}", '/admin/inventory', '/admin/maintenance', '/admin/notices',
            '/admin/permissions', '/admin/settings', '/admin/texts', '/admin/texts?group=match', '/admin/audit'];
        foreach ($adminPages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($players[1])->get('/admin/finance')->assertForbidden();
    }

    public function test_reports_download_as_pdf_and_excel(): void
    {
        $admin = $this->staff();
        $this->players(2);
        foreach (ReportBuilder::TYPES as $type) {
            $q = ['type' => $type, 'from' => today()->subMonth()->toDateString(), 'to' => today()->toDateString()];
            $this->actingAs($admin)->get(route('admin.reports.download', $q + ['format' => 'xlsx']))->assertOk();
        }
        $pdf = $this->actingAs($admin)->get(route('admin.reports.download', ['type' => 'payments', 'format' => 'pdf', 'from' => today()->subMonth()->toDateString(), 'to' => today()->toDateString()]));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->streamedContent());
    }

    public function test_manager_needs_report_permission(): void
    {
        $m = $this->makeUser('manager');
        $this->actingAs($m)->get(route('admin.reports.download', ['type' => 'payments', 'format' => 'xlsx', 'from' => '2026-01-01', 'to' => '2026-01-31']))->assertForbidden();
    }
}
