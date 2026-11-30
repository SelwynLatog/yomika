@extends('layouts.app')

@section('title', 'Admin Settings')

@section('content')
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-4">System Settings &amp; Announcements</h1>
    @include('admin._nav')

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <form action="{{ route('admin.settings.update') }}" method="POST" class="glass-card p-6 space-y-4">
            @csrf
            @method('PUT')
            <h2 class="text-base font-bold">Platform Configuration</h2>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Site Name</label>
                <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required class="glass-input text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Items Per Page</label>
                <input type="number" name="items_per_page" value="{{ old('items_per_page', $settings['items_per_page']) }}" min="12" max="60" required class="glass-input text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Default Wallpaper (from public/images/bg)</label>
                <select name="background_image" class="glass-input text-sm">
                    <option value="">First alphabetically (default)</option>
                    @foreach ($wallpapers as $wp)
                        <option value="{{ $wp['filename'] }}" @selected($settings['background_image'] === $wp['filename'])>{{ $wp['filename'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Announcement Banner (optional)</label>
                <textarea name="announcement_banner" rows="2" placeholder="Leave empty to hide banner" class="glass-input text-sm">{{ old('announcement_banner', $settings['announcement_banner']) }}</textarea>
            </div>

            <x-toggle name="registration_open" :checked="$settings['registration_open']" label="Allow New Registrations" description="Disable to make YOMIKA invite/admin-only." />

            <div class="flex justify-end pt-2">
                <button type="submit" class="glass-btn-primary text-xs">Save Settings</button>
            </div>
        </form>

        <form action="{{ route('admin.announcements.store') }}" method="POST" class="glass-card p-6 space-y-4 h-fit">
            @csrf
            <h2 class="text-base font-bold">Broadcast Announcement</h2>
            <p class="text-xs opacity-75">Send an in-app database notification to all active users who opted in to announcements.</p>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Notification Title</label>
                <input type="text" name="title" required placeholder="e.g. Winter Catalog Update" class="glass-input text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Message</label>
                <textarea name="message" rows="3" required placeholder="What would you like to announce?" class="glass-input text-sm"></textarea>
            </div>

            <x-toggle name="pin_banner" :checked="false" label="Also Pin as Top Banner" description="Display this message across the top of the app window." />

            <div class="flex justify-end pt-2">
                <button type="submit" class="glass-btn-primary text-xs">Send Broadcast</button>
            </div>
        </form>
    </div>
@endsection
