<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_unread_contact_forms_show_in_the_inbox_and_on_the_nav(): void
    {
        ContactMessage::query()->create([
            'name' => 'Alex Rider',
            'email' => 'alex@example.com',
            'subject' => 'Website contact',
            'message' => 'Can you play Park City in March?',
        ]);
        ContactMessage::query()->create([
            'name' => 'Jamie Cole',
            'email' => 'jamie@example.com',
            'subject' => 'Website contact',
            'message' => 'What is your rate for a private party?',
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/admin/messages')
            ->assertOk()
            ->assertSee('Alex Rider')
            ->assertSee('Jamie Cole')
            ->assertSee('nav-count', false)
            ->assertSee('>2<', false);

        $message = ContactMessage::query()->where('email', 'alex@example.com')->first();

        $this->get('/admin/messages/'.$message->id)
            ->assertOk()
            ->assertSee('Can you play Park City in March?')
            ->assertSee('>1<', false);

        $this->assertNotNull($message->fresh()->read_at);

        $this->get('/admin/messages')->assertDontSee('>2<', false);
    }

    public function test_selected_messages_can_be_marked_read_or_deleted(): void
    {
        $keep = ContactMessage::query()->create([
            'name' => 'Alex Rider',
            'email' => 'alex@example.com',
            'subject' => 'Website contact',
            'message' => 'Keep this one.',
        ]);
        $drop = ContactMessage::query()->create([
            'name' => 'Jamie Cole',
            'email' => 'jamie@example.com',
            'subject' => 'Website contact',
            'message' => 'Remove this one.',
        ]);

        $this->actingAs(User::factory()->create())
            ->post('/admin/messages', [
                'action' => 'read',
                'ids' => [$keep->id],
            ])
            ->assertRedirect('/admin/messages');

        $this->assertNotNull($keep->fresh()->read_at);
        $this->assertNull($drop->fresh()->read_at);

        $this->post('/admin/messages', [
            'action' => 'delete',
            'ids' => [$drop->id],
        ])->assertRedirect('/admin/messages');

        $this->assertModelMissing($drop);
        $this->assertModelExists($keep);
    }

    public function test_a_guest_cannot_change_messages(): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Alex Rider',
            'email' => 'alex@example.com',
            'subject' => 'Website contact',
            'message' => 'Hello',
        ]);

        $this->post('/admin/messages', [
            'action' => 'delete',
            'ids' => [$message->id],
        ])->assertRedirect('/admin/login');

        $this->assertModelExists($message);
    }

    public function test_a_guest_cannot_read_messages(): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Alex Rider',
            'email' => 'alex@example.com',
            'subject' => 'Website contact',
            'message' => 'Hello',
        ]);

        $this->get('/admin/messages')->assertRedirect('/admin/login');
        $this->get('/admin/messages/'.$message->id)->assertRedirect('/admin/login');
        $this->assertNull($message->fresh()->read_at);
    }
}
