@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <h1 class="text-xl font-bold mb-1">Welcome back</h1>
    <p class="text-xs opacity-75 mb-5">Sign in with your email or username to open your library.</p>

    <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
        @csrf

        <div>
            <label for="login" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1.5">Email or Username</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                   placeholder="selwatch or selwatch@gmail.com" class="glass-input">
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1.5">Password</label>
            <input id="password" name="password" type="password" required class="glass-input">
        </div>

        <div class="flex items-center justify-between text-xs pt-1">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded-sm border-white/40 bg-white/10">
                <span>Remember me</span>
            </label>
            @if ($appRegistrationOpen ?? true)
                <a href="{{ route('register') }}" class="underline opacity-85 hover:opacity-100">Create account</a>
            @endif
        </div>

        <button type="submit" class="w-full glass-btn-primary !py-2.5 text-sm">Sign In</button>
    </form>
@endsection
