<?php

namespace Tests\Feature;

use App\Models\Gig;
use App\Models\User;
use App\Support\PublicUploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rats.upload_path' => storage_path('framework/testing-uploads')]);
    }

    public function test_an_admin_can_add_a_gig_with_one_flyer(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
                'location' => 'Park City, Utah',
                'description' => 'Ski town set.',
                'flyer' => UploadedFile::fake()->image('flyer.jpg'),
            ])
            ->assertRedirect('/admin/gigs');

        $gig = Gig::query()->first();
        $this->assertNotNull($gig);
        $this->assertSame('The Lift', $gig->venue);
        $this->assertSame('Park City, Utah', $gig->location);
        $this->assertSame('Ski town set.', $gig->description);
        $this->assertNotNull($gig->flyer_path);
        $this->assertFileExists(PublicUploads::root().$gig->flyer_path);

        $this->getJson('/api/gigs')
            ->assertOk()
            ->assertJsonPath('gigs.0.venue', 'The Lift')
            ->assertJsonPath('gigs.0.location', 'Park City, Utah')
            ->assertJsonPath('gigs.0.starts_at', '7:00 PM')
            ->assertJsonPath('gigs.0.ends_at', '11:00 PM')
            ->assertJsonPath('gigs.0.flyer', $gig->flyer_path);

        $this->get('/admin/gigs')
            ->assertOk()
            ->assertSee('The Lift')
            ->assertSee('Yes')
            ->assertSee('gig-preview', false)
            ->assertSee('class="gig-row"', false)
            ->assertSee($gig->flyer_path, false);
    }

    public function test_a_gig_can_be_saved_without_a_flyer_or_description(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/gigs', [
                'gig_date' => now('America/Denver')->toDateString(),
                'starts_at' => '21:30',
                'ends_at' => '01:00',
                'venue' => 'Main Street',
            ])
            ->assertRedirect('/admin/gigs');

        $gig = Gig::query()->first();
        $this->assertNull($gig->location);
        $this->assertNull($gig->description);
        $this->assertNull($gig->flyer_path);

        $this->getJson('/api/gigs')
            ->assertJsonPath('gigs.0.venue', 'Main Street')
            ->assertJsonPath('gigs.0.description', null)
            ->assertJsonPath('gigs.0.flyer', null);
    }

    public function test_a_past_gig_leaves_the_home_list_and_stays_in_the_archive(): void
    {
        Gig::query()->create([
            'gig_date' => now('America/Denver')->subDay()->toDateString(),
            'starts_at' => '20:00',
            'ends_at' => '23:00',
            'venue' => 'Last Night',
        ]);
        Gig::query()->create([
            'gig_date' => now('America/Denver')->addDays(3)->toDateString(),
            'starts_at' => '20:00',
            'ends_at' => '23:00',
            'venue' => 'Next Week',
        ]);

        $this->getJson('/api/gigs')
            ->assertJsonCount(1, 'gigs')
            ->assertJsonPath('gigs.0.venue', 'Next Week');

        $this->getJson('/api/gigs/archive')
            ->assertJsonCount(1, 'gigs')
            ->assertJsonPath('gigs.0.venue', 'Last Night');

        $this->getJson('/api/gigs/schedule')
            ->assertJsonCount(2, 'gigs')
            ->assertJsonPath('gigs.0.venue', 'Last Night')
            ->assertJsonPath('gigs.1.venue', 'Next Week');
    }

    public function test_replacing_a_flyer_removes_the_previous_file(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/admin/gigs', [
            'gig_date' => now('America/Denver')->addDay()->toDateString(),
            'starts_at' => '19:00',
            'ends_at' => '22:00',
            'venue' => 'The Lift',
            'flyer' => UploadedFile::fake()->image('first.jpg'),
        ]);

        $gig = Gig::query()->first();
        $first = PublicUploads::root().$gig->flyer_path;

        $this->put('/admin/gigs/'.$gig->id, [
            'gig_date' => $gig->gig_date->toDateString(),
            'starts_at' => '19:00',
            'ends_at' => '22:00',
            'venue' => 'The Lift',
            'flyer' => UploadedFile::fake()->image('second.jpg'),
        ])->assertRedirect('/admin/gigs');

        $gig->refresh();
        $this->assertFileDoesNotExist($first);
        $this->assertFileExists(PublicUploads::root().$gig->flyer_path);
        $this->assertNotSame($first, PublicUploads::root().$gig->flyer_path);
    }

    public function test_saving_a_gig_shows_progress_and_a_result(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get('/admin/gigs/create')
            ->assertOk()
            ->assertSee('data-upload', false)
            ->assertSee('upload-progress', false);

        $this->actingAs($admin)
            ->postJson('/admin/gigs', [
                'gig_date' => now('America/Denver')->addDay()->toDateString(),
                'starts_at' => '19:00',
                'ends_at' => '23:00',
                'venue' => 'The Lift',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Gig added.')
            ->assertJsonPath('redirect', route('admin.gigs.index'));

        $this->actingAs($admin)
            ->postJson('/admin/gigs', [
                'venue' => 'The Lift',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gig_date', 'starts_at', 'ends_at']);
    }

    public function test_a_guest_cannot_manage_gigs(): void
    {
        $guest = User::factory()->create(['user_type_id' => 2]);

        $this->actingAs($guest)
            ->get('/admin/gigs')
            ->assertRedirect('/admin/songs');

        $this->assertSame(0, Gig::query()->count());
    }
}
