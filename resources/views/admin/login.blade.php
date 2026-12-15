@extends('layouts.app')

@section('title', 'Staff sign in')

@section('content')
<section class="card narrow">
    <h1>Staff sign in</h1>
    <form method="POST" action="{{ route('admin.login') }}" class="form">
        @csrf
        <label for="pin">PIN</label>
        <input id="pin" name="pin" type="password" inputmode="numeric" required autofocus>
        @error('pin') <p class="error">{{ $message }}</p> @enderror
        <button type="submit" class="btn btn-primary">Sign in</button>
    </form>
</section>
@endsection
