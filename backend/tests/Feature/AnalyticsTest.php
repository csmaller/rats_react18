<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_page_view_is_recorded_for_a_public_page(): void
    {
        $this->postJson('/api/page-views', [
            'path' => '/#songs',
            'visitor' => '6b5f0c3e-1a2b-4c3d-8e9f-0a1b2c3d4e5f',
            'referrer' => 'https://www.google.com/search?q=rats',
        ])->assertNoContent();

        $view = PageView::query()->first();
        $this->assertNotNull($view);
        $this->assertSame('/#songs', $view->path);
        $this->assertSame('www.google.com', $view->source());
    }

    public function test_admin_and_junk_paths_are_rejected(): void
    {
        $payload = ['visitor' => '6b5f0c3e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'];

        $this->postJson('/api/page-views', [...$payload, 'path' => '/admin/songs'])->assertUnprocessable();
        $this->postJson('/api/page-views', [...$payload, 'path' => '/api/contact'])->assertUnprocessable();
        $this->postJson('/api/page-views', [...$payload, 'path' => 'https://evil.test'])->assertUnprocessable();

        $this->assertSame(0, PageView::query()->count());
    }

    public function test_a_main_video_play_and_a_song_list_download_are_recorded(): void
    {
        $visitor = '6b5f0c3e-1a2b-4c3d-8e9f-0a1b2c3d4e5f';

        $this->postJson('/api/page-views', [
            'path' => '/event/main-video',
            'visitor' => $visitor,
        ])->assertNoContent();
        $this->postJson('/api/page-views', [
            'path' => '/event/epk-song-list',
            'visitor' => $visitor,
        ])->assertNoContent();

        $this->actingAs(User::factory()->create())
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('Main video')
            ->assertSee('EPK song list')
            ->assertSee('value="/event/main-video"', false)
            ->assertSee('value="/event/epk-song-list"', false);
    }

    public function test_admin_can_see_views_and_visitors(): void
    {
        PageView::query()->create([
            'path' => '/epk',
            'visitor' => '6b5f0c3e-1a2b-4c3d-8e9f-0a1b2c3d4e5f',
            'referrer' => null,
        ]);
        PageView::query()->create([
            'path' => '/epk',
            'visitor' => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee',
            'referrer' => null,
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('Analytics')
            ->assertSee('EPK')
            ->assertSee('2')
            ->assertSee('value="/#home" selected', false);
    }

    public function test_the_graph_defaults_to_home_and_can_filter_by_page(): void
    {
        $today = now('America/Denver')->startOfDay();
        $this->visit('/#home', '6b5f0c3e-1a2b-4c3d-8e9f-0a1b2c3d4e5f', $today);
        $this->visit('/#home', 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee', $today);
        $this->visit('/#home', 'bbbbbbbb-cccc-4ddd-8eee-ffffffffffff', $today->copy()->subDay());
        $this->visit('/epk', 'cccccccc-dddd-4eee-8fff-000000000000', $today);

        $yesterday = $today->copy()->subDay()->format('M j');
        $todayLabel = $today->format('M j');

        $this->actingAs(User::factory()->create())
            ->get('/admin/analytics?range=7')
            ->assertOk()
            ->assertSee('Visitors by date for Home', false)
            ->assertSee($yesterday.': 1 visitor', false)
            ->assertSee($todayLabel.': 2 visitors', false);

        $this->get('/admin/analytics?range=7&page='.urlencode('/epk'))
            ->assertOk()
            ->assertSee('value="/epk" selected', false)
            ->assertSee('Visitors by date for EPK', false)
            ->assertSee($todayLabel.': 1 visitor', false)
            ->assertDontSee($todayLabel.': 2 visitors', false);
    }

    public function test_the_graph_can_count_views_instead_of_visitors(): void
    {
        $today = now('America/Denver')->startOfDay();
        $visitor = '6b5f0c3e-1a2b-4c3d-8e9f-0a1b2c3d4e5f';
        $this->visit('/#home', $visitor, $today);
        $this->visit('/#home', $visitor, $today);
        $todayLabel = $today->format('M j');

        $this->actingAs(User::factory()->create())
            ->get('/admin/analytics?range=7')
            ->assertOk()
            ->assertSee($todayLabel.': 1 visitor', false);

        $this->get('/admin/analytics?range=7&metric=views')
            ->assertOk()
            ->assertSee('Views by date for Home', false)
            ->assertSee($todayLabel.': 2 views', false);
    }

    private function visit(string $path, string $visitor, \Illuminate\Support\Carbon $at): void
    {
        $view = PageView::query()->create([
            'path' => $path,
            'visitor' => $visitor,
            'referrer' => null,
        ]);
        $view->forceFill(['created_at' => $at->clone()->utc()])->save();
    }

    public function test_a_guest_cannot_open_analytics(): void
    {
        $this->get('/admin/analytics')->assertRedirect('/admin/login');
    }
}
