@extends('layouts.app')

@section('title', 'Join the queue')

@section('content')
<section class="card">
    <h1>Skip the waiting room</h1>
    <p class="muted">Get a queue number, go do something else, and we will tell you by SMS and email when it is almost your turn.</p>

    <div class="stats">
        <div class="stat"><span class="stat-value">{{ $nowServing ? '#'.$nowServing : '—' }}</span><span class="stat-label">Now serving</span></div>
        <div class="stat"><span class="stat-value">{{ $waiting }}</span><span class="stat-label">Waiting</span></div>
        <div class="stat"><span class="stat-value">~{{ $eta }}<small> min</small></span><span class="stat-label">If you join now</span></div>
    </div>

    @auth
        @if ($myEntry)
            <div class="notice">You are already in today's queue as <strong>#{{ $myEntry->queue_number }}</strong>.</div>
            <a class="btn btn-primary" href="{{ route('queue.status', $myEntry->token) }}">See my place in line</a>
        @else
            <p>Joining as <strong>{{ auth()->user()->name }}</strong>. Alerts go to {{ auth()->user()->email }}@if (auth()->user()->phone) and {{ auth()->user()->phone }}@endif.</p>
            @unless (auth()->user()->phone)
                <p class="muted small">Your account has no mobile number, so you will only get email alerts.</p>
            @endunless

            <form method="POST" action="{{ route('queue.store') }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-big">Get my queue number</button>
            </form>
        @endif
    @else
        <div class="notice">Sign in or create a free account to join the queue.</div>
        <div class="button-row">
            <a class="btn btn-primary" href="{{ route('register') }}">Sign up</a>
            <a class="btn" href="{{ route('login') }}">Sign in</a>
        </div>
    @endauth
</section>
@endsection
