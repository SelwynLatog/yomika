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
                <label for="setting-site-name" class="field-label">Site Name</label>
                <input id="setting-site-name" type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required class="glass-input text-sm">
                <x-field-error name="site_name" />
            </div>

            <div>
                <label for="setting-items-per-page" class="field-label">Items Per Page</label>
                <input id="setting-items-per-page" type="number" name="items_per_page" value="{{ old('items_per_page', $settings['items_per_page']) }}" min="12" max="60" required class="glass-input text-sm">
                <x-field-error name="items_per_page" />
            </div>

            <div>
                <label for="setting-background-image" class="field-label">Default Wallpaper (from public/images/bg)</label>
                <select id="setting-background-image" name="background_image" class="glass-input text-sm">
                    <option value="">First alphabetically (default)</option>
                    @foreach ($wallpapers as $wp)
                        <option value="{{ $wp['filename'] }}" @selected($settings['background_image'] === $wp['filename'])>{{ $wp['filename'] }}</option>
                    @endforeach
                </select>
                <x-field-error name="background_image" />
            </div>

            <div>
                <label for="setting-announcement-banner" class="field-label">Announcement Banner (optional)</label>
                <textarea id="setting-announcement-banner" name="announcement_banner" rows="2" placeholder="Leave empty to hide banner" class="glass-input text-sm">{{ old('announcement_banner', $settings['announcement_banner']) }}</textarea>
                <x-field-error name="announcement_banner" />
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
                <label for="setting-title" class="field-label">Notification Title</label>
                <input id="setting-title" type="text" name="title" required placeholder="e.g. Winter Catalog Update" class="glass-input text-sm">
                <x-field-error name="title" />
            </div>

            <div>
                <label for="setting-message" class="field-label">Message</label>
                <textarea id="setting-message" name="message" rows="3" required placeholder="What would you like to announce?" class="glass-input text-sm"></textarea>
                <x-field-error name="message" />
            </div>

            <x-toggle name="pin_banner" :checked="false" label="Also Pin as Top Banner" description="Display this message across the top of the app window." />

            <div class="flex justify-end pt-2">
                <button type="submit" class="glass-btn-primary text-xs">Send Broadcast</button>
            </div>
        </form>
    </div>
@endsection
