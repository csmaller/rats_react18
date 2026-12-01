<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages.index', [
            'messages' => ContactMessage::query()->latest()->get(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->read_at === null) {
            $message->forceFill(['read_at' => now()])->save();
        }

        return view('admin.messages.show', [
            'message' => $message,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:read,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one message.',
            'ids.min' => 'Select at least one message.',
        ]);

        $messages = ContactMessage::query()->whereIn('id', $data['ids']);

        if ($data['action'] === 'delete') {
            $messages->delete();

            return redirect()->route('admin.messages.index')->with('status', 'Deleted.');
        }

        $messages->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->route('admin.messages.index')->with('status', 'Marked as read.');
    }
}
