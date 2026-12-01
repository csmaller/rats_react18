@extends('admin.layout')

@section('title', 'Gigs')

@section('content')
    <div class="toolbar">
        <h1>Gigs</h1>
        <a class="button" href="{{ route('admin.gigs.create') }}">Add gig</a>
    </div>

    <p class="hint">Upcoming shows, with one flyer each, appear on the home page. Every gig, past and upcoming, stays on the Gig Schedule calendar.</p>
    @unless ($instagramConnected)
        <p class="hint"><a href="{{ route('admin.instagram.edit') }}">Connect Instagram</a> to post a new flyer when you save a gig.</p>
    @endunless

    <h2>Upcoming</h2>
    @include('admin.gigs.table', ['gigs' => $upcoming, 'empty' => 'No upcoming gigs.'])

    <h2>Past</h2>
    @include('admin.gigs.table', ['gigs' => $archive, 'empty' => 'No past gigs.'])

    <dialog id="gig-preview" class="gig-preview">
        <button class="ghost gig-preview-close" type="button" data-close>Close</button>
        <img class="gig-preview-flyer" alt="" hidden>
        <div class="gig-preview-info">
            <p class="gig-preview-date"></p>
            <p class="gig-preview-venue"></p>
            <p class="gig-preview-location"></p>
            <p class="gig-preview-time"></p>
            <p class="gig-preview-description"></p>
        </div>
    </dialog>
    <script>
        const preview = document.getElementById('gig-preview');
        const flyer = preview.querySelector('.gig-preview-flyer');
        const date = preview.querySelector('.gig-preview-date');
        const venue = preview.querySelector('.gig-preview-venue');
        const location = preview.querySelector('.gig-preview-location');
        const time = preview.querySelector('.gig-preview-time');
        const description = preview.querySelector('.gig-preview-description');

        function openGig(row) {
            const note = JSON.parse(row.dataset.description || 'null');
            date.textContent = row.dataset.date || '';
            venue.textContent = row.dataset.venue || '';
            location.textContent = row.dataset.location || '';
            time.textContent = row.dataset.time || '';
            description.textContent = note || '';
            if (row.dataset.flyer) {
                flyer.src = row.dataset.flyer;
                flyer.alt = (row.dataset.venue || 'Gig') + ' flyer';
                flyer.hidden = false;
                preview.classList.remove('text-only');
            } else {
                flyer.removeAttribute('src');
                flyer.alt = '';
                flyer.hidden = true;
                preview.classList.add('text-only');
            }
            preview.showModal();
        }

        document.querySelectorAll('.gig-row').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (event.target.closest('a, button, form')) {
                    return;
                }
                openGig(row);
            });
            row.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' && event.key !== ' ') {
                    return;
                }
                event.preventDefault();
                openGig(row);
            });
        });

        preview.querySelector('[data-close]').addEventListener('click', () => preview.close());
    </script>
@endsection
