@extends('admin.layout')

@section('title', 'Edit user')

@section('content')
    <div class="toolbar">
        <h1>Edit user</h1>
        <a class="button ghost" href="{{ route('admin.users.index') }}">All users</a>
    </div>

    <form class="panel" method="POST" action="{{ route('admin.users.update', $user) }}">
        @csrf
        @method('PUT')
        <label>
            Name
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            Email
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="off">
            @error('email')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            User type
            <select name="user_type_id" required>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}" @selected((string) old('user_type_id', $user->user_type_id) === (string) $type->id)>{{ ucfirst($type->name) }}</option>
                @endforeach
            </select>
            @error('user_type_id')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            New password
            <input type="password" name="password" autocomplete="new-password" minlength="8">
            @error('password')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            Confirm new password
            <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8">
        </label>
        <p class="hint">Leave the password blank to keep the current one.</p>
        <button type="submit">Save user</button>
    </form>
@endsection
