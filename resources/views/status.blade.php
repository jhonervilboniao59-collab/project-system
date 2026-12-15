@extends('layouts.app')

@section('title', 'Queue #'.$entry->queue_number)

@section('content')
<section class="card center" id="queue"
         data-url="{{ route('queue.status.json', $entry->token) }}"
         data-initial="{{ json_encode($data) }}">
    <p class="muted">Hi {{ $entry->name }}, your number is</p>
    <div class="big-number" id="number">#{{ $entry->queue_number }}</div>
    <span class="pill" id="status"></span>

    <div class="stats" id="wait-info">
        <div class="stat"><span class="stat-value" id="ahead">–</span><span class="stat-label">Ahead of you</span></div>
        <div class="stat"><span class="stat-value" id="est">–</span><span class="stat-label">Estimated wait</span></div>
    </div>

    <p class="serving">Now serving: <strong id="now-serving">—</strong></p>
    <p class="muted small" id="conn" hidden>Connection lost. Retrying…</p>
    <p class="muted small">This page updates by itself. Keep it open, or bookmark it and come back.</p>

    <form method="POST" action="{{ route('queue.cancel', $entry->token) }}" id="cancel-form"
          onsubmit="return confirm('Leave the queue? You will lose your place.');">
        @csrf
        <button type="submit" class="btn btn-ghost">Leave the queue</button>
    </form>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/status.js') }}"></script>
@endpush
