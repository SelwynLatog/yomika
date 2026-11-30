@extends('layouts.app')

@section('title', 'Access Denied')

@section('content')
    <div class="py-16 text-center max-w-lg mx-auto">
        <div class="text-6xl font-black opacity-80 mb-3">403</div>
        <h1 class="text-2xl font-bold mb-2">You do not have access to this page</h1>
        <p class="text-sm opacity-80 mb-6">
            {{ $exception?->getMessage() ?: 'This space is restricted to its owner or platform administrators.' }}
        </p>
        <div class="flex items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="glass-btn-primary">Return Home</a>
            <a href="{{ route('catalog.index') }}" class="glass-btn">Browse Catalog</a>
        </div>
    </div>
@endsection
