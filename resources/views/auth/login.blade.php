@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<section class="card narrow">
    <h1>Sign in</h1>

    <form method="POST" action="{{ route('login') }}" class="form">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>

        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>

    <p class="muted small">No account yet? <a class="link" href="{{ route('register') }}">Sign up</a></p>
</section>
@endsection
