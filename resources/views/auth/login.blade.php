@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-lede">Sign in to pick up where you left off.</p>

    <form action="{{ route('login.store') }}" method="POST" class="auth-form">
        @csrf

        <x-auth-field name="login" label="Email or username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />
        <x-auth-field name="password" label="Password" type="password" autocomplete="current-password" required />

        <label class="auth-check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Keep me signed in</span>
        </label>

        <button type="submit" class="glass-btn-primary auth-submit">Sign in</button>
    </form>

    <p class="auth-switch">Forgot your password? Ask an admin for a reset link.</p>

    @if ($appRegistrationOpen ?? true)
        <p class="auth-switch">New to {{ $appSiteName ?? 'YOMIKA' }}? <a href="{{ route('register') }}">Create an account</a></p>
    @endif
@endsection
