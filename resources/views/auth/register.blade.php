@extends('layouts.guest')

@section('title', 'Create Account')

@section('content')
    <h1 class="text-xl font-bold mb-1">Create your library</h1>
    <p class="text-xs opacity-75 mb-5">Catalog anime &amp; manga, track progress, and curate collections.</p>

    @if (! $registrationOpen)
        <div class="glass-card p-4 text-sm text-center space-y-3">
            <p class="font-semibold">Registration is currently closed.</p>
            <p class="text-xs opacity-75">Please contact an administrator or sign in with an existing account.</p>
            <a href="{{ route('login') }}" class="glass-btn-primary inline-flex">Back to Sign In</a>
        </div>
    @else
        <form action="{{ route('register.store') }}" method="POST" class="space-y-3.5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Display Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus class="glass-input">
            </div>

            <div>
                <label for="username" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required class="glass-input" placeholder="letters, numbers, _ or -">
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="glass-input">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Password (min 8 chars)</label>
                <input id="password" name="password" type="password" required minlength="8" class="glass-input">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="glass-input">
            </div>

            <button type="submit" class="w-full glass-btn-primary !py-2.5 text-sm mt-2">Create Account</button>

            <p class="text-center text-xs opacity-80 pt-1">
                Already have an account? <a href="{{ route('login') }}" class="underline font-semibold">Sign In</a>
            </p>
        </form>
    @endif
@endsection
