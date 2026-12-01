<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Venue</th>
                <th>Flyer</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($gigs as $gig)
                @php($schedule = $gig->schedule())
                <tr
                    class="gig-row"
                    tabindex="0"
                    data-date="{{ $schedule['date_label'] }}"
                    data-time="{{ $schedule['starts_at'] }} – {{ $schedule['ends_at'] }}"
                    data-venue="{{ $gig->venue }}"
                    data-location="{{ $gig->location }}"
                    data-description="{{ json_encode($gig->description) }}"
                    data-flyer="{{ $gig->flyer_path }}"
                >
                    <td>{{ $schedule['date_label'] }}</td>
                    <td>{{ $schedule['starts_at'] }} – {{ $schedule['ends_at'] }}</td>
                    <td>{{ $gig->venue }}</td>
                    <td>{{ $gig->flyer_path ? 'Yes' : 'None' }}</td>
                    <td class="actions">
                        <a class="button ghost" href="{{ route('admin.gigs.edit', $gig) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.gigs.destroy', $gig) }}" onsubmit="return confirm('Remove this gig?')">
                            @csrf
                            @method('DELETE')
                            <button class="danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">{{ $empty }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
