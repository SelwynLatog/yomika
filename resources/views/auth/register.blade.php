@extends('layouts.guest')

@section('title', 'Create Account')

@section('content')
    @if (! $registrationOpen)
        <h1 class="auth-title">Registration is closed</h1>
        <p class="auth-lede">An administrator has paused new accounts. If you already have one, you can still sign in.</p>
        <a href="{{ route('login') }}" class="glass-btn-primary auth-submit">Go to sign in</a>
    @else
        <h1 class="auth-title">Start your library</h1>
        <p class="auth-lede">Track what you watch and read, and keep every series in one place.</p>

        <form action="{{ route('register.store') }}" method="POST" class="auth-form">
            @csrf

            <x-auth-field name="name" label="Display name" autocomplete="name" required autofocus />
            <x-auth-field name="username" label="Username" hint="Letters, numbers, dashes and underscores." autocomplete="username" autocapitalize="none" spellcheck="false" required />
            <x-auth-field name="email" label="Email" type="email" autocomplete="email" required />
            <x-auth-field name="password" label="Password" type="password" hint="At least 8 characters." autocomplete="new-password" minlength="8" required />
            <x-auth-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" minlength="8" required />

            <button type="submit" class="glass-btn-primary auth-submit">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    @endif
@endsection
