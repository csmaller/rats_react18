<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\GigController;
use App\Http\Controllers\EpkController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PageViewController;
use App\Http\Requests\Admin\YouTubeLinkRequest;
use App\Models\FeaturedVideo;
use App\Models\MediaLink;
use App\Models\Song;
use Illuminate\Support\Facades\Route;

Route::get('/songs', function () {
    return Song::query()
        ->where('is_published', true)
        ->orderBy('sort_order')
        ->orderBy('title')
        ->get(['id', 'title', 'artist']);
});

Route::get('/epk', EpkController::class);
Route::get('/members/{biography:slug}', [MemberController::class, 'show']);

Route::post('/page-views', [PageViewController::class, 'store'])->middleware('throttle:120,1');

Route::get('/contact', [ContactController::class, 'show']);
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1');

Route::get('/videos', function () {
    return [
        'videos' => MediaLink::query()
            ->where('type', MediaLink::TYPE_VIDEO)
            ->where('platform', 'youtube')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->orderBy('id')
            ->get(['title', 'url'])
            ->map(function (MediaLink $link): ?array {
                $id = YouTubeLinkRequest::videoId($link->url);

                if ($id === null) {
                    return null;
                }

                return [
                    'title' => $link->title,
                    'url' => $link->url,
                    'embed_url' => 'https://www.youtube.com/embed/'.$id,
                ];
            })
            ->filter()
            ->values(),
    ];
});

Route::get('/gigs', [GigController::class, 'upcoming']);
Route::get('/gigs/archive', [GigController::class, 'archive']);
Route::get('/gigs/schedule', [GigController::class, 'schedule']);

Route::get('/main-video', function () {
    $video = FeaturedVideo::query()
        ->where('is_active', true)
        ->where('source', FeaturedVideo::SOURCE_UPLOAD)
        ->whereNotNull('file_path')
        ->first();

    return [
        'video' => $video ? [
            'title' => $video->title,
            'url' => $video->file_path,
        ] : null,
    ];
});
