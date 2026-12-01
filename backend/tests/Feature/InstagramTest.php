<?php

namespace Tests\Feature;

use App\Models\Gig;
use App\Models\MetaConnection;
use App\Models\User;
use App\Support\PublicUploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rats.upload_path' => storage_path('framework/testing-uploads')]);
    }

    public function test_a_guest_cannot_open_instagram_settings(): void
    {
        $guest = User::factory()->create(['user_type_id' => 2]);

        $this->actingAs($guest)
            ->get('/admin/instagram')
            ->assertRedirect('/admin/songs');
    }

    public function test_the_app_secret_is_not_shown_again(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->put('/admin/instagram', [
                'app_id' => 'app-1',
                'app_secret' => 'super-secret',
            ])
            ->assertRedirect('/admin/instagram');

        $this->get('/admin/instagram')
            ->assertOk()
            ->assertSee('app-1')
            ->assertDontSee('super-secret');

        $this->assertSame('super-secret', MetaConnection::query()->first()->app_secret);
    }

    public function test_connecting_saves_the_page_that_has_an_instagram_account(): void
    {
        $admin = User::factory()->create();
        MetaConnection::query()->create([
            'app_id' => 'app-1',
            'app_secret' => 'secret-value',
        ]);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'oauth/access_token')) {
                return Http::response([
                    'access_token' => str_contains($request->body(), 'fb_exchange_token') ? 'long-user' : 'short',
                ]);
            }

            if (str_contains($url, 'me/accounts')) {
                return Http::response(['data' => [[
                    'id' => 'page1',
                    'name' => 'RATS',
                    'access_token' => 'page-token-secret',
                ]]]);
            }

            if (str_contains($url, '/page1')) {
                return Http::response(['instagram_business_account' => ['id' => 'ig1']]);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs($admin)
            ->withSession(['meta_state' => 'state-1'])
            ->get('/admin/instagram/callback?code=abc&state=state-1')
            ->assertRedirect('/admin/instagram');

        $connection = MetaConnection::query()->first();
        $this->assertSame('RATS', $connection->page_name);
        $this->assertSame('ig1', $connection->ig_user_id);
        $this->assertSame('page-token-secret', $connection->access_token);
    }

    public function test_several_pages_can_be_chosen_without_showing_tokens(): void
    {
        $admin = User::factory()->create();
        MetaConnection::query()->create([
            'app_id' => 'app-1',
            'app_secret' => 'secret-value',
        ]);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'oauth/access_token')) {
                return Http::response(['access_token' => 'user-token']);
            }

            if (str_contains($url, 'me/accounts')) {
                return Http::response(['data' => [
                    ['id' => 'page1', 'name' => 'RATS Page', 'access_token' => 'token-one'],
                    ['id' => 'page2', 'name' => 'Other Page', 'access_token' => 'token-two'],
                ]]);
            }

            if (str_contains($url, '/page1')) {
                return Http::response(['instagram_business_account' => ['id' => 'ig1']]);
            }

            if (str_contains($url, '/page2')) {
                return Http::response(['instagram_business_account' => ['id' => 'ig2']]);
            }

            return Http::response([], 500);
        });

        $this->actingAs($admin)
            ->withSession(['meta_state' => 'state-1'])
            ->get('/admin/instagram/callback?code=abc&state=state-1')
            ->assertRedirect('/admin/instagram');

        $this->get('/admin/instagram')
            ->assertOk()
            ->assertSee('RATS Page')
            ->assertSee('Other Page')
            ->assertDontSee('token-one')
            ->assertDontSee('token-two');

        $this->post('/admin/instagram/choose', ['page' => 1])
            ->assertRedirect('/admin/instagram');

        $this->assertSame('ig2', MetaConnection::query()->first()->ig_user_id);
        $this->assertSame('token-two', MetaConnection::query()->first()->access_token);
    }

    public function test_a_new_flyer_is_posted_when_instagram_is_connected(): void
    {
        $admin = User::factory()->create();
        MetaConnection::query()->create([
            'app_id' => 'app-1',
            'app_secret' => 'secret-value',
            'page_id' => 'page1',
            'page_name' => 'RATS',
            'ig_user_id' => 'ig1',
            'access_token' => 'page-token',
            'connected_at' => now(),
        ]);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, '/photos')) {
                return Http::response(['id' => 'photo-1']);
            }

            if (str_contains($url, 'media_publish')) {
                return Http::response(['id' => 'posted']);
            }

            if (str_contains($url, '/media')) {
                return Http::response(['id' => 'container-1']);
            }

            if (str_contains($url, 'container-1')) {
                return Http::response(['status_code' => 'FINISHED']);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs($admin)
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'description' => 'Ski town set.',
                'flyer' => UploadedFile::fake()->image('flyer.png', 400, 800),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Posted to Facebook. Posted to Instagram.');

        $gig = Gig::query()->first();
        $jpeg = PublicUploads::root().'/flyers/instagram/'.$gig->id.'.jpg';
        $this->assertFileExists($jpeg);
        $size = getimagesize($jpeg);
        $this->assertNotFalse($size);
        $this->assertEqualsWithDelta(0.8, $size[0] / $size[1], 0.02);

        Http::assertSent(function ($request) use ($gig) {
            return str_contains($request->url(), '/photos')
                && str_contains((string) $request['url'], $gig->flyer_path)
                && $request->hasHeader('Authorization', 'Bearer page-token');
        });
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/media')
                && ! str_contains($request->url(), 'media_publish')
                && str_contains((string) $request['image_url'], '/flyers/instagram/');
        });
    }

    public function test_a_gig_is_saved_when_instagram_rejects_the_post(): void
    {
        $admin = User::factory()->create();
        MetaConnection::query()->create([
            'app_id' => 'app-1',
            'app_secret' => 'secret-value',
            'page_id' => 'page1',
            'ig_user_id' => 'ig1',
            'access_token' => 'page-token',
            'connected_at' => now(),
        ]);
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'Permissions error']], 400),
        ]);

        $this->actingAs($admin)
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'flyer' => UploadedFile::fake()->image('flyer.jpg'),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Facebook did not post: Permissions error. Instagram did not post: Permissions error.');

        $this->assertSame(1, Gig::query()->count());
    }

    public function test_an_env_token_posts_the_flyer_through_the_linked_page(): void
    {
        config(['rats.meta_access_token' => 'user-token']);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'me/accounts')) {
                return Http::response(['data' => [[
                    'id' => 'page1',
                    'name' => 'RATS',
                    'access_token' => 'page-token',
                    'instagram_business_account' => ['id' => 'ig-env', 'username' => 'rageagainstthesupremes'],
                ]]]);
            }

            if (str_contains($url, '/photos')) {
                return Http::response(['id' => 'photo-1']);
            }

            if (str_contains($url, 'media_publish')) {
                return Http::response(['id' => 'posted']);
            }

            if (str_contains($url, '/media')) {
                return Http::response(['id' => 'container-1']);
            }

            if (str_contains($url, 'container-1')) {
                return Http::response(['status_code' => 'FINISHED']);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'flyer' => UploadedFile::fake()->image('flyer.jpg', 400, 800),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Posted to Facebook. Posted to Instagram.');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'me/accounts')
                && $request->hasHeader('Authorization', 'Bearer user-token');
        });
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/photos')
                && $request->hasHeader('Authorization', 'Bearer page-token');
        });
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'media_publish')
                && $request->hasHeader('Authorization', 'Bearer page-token');
        });
    }

    public function test_a_system_user_token_posts_through_an_assigned_page(): void
    {
        config(['rats.meta_access_token' => 'system-token']);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'me/accounts')) {
                return Http::response(['data' => []]);
            }

            if (str_contains($url, 'me/assigned_pages')) {
                return Http::response(['data' => [[
                    'id' => 'page1',
                    'name' => 'RATS',
                    'access_token' => 'page-token',
                    'instagram_business_account' => ['id' => 'ig-system', 'username' => 'rageagainstthesupremes'],
                ]]]);
            }

            if (str_contains($url, '/photos')) {
                return Http::response(['id' => 'photo-1']);
            }

            if (str_contains($url, 'media_publish')) {
                return Http::response(['id' => 'posted']);
            }

            if (str_contains($url, '/media')) {
                return Http::response(['id' => 'container-1']);
            }

            if (str_contains($url, 'container-1')) {
                return Http::response(['status_code' => 'FINISHED']);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'flyer' => UploadedFile::fake()->image('flyer.jpg', 400, 800),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Posted to Facebook. Posted to Instagram.');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/photos')
                && $request->hasHeader('Authorization', 'Bearer page-token');
        });
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'media_publish')
                && $request->hasHeader('Authorization', 'Bearer page-token');
        });
    }

    public function test_a_location_is_added_to_the_instagram_post(): void
    {
        config(['rats.meta_access_token' => 'system-token']);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'assigned_instagram_accounts')) {
                return Http::response(['data' => [[
                    'id' => 'ig-unified',
                    'username' => 'rageagainstthesupremes',
                ]]]);
            }

            if (str_contains($url, 'pages/search')) {
                return Http::response(['data' => [[
                    'id' => 'place-1',
                    'name' => 'Park City, Utah',
                ]]]);
            }

            if (str_contains($url, 'me/accounts') || str_contains($url, 'assigned_pages')) {
                return Http::response(['error' => ['message' => 'missing page permission']], 400);
            }

            if (str_contains($url, 'media_publish')) {
                return Http::response(['id' => 'posted']);
            }

            if (str_contains($url, '/media')) {
                return Http::response(['id' => 'container-1']);
            }

            if (str_contains($url, 'container-1')) {
                return Http::response(['status_code' => 'FINISHED']);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'location' => 'Park City, Utah',
                'flyer' => UploadedFile::fake()->image('flyer.jpg', 800, 1000),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Posted to Instagram.');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'ig-unified/media')
                && ! str_contains($request->url(), 'media_publish')
                && $request['location_id'] === 'place-1'
                && str_contains((string) $request['caption'], 'Park City, Utah');
        });
    }

    public function test_a_unified_login_token_posts_to_the_assigned_instagram_account(): void
    {
        config(['rats.meta_access_token' => 'system-token']);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'assigned_instagram_accounts')) {
                return Http::response(['data' => [[
                    'id' => 'ig-unified',
                    'username' => 'rageagainstthesupremes',
                ]]]);
            }

            if (str_contains($url, 'me/accounts') || str_contains($url, 'assigned_pages') || str_contains($url, 'rageagainstthesupremes')) {
                return Http::response(['error' => ['message' => 'missing page permission']], 400);
            }

            if (str_contains($url, 'media_publish')) {
                return Http::response(['id' => 'posted']);
            }

            if (str_contains($url, '/media')) {
                return Http::response(['id' => 'container-1']);
            }

            if (str_contains($url, 'container-1')) {
                return Http::response(['status_code' => 'FINISHED']);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'flyer' => UploadedFile::fake()->image('flyer.jpg', 800, 1000),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Posted to Instagram.');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'ig-unified/media')
                && ! str_contains($request->url(), 'media_publish')
                && $request->hasHeader('Authorization', 'Bearer system-token');
        });
        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/photos');
        });
    }

    public function test_a_flyer_posts_to_facebook_when_the_page_has_no_instagram(): void
    {
        config(['rats.meta_access_token' => 'user-token']);
        Http::fake(function ($request) {
            $url = $request->url();

            if (str_contains($url, 'me/accounts')) {
                return Http::response(['data' => [[
                    'id' => 'page1',
                    'name' => 'rageagainstthesupremes',
                    'access_token' => 'page-token',
                    'instagram_business_account' => null,
                ]]]);
            }

            if (str_contains($url, '/photos')) {
                return Http::response(['id' => 'photo-1']);
            }

            return Http::response(['error' => ['message' => 'unexpected']], 500);
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'flyer' => UploadedFile::fake()->image('flyer.jpg', 800, 1000),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added. Posted to Facebook.');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'page1/photos')
                && $request['published'] === true
                && $request->hasHeader('Authorization', 'Bearer page-token');
        });
        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/media');
        });
    }

    public function test_a_gig_without_a_connection_does_not_call_instagram(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'flyer' => UploadedFile::fake()->image('flyer.jpg'),
            ])
            ->assertJsonPath('message', 'Gig added.');

        Http::assertNothingSent();
    }
}
