<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gig;
use App\Services\InstagramPublisher;
use App\Support\PublicUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GigController extends Controller
{
    public function index(): View
    {
        return view('admin.gigs.index', [
            'upcoming' => Gig::query()->upcoming()->get(),
            'archive' => Gig::query()->archive()->get(),
            'instagramConnected' => app(InstagramPublisher::class)->isConfigured(),
        ]);
    }

    public function create(): View
    {
        return view('admin.gigs.form', [
            'gig' => new Gig,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);
        $data['flyer_path'] = $request->hasFile('flyer')
            ? PublicUploads::store($request->file('flyer'), 'flyers')
            : null;

        $gig = Gig::query()->create($data);
        $message = 'Gig added.';

        if ($gig->flyer_path) {
            $message = app(InstagramPublisher::class)->publishNewFlyer($gig, $message);
        }

        return $this->saved($message);
    }

    public function edit(Gig $gig): View
    {
        return view('admin.gigs.form', [
            'gig' => $gig,
        ]);
    }

    public function update(Request $request, Gig $gig): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);
        $data['flyer_path'] = $gig->flyer_path;
        $replacedFlyer = $request->hasFile('flyer');

        if ($replacedFlyer) {
            PublicUploads::delete($gig->flyer_path);
            $data['flyer_path'] = PublicUploads::store($request->file('flyer'), 'flyers');
        } elseif ($request->boolean('remove_flyer')) {
            PublicUploads::delete($gig->flyer_path);
            $data['flyer_path'] = null;
        }

        $gig->update($data);
        $message = 'Gig updated.';

        if ($replacedFlyer && $gig->flyer_path) {
            $message = app(InstagramPublisher::class)->publishNewFlyer($gig, $message);
        }

        return $this->saved($message);
    }

    public function destroy(Gig $gig): RedirectResponse
    {
        PublicUploads::delete($gig->flyer_path);
        $gig->delete();

        return redirect()
            ->route('admin.gigs.index')
            ->with('status', 'Gig removed.');
    }

    private function saved(string $message): RedirectResponse|JsonResponse
    {
        if (request()->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('admin.gigs.index'),
            ]);
        }

        return redirect()
            ->route('admin.gigs.index')
            ->with('status', $message);
    }

    /**
     * @return array{gig_date: string, starts_at: string, ends_at: string, venue: string, location: ?string, description: ?string}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'gig_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'venue' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'flyer' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:8192'],
        ]);

        unset($data['flyer']);

        $data['location'] = isset($data['location']) && trim($data['location']) !== ''
            ? trim($data['location'])
            : null;

        $data['description'] = isset($data['description']) && trim($data['description']) !== ''
            ? trim($data['description'])
            : null;

        return $data;
    }
}
