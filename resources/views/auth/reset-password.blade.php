@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    @if (! $linkIsValid || $errors->has('token'))
        <h1 class="auth-title">This reset link has expired</h1>
        <p class="auth-lede">Reset links work once and only for a limited time. Ask an administrator for a new one.</p>
        <a href="{{ route('login') }}" class="glass-btn-primary auth-submit">Go to sign in</a>
    @else
        <h1 class="auth-title">Choose a new password</h1>
        <p class="auth-lede">For the account {{ $email }}. You'll sign in with it next.</p>

        <form action="{{ route('password.store') }}" method="POST" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <x-auth-field name="password" label="New password" type="password" hint="At least 8 characters." autocomplete="new-password" minlength="8" required autofocus />
            <x-auth-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" minlength="8" required />

            <button type="submit" class="glass-btn-primary auth-submit">Save new password</button>
        </form>
    @endif
@endsection
