@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
<section class="card narrow">
    <h1>Create your account</h1>
    <p class="muted">One account lets you join the queue in one tap and get alerts by SMS and email.</p>

    <form method="POST" action="{{ route('register') }}" class="form">
        @csrf
        <label for="name">Full name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="100" required autofocus>
        @error('name') <p class="error">{{ $message }}</p> @enderror

        <label for="email">Gmail / email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" required>
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label for="phone">Mobile number <span class="muted">(for SMS alerts)</span></label>
        <input id="phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone') }}" placeholder="09XX XXX XXXX">
        @error('phone') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Password <span class="muted">(at least 6 characters)</span></label>
        <input id="password" name="password" type="password" required>
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required>

        <button type="submit" class="btn btn-primary">Sign up</button>
    </form>

    <p class="muted small">Already have an account? <a class="link" href="{{ route('login') }}">Sign in</a></p>
</section>
@endsection
