@extends('admin.layout')

@section('title', $gig->exists ? 'Edit gig' : 'Add gig')

@section('content')
    <div class="toolbar">
        <h1>{{ $gig->exists ? 'Edit gig' : 'Add gig' }}</h1>
        <a class="button ghost" href="{{ route('admin.gigs.index') }}">Back to gigs</a>
    </div>

    <form class="panel" method="POST" enctype="multipart/form-data" data-upload action="{{ $gig->exists ? route('admin.gigs.update', $gig) : route('admin.gigs.store') }}">
        @csrf
        @if ($gig->exists)
            @method('PUT')
        @endif

        <label>
            Date
            <input type="date" name="gig_date" value="{{ old('gig_date', $gig->exists ? $gig->gig_date->toDateString() : '') }}" required>
            @error('gig_date')<span class="error">{{ $message }}</span>@enderror
        </label>

        <label>
            Start time
            <input type="time" name="starts_at" value="{{ old('starts_at', $gig->exists ? $gig->formTime('starts_at') : '') }}" required>
            @error('starts_at')<span class="error">{{ $message }}</span>@enderror
        </label>

        <label>
            End time
            <input type="time" name="ends_at" value="{{ old('ends_at', $gig->exists ? $gig->formTime('ends_at') : '') }}" required>
            @error('ends_at')<span class="error">{{ $message }}</span>@enderror
        </label>

        <label>
            Venue
            <input type="text" name="venue" value="{{ old('venue', $gig->venue) }}" required>
            @error('venue')<span class="error">{{ $message }}</span>@enderror
        </label>

        <label>
            Location
            <input type="text" name="location" value="{{ old('location', $gig->location) }}" placeholder="Park City, Utah">
            @error('location')<span class="error">{{ $message }}</span>@enderror
        </label>
        <p class="hint">Optional. This place is added to the Instagram post.</p>

        <label>
            Description
            <textarea name="description" rows="5">{{ old('description', $gig->description) }}</textarea>
            @error('description')<span class="error">{{ $message }}</span>@enderror
        </label>

        <div class="file-field">
            <span>Flyer</span>
            <div class="file-picker">
                <label class="button">
                    Choose file
                    <input type="file" name="flyer" accept="image/jpeg,image/png,image/webp,image/gif">
                </label>
                <span class="file-name">No file chosen</span>
            </div>
            @error('flyer')<span class="error">{{ $message }}</span>@enderror
        </div>
        <script>
            document.querySelector('.file-field input[type="file"]').addEventListener('change', (event) => {
                const input = event.currentTarget;
                const name = input.files[0] ? input.files[0].name : 'No file chosen';
                input.closest('.file-picker').querySelector('.file-name').textContent = name;
            });
        </script>
        @if ($gig->flyer_path)
            <img class="flyer-preview" src="{{ $gig->flyer_path }}" alt="">
            <label class="check">
                <input type="checkbox" name="remove_flyer" value="1" @checked(old('remove_flyer'))>
                Remove the current flyer
            </label>
        @endif
        <p class="hint">One flyer per gig. A new upload replaces the current flyer.</p>

        <div class="upload-progress" hidden>
            <div class="upload-progress-bar"></div>
        </div>
        <p class="hint upload-progress-label" hidden>0%</p>

        <button type="submit">{{ $gig->exists ? 'Save gig' : 'Add gig' }}</button>
    </form>
@endsection
