@extends('layouts.app')

@section('title', 'Queue dashboard')

@section('nav')
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="btn btn-ghost btn-small">Sign out</button>
    </form>
@endsection

@section('content')
<div id="admin"
     data-entries="{{ route('admin.entries') }}"
     data-call-next="{{ route('admin.callNext') }}"
     data-walk-in="{{ route('admin.walkIn') }}"
     data-entry-base="{{ url('admin/api/entries') }}">

    <section class="card">
        <div class="stats">
            <div class="stat"><span class="stat-value" id="s-waiting">0</span><span class="stat-label">Waiting</span></div>
            <div class="stat"><span class="stat-value" id="s-serving">0</span><span class="stat-label">Being served</span></div>
            <div class="stat"><span class="stat-value" id="s-done">0</span><span class="stat-label">Done today</span></div>
        </div>
        <button type="button" class="btn btn-primary btn-big" id="call-next">Call next customer</button>
        <p class="muted small" id="toast" aria-live="polite"></p>
    </section>

    <section class="card">
        <h2>Add walk-in</h2>
        <form id="walk-in" class="form inline">
            <input name="name" type="text" placeholder="Name" maxlength="100" required>
            <input name="phone" type="tel" placeholder="Mobile (optional)">
            <input name="email" type="email" placeholder="Email (optional)">
            <button type="submit" class="btn">Add</button>
        </form>
    </section>

    <section class="card">
        <h2>Today's queue</h2>
        <div class="table-scroll">
            <table>
                <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Joined</th><th>Status</th><th></th></tr></thead>
                <tbody id="rows"></tbody>
            </table>
        </div>
        <p class="muted" id="empty" hidden>Nobody in the queue yet.</p>
    </section>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin.js') }}"></script>
@endpush
