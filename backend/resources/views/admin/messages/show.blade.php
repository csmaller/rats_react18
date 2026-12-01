@extends('admin.layout')

@section('title', $message->name)

@section('content')
    <div class="toolbar">
        <h1>{{ $message->name }}</h1>
        <a class="button ghost" href="{{ route('admin.messages.index') }}">All messages</a>
    </div>

    <div class="panel message">
        <p><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></p>
        <p class="hint">{{ $message->subject }} · {{ $message->created_at->timezone('America/Denver')->format('M j, Y g:i a') }}</p>
        <div class="message-body">{!! nl2br(e($message->message)) !!}</div>
    </div>
@endsection
