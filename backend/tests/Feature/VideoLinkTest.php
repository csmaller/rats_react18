<?php

namespace Tests\Feature;

use App\Models\MediaLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VideoLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_video_section_starts_with_the_two_youtube_shorts(): void
    {
        $this->getJson('/api/videos')
            ->assertOk()
            ->assertJsonCount(2, 'videos')
            ->assertJsonPath('videos.0.title', 'Walking on Sunshine :Kimball Arts Festival Park City 2025')
            ->assertJsonPath('videos.0.embed_url', 'https://www.youtube.com/embed/bbE6UXscLHk')
            ->assertJsonPath('videos.1.title', '90s Medley')
            ->assertJsonPath('videos.1.embed_url', 'https://www.youtube.com/embed/LhsGpiRIk4A');
    }

    public function test_a_non_youtube_link_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/youtube', [
                'title' => 'Not a video',
                'url' => 'https://soundcloud.com/rats/demo',
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('url');
    }

    public function test_a_youtube_link_is_rejected_when_the_video_does_not_exist(): void
    {
        Http::fake([
            'www.youtube.com/oembed*' => Http::response([], 404),
        ]);

        $this->actingAs(User::factory()->create())
            ->post('/admin/youtube', [
                'title' => 'Missing',
                'url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('url');

        $this->assertSame(0, MediaLink::query()->where('title', 'Missing')->count());
    }

    public function test_a_verified_youtube_link_can_be_saved(): void
    {
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => '90s Medley'], 200),
        ]);

        $this->actingAs(User::factory()->create())
            ->post('/admin/youtube', [
                'title' => '90s Medley',
                'url' => 'https://youtu.be/LhsGpiRIk4A',
                'is_published' => '1',
            ])
            ->assertRedirect('/admin/youtube');

        $this->assertNotNull(
            MediaLink::query()->where('platform', 'youtube')->where('url', 'https://youtu.be/LhsGpiRIk4A')->first()
        );
    }

    public function test_choosing_an_order_shifts_the_video_already_in_that_spot(): void
    {
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => 'Walking on Sunshine'], 200),
        ]);

        $first = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/bbE6UXscLHk')->firstOrFail();
        $second = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/LhsGpiRIk4A')->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->put('/admin/youtube/'.$first->id, [
                'title' => $first->title,
                'url' => $first->url,
                'sort_order' => 2,
                'is_published' => '1',
            ])
            ->assertRedirect('/admin/youtube');

        $this->assertSame(2, $first->fresh()->sort_order);
        $this->assertSame(1, $second->fresh()->sort_order);
    }

    public function test_saving_without_an_order_change_leaves_the_other_videos(): void
    {
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => '90s Medley'], 200),
        ]);

        $first = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/bbE6UXscLHk')->firstOrFail();
        $second = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/LhsGpiRIk4A')->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->put('/admin/youtube/'.$second->id, [
                'title' => '90s Medley live',
                'url' => $second->url,
                'sort_order' => 2,
                'is_published' => '1',
            ])
            ->assertRedirect('/admin/youtube');

        $this->assertSame(1, $first->fresh()->sort_order);
        $this->assertSame(2, $second->fresh()->sort_order);
        $this->assertSame('90s Medley live', $second->fresh()->title);
    }

    public function test_saving_a_shared_order_moves_the_other_video_down(): void
    {
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => '90s Medley'], 200),
        ]);

        $first = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/bbE6UXscLHk')->firstOrFail();
        $second = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/LhsGpiRIk4A')->firstOrFail();
        $second->update(['sort_order' => 2]);
        $first->update(['sort_order' => 2]);

        $this->actingAs(User::factory()->create())
            ->put('/admin/youtube/'.$first->id, [
                'title' => $first->title,
                'url' => $first->url,
                'sort_order' => 2,
                'is_published' => '1',
            ])
            ->assertRedirect('/admin/youtube');

        $this->assertSame(2, $first->fresh()->sort_order);
        $this->assertSame(1, $second->fresh()->sort_order);
    }

    public function test_moving_a_later_video_into_a_spot_shifts_the_one_there_down(): void
    {
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => 'Casey Jones'], 200),
        ]);

        $first = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/bbE6UXscLHk')->firstOrFail();
        $second = MediaLink::query()->where('url', 'https://www.youtube.com/shorts/LhsGpiRIk4A')->firstOrFail();
        $third = MediaLink::query()->create([
            'type' => MediaLink::TYPE_VIDEO,
            'platform' => 'youtube',
            'title' => 'Casey Jones',
            'url' => 'https://www.youtube.com/shorts/p5gZzs1aHfE',
            'sort_order' => 3,
            'is_published' => true,
        ]);

        $this->actingAs(User::factory()->create())
            ->put('/admin/youtube/'.$third->id, [
                'title' => $third->title,
                'url' => $third->url,
                'sort_order' => 2,
                'is_published' => '1',
            ])
            ->assertRedirect('/admin/youtube');

        $this->assertSame(1, $first->fresh()->sort_order);
        $this->assertSame(2, $third->fresh()->sort_order);
        $this->assertSame(3, $second->fresh()->sort_order);
    }
}
