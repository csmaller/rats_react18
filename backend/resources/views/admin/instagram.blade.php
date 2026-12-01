@extends('admin.layout')

@section('title', 'Instagram')

@section('content')
    <div class="toolbar">
        <h1>Instagram</h1>
    </div>

    @if ($usingEnvToken)
        <p class="hint">The token in the server env file is on. Saving a gig with a flyer posts it to @rageagainstthesupremes on Instagram.</p>
    @elseif ($connection->isConnected())
        <p class="hint">Connected to {{ $connection->page_name ?: 'the Meta Page' }}. Saving a gig with a flyer posts that flyer to the Facebook Page and to Instagram.</p>
        <form method="POST" action="{{ route('admin.instagram.destroy') }}">
            @csrf
            @method('DELETE')
            <button class="danger" type="submit">Disconnect</button>
        </form>
    @else
        <p class="hint">Connect the Meta business Page that owns @rageagainstthesupremes. The Instagram account has to be a professional account linked to that Page. The person who connects must be an admin of both the Page and the Meta app.</p>
        <ol class="hint">
            <li>Create a Business app at developers.facebook.com and add the Instagram product.</li>
            <li>Add this OAuth redirect URI: <code>{{ $redirectUri }}</code></li>
            <li>Save the App ID and secret below, then choose Connect and approve the Page.</li>
        </ol>
    @endif

    @unless ($usingEnvToken)
    @if ($pages !== [])
        <form class="panel" method="POST" action="{{ route('admin.instagram.choose') }}">
            @csrf
            <p>Which Page should receive new gigs?</p>
            @foreach ($pages as $index => $page)
                <label class="check">
                    <input type="radio" name="page" value="{{ $index }}" @checked($index === 0) required>
                    {{ $page['page_name'] }}
                </label>
            @endforeach
            <button type="submit">Use this Page</button>
        </form>
    @endif

    <form class="panel" method="POST" action="{{ route('admin.instagram.update') }}">
        @csrf
        @method('PUT')

        <label>
            App ID
            <input type="text" name="app_id" value="{{ old('app_id', $connection->app_id) }}" required>
            @error('app_id')<span class="error">{{ $message }}</span>@enderror
        </label>

        <label>
            App secret
            <input type="password" name="app_secret" value="" placeholder="{{ $connection->app_secret ? 'Saved. Leave blank to keep it.' : '' }}" @unless($connection->app_secret) required @endunless>
            @error('app_secret')<span class="error">{{ $message }}</span>@enderror
        </label>

        <button type="submit">Save Meta app</button>
    </form>

    @if ($connection->isReady() && ! $connection->isConnected())
        <form method="POST" action="{{ route('admin.instagram.connect') }}">
            @csrf
            <button type="submit">Connect</button>
        </form>
    @endif
    @endunless
@endsection
