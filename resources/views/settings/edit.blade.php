@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="max-w-3xl mx-auto" x-data="{ tab: '{{ $tab }}' }">
        <h1 class="text-2xl sm:text-3xl font-extrabold mb-2">Settings</h1>
        <p class="text-xs sm:text-sm opacity-75 mb-5">Manage your account, notification preferences, and Liquid Glass appearance.</p>

        {{-- Reference-2 Style Underline Tabs --}}
        <div class="glass-tabs mb-6">
            <button type="button" @click="tab = 'account'" class="glass-tab" :class="tab === 'account' && 'is-active'">Account</button>
            <button type="button" @click="tab = 'notifications'" class="glass-tab" :class="tab === 'notifications' && 'is-active'">Notifications</button>
            <button type="button" @click="tab = 'appearance'" class="glass-tab" :class="tab === 'appearance' && 'is-active'">Appearance</button>
        </div>

        {{-- Account Tab --}}
        <div x-show="tab === 'account'" class="space-y-6">
            <form action="{{ route('settings.profile.update') }}" method="POST" enctype="multipart/form-data" class="glass-card p-6 space-y-4">
                @csrf
                @method('PUT')
                <h2 class="text-base font-bold">Profile Details</h2>

                <div class="flex items-center gap-4">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-full object-cover border border-white/40 shadow-sm">
                    <div>
                        <label for="account-avatar" class="field-label">Avatar Image</label>
                        <input id="account-avatar" type="file" name="avatar" accept="image/*" class="text-xs">
                        <x-field-error name="avatar" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="account-name" class="field-label">Name</label>
                        <input id="account-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="glass-input text-sm">
                        <x-field-error name="name" />
                    </div>
                    <div>
                        <label for="account-username" class="field-label">Username</label>
                        <input id="account-username" type="text" name="username" value="{{ old('username', $user->username) }}" required class="glass-input text-sm">
                        <x-field-error name="username" />
                    </div>
                </div>

                <div>
                    <label for="account-bio" class="field-label">Bio</label>
                    <textarea id="account-bio" name="bio" rows="3" class="glass-input text-sm" placeholder="Tell others about your anime and manga tastes...">{{ old('bio', $user->bio) }}</textarea>
                    <x-field-error name="bio" />
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="glass-btn-primary text-xs">Save Profile</button>
                </div>
            </form>

            <form action="{{ route('settings.password.update') }}" method="POST" class="glass-card p-6 space-y-4">
                @csrf
                @method('PUT')
                <h2 class="text-base font-bold">Change Password</h2>

                <div>
                    <label for="account-current-password" class="field-label">Current Password</label>
                    <input id="account-current-password" type="password" name="current_password" required class="glass-input text-sm">
                    <x-field-error name="current_password" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="account-password" class="field-label">New Password (min 8 chars)</label>
                        <input id="account-password" type="password" name="password" required minlength="8" class="glass-input text-sm">
                        <x-field-error name="password" />
                    </div>
                    <div>
                        <label for="account-password-confirmation" class="field-label">Confirm New Password</label>
                        <input id="account-password-confirmation" type="password" name="password_confirmation" required minlength="8" class="glass-input text-sm">
                        <x-field-error name="password_confirmation" />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="glass-btn text-xs">Update Password</button>
                </div>
            </form>
        </div>

        {{-- Notifications Tab (Reference 2 Toggle Switch Style) --}}
        <div x-show="tab === 'notifications'" x-cloak>
            <form action="{{ route('settings.notifications.update') }}" method="POST" class="glass-card p-6 space-y-2">
                @csrf
                @method('PUT')

                <x-toggle name="completions"
                          :checked="$user->wantsNotification('completions')"
                          label="Completion Milestones"
                          description="Receive a notification whenever you finish watching a series or reading a manga." />

                <x-toggle name="reports"
                          :checked="$user->wantsNotification('reports')"
                          label="Moderation Report Updates"
                          description="Receive updates when moderators resolve or dismiss content reports you submitted." />

                <x-toggle name="account"
                          :checked="$user->wantsNotification('account')"
                          label="Account &amp; Role Changes"
                          description="Receive alerts when an administrator modifies your account status or role." />

                <x-toggle name="announcements"
                          :checked="$user->wantsNotification('announcements')"
                          label="Platform Announcements"
                          description="Receive news, sync notices, and broadcast updates from administrators." />

                <div class="flex justify-end pt-4">
                    <button type="submit" class="glass-btn-primary text-xs">Save Notification Preferences</button>
                </div>
            </form>
        </div>

        {{-- Appearance Tab (Glass Tuner) --}}
        <div x-show="tab === 'appearance'" x-cloak x-data="glassTuner()">
            <div class="glass-card p-6 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold">Liquid Glass Tuner</h2>
                        <p class="text-xs opacity-75">Changes preview immediately and persist locally in your browser.</p>
                    </div>
                    <button type="button" @click="reset()" class="glass-btn text-xs">Reset Defaults</button>
                </div>

                {{-- Blur Slider (8-60px) --}}
                <div>
                    <div class="flex items-center justify-between text-xs font-semibold mb-1.5">
                        <span>Backdrop Blur</span>
                        <span x-text="cfg.blur + 'px'"></span>
                    </div>
                    <input type="range" min="8" max="60" step="1" x-model.number="cfg.blur" @input="sync()" class="w-full accent-[#22e564]">
                </div>

                {{-- Glass Opacity Slider --}}
                <div>
                    <div class="flex items-center justify-between text-xs font-semibold mb-1.5">
                        <span>Glass Frost Fill</span>
                        <span x-text="Math.round(cfg.fillAlpha * 100) + '%'"></span>
                    </div>
                    <input type="range" min="0" max="0.24" step="0.005" x-model.number="cfg.fillAlpha" @input="sync()" class="w-full accent-[#22e564]">
                </div>

                {{-- Tint Amount Slider (0-40%) --}}
                <div>
                    <div class="flex items-center justify-between text-xs font-semibold mb-1.5">
                        <span>Tint Amount</span>
                        <span x-text="Math.round(cfg.tintAlpha * 100) + '%'"></span>
                    </div>
                    <input type="range" min="0" max="0.40" step="0.01" x-model.number="cfg.tintAlpha" @input="sync()" class="w-full accent-[#22e564]">
                </div>

                {{-- Light / Dark Text Switch --}}
                <div class="flex items-center justify-between py-2 border-t border-white/15">
                    <div>
                        <div class="text-sm font-semibold">Text Contrast Mode</div>
                        <div class="text-xs opacity-75">Switch to Dark text if you choose a bright daylight wallpaper.</div>
                    </div>
                    <div class="glass-pill p-1 flex items-center gap-1">
                        <button type="button" @click="cfg.textMode = 'light'; sync()"
                                :class="cfg.textMode === 'light' && 'bg-white/30 font-bold'"
                                class="px-3 py-1 rounded-full text-xs transition">Light Text</button>
                        <button type="button" @click="cfg.textMode = 'dark'; sync()"
                                :class="cfg.textMode === 'dark' && 'bg-white/30 font-bold'"
                                class="px-3 py-1 rounded-full text-xs transition">Dark Text</button>
                    </div>
                </div>

                {{-- Wallpaper Picker (shown when multiple images exist in public/images/bg) --}}
                @if (count($wallpapers) > 1)
                    <div class="pt-3 border-t border-white/15">
                        <div class="text-sm font-semibold mb-1">Wallpaper Picker</div>
                        <p class="text-xs opacity-75 mb-3">Choose a personal wallpaper override from <code>public/images/bg/</code>.</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach ($wallpapers as $wp)
                                <button type="button"
                                        @click="cfg.wallpaperUrl = @js($wp['url']); sync()"
                                        class="rounded-2xl overflow-hidden border-2 transition text-left"
                                        :class="(cfg.wallpaperUrl || window.__yomikaServerWallpaper) === @js($wp['url']) ? 'border-[#22e564]' : 'border-white/25 opacity-85 hover:opacity-100'">
                                    <img src="{{ $wp['url'] }}" alt="{{ $wp['filename'] }}" class="w-full h-24 object-cover">
                                    <div class="px-2.5 py-1.5 text-[11px] font-semibold truncate bg-black/35 text-white">{{ $wp['filename'] }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @elseif (count($wallpapers) === 1)
                    <div class="pt-3 border-t border-white/15 text-xs opacity-75">
                        Active wallpaper: <strong>{{ $wallpapers[0]['filename'] }}</strong>. Drop extra images into <code>public/images/bg/</code> to enable switching.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function glassTuner() {
        return {
            cfg: window.yomikaGlass.load(),
            sync() {
                window.yomikaGlass.apply(this.cfg);
            },
            reset() {
                this.cfg = window.yomikaGlass.reset();
                window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: 'Glass tuner reset to defaults.', type: 'info' } }));
            }
        };
    }
</script>
@endpush
