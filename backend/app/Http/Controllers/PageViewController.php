<?php

namespace App\Http\Controllers;

use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PageViewController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'max:120', 'regex:/^\/(?!admin(?:\/|$))(?!api(?:\/|$))[a-z0-9#\/-]{0,119}$/'],
            'visitor' => ['required', 'uuid'],
            'referrer' => ['nullable', 'string', 'max:300'],
        ]);

        if (str_contains($data['path'], '//')) {
            abort(422);
        }

        $referrer = $data['referrer'] ?? null;
        if (! is_string($referrer) || ! preg_match('/^https?:\/\//', $referrer)) {
            $referrer = null;
        }

        PageView::query()->create([
            'path' => $data['path'],
            'visitor' => $data['visitor'],
            'referrer' => $referrer,
        ]);

        return response()->noContent();
    }
}
