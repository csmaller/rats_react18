<?php

namespace App\Http\Controllers;

use App\Models\Gig;
use Illuminate\Http\JsonResponse;

class GigController extends Controller
{
    public function upcoming(): JsonResponse
    {
        return response()->json([
            'gigs' => Gig::query()->upcoming()->get()->map->schedule()->values(),
        ]);
    }

    public function archive(): JsonResponse
    {
        return response()->json([
            'gigs' => Gig::query()->archive()->get()->map->schedule()->values(),
        ]);
    }

    public function schedule(): JsonResponse
    {
        return response()->json([
            'gigs' => Gig::query()
                ->orderBy('gig_date')
                ->orderBy('starts_at')
                ->orderBy('id')
                ->get()
                ->map->schedule()
                ->values(),
        ]);
    }
}
