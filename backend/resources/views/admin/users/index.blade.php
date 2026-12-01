@extends('admin.layout')

@section('title', 'Users')

@section('content')
    <div class="toolbar">
        <h1>Users</h1>
    </div>

    <p class="hint">Admin accounts can use the whole desk. Guest accounts can add songs, manage messages, and edit lineup bios and photos.</p>

    <form class="panel" method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <label>
            Name
            <input type="text" name="name" value="{{ old('name') }}" required>
            @error('name')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            Email
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="off">
            @error('email')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            User type
            <select name="user_type_id" required>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}" @selected((string) old('user_type_id') === (string) $type->id)>{{ ucfirst($type->name) }}</option>
                @endforeach
            </select>
            @error('user_type_id')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            Password
            <input type="password" name="password" required autocomplete="new-password" minlength="8">
            @error('password')<span class="error">{{ $message }}</span>@enderror
        </label>
        <label>
            Confirm password
            <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8">
        </label>
        <button type="submit">Add user</button>
    </form>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Type</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ ucfirst($user->userType?->name ?? 'guest') }}</td>
                        <td class="actions">
                            <a class="button ghost" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                            @if (auth()->id() !== $user->id)
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="danger" type="submit">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">No users yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
