<?php

namespace Tests\Feature;

use App\Models\Biography;
use App\Models\ContactMessage;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_add_a_song_manage_messages_and_edit_a_bio(): void
    {
        $guest = User::factory()->create(['user_type_id' => 2]);
        $member = Biography::query()->create([
            'name' => 'Max Steel',
            'slug' => 'max-steel',
            'instruments' => 'bass',
            'role' => 'bass',
            'bio' => 'Plays bass.',
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $message = ContactMessage::query()->create([
            'name' => 'Alex Rider',
            'email' => 'alex@example.com',
            'subject' => 'Website contact',
            'message' => 'Can you play Friday?',
        ]);

        $this->actingAs($guest)
            ->post('/admin/songs', [
                'title' => 'Santeria',
                'artist' => 'Sublime',
                'sort_order' => 2,
                'is_published' => 1,
            ])
            ->assertRedirect('/admin/songs');

        $this->assertDatabaseHas('songs', ['title' => 'Santeria']);

        $this->get('/admin/messages/'.$message->id)
            ->assertOk()
            ->assertSee('Can you play Friday?');
        $this->assertNotNull($message->fresh()->read_at);

        $this->put('/admin/lineup/'.$member->id, [
            'name' => 'Max Steel',
            'instruments' => 'bass and vocals',
            'bio' => 'Plays bass and sings.',
            'sort_order' => 1,
            'is_published' => 1,
        ])->assertRedirect();

        $this->assertSame('Plays bass and sings.', $member->fresh()->bio);

        $this->post('/admin/lineup', [
            'name' => 'New Person',
            'instruments' => 'drums',
            'bio' => 'A new bio that is long enough.',
            'is_published' => 1,
        ])->assertRedirect('/admin/songs');
        $this->assertDatabaseMissing('biographies', ['name' => 'New Person']);

        $song = Song::query()->where('title', 'Santeria')->first();
        $this->delete('/admin/songs/'.$song->id)->assertRedirect('/admin/songs');
        $this->assertModelExists($song);
    }
}
