@extends('admin.layout')

@section('title', 'Messages')

@section('content')
    <div class="toolbar">
        <h1>Messages</h1>
    </div>

    <p class="hint">These are the contact forms sent from the site. Opening one marks it read.</p>

    <form method="POST" action="{{ route('admin.messages.update') }}">
        @csrf
        <div class="toolbar message-actions">
            <label class="check">
                <input type="checkbox" id="select-all-messages" aria-label="Select all messages">
                Select all
            </label>
            <div class="actions">
                <button type="submit" name="action" value="read">Mark read</button>
                <button class="danger" type="submit" name="action" value="delete" onclick="return confirm('Delete the selected messages?')">Delete</button>
            </div>
        </div>

        <div class="panel">
            <table>
                <thead>
                    <tr>
                        <th></th>
                        <th>When</th>
                        <th>From</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr @class(['unread' => $message->read_at === null])>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $message->id }}" aria-label="Select {{ $message->name }}">
                            </td>
                            <td>{{ $message->created_at->timezone('America/Denver')->format('M j, g:i a') }}</td>
                            <td>
                                <a href="{{ route('admin.messages.show', $message) }}">{{ $message->name }}</a>
                            </td>
                            <td>{{ $message->email }}</td>
                            <td>{{ $message->subject }}</td>
                            <td>
                                @if ($message->read_at === null)
                                    <span class="badge unread-badge">Unread</span>
                                @else
                                    <span class="badge">Read</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No contact forms yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <script>
        const selectAll = document.getElementById('select-all-messages');
        if (selectAll) {
            selectAll.addEventListener('change', () => {
                document.querySelectorAll('input[name="ids[]"]').forEach((box) => {
                    box.checked = selectAll.checked;
                });
            });
        }
    </script>
@endsection
