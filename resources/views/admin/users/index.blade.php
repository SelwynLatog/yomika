@extends('layouts.app')

@section('title', 'Admin Users')

@section('content')
    <h1 class="text-2xl sm:text-3xl mb-4">User Management</h1>
    @include('admin._nav')

    <form action="{{ route('admin.users.index') }}" method="GET" data-auto-submit class="glass-card p-4 mb-6 flex flex-wrap gap-3">
        <input type="search" aria-label="Search" name="q" value="{{ request('q') }}" placeholder="Search name, username, email..." class="glass-input flex-1 min-w-[200px] text-sm">
        <select aria-label="Role" name="role" class="glass-input w-40 text-sm">
            <option value="">All Roles</option>
            @foreach (\App\Enums\UserRole::cases() as $r)
                <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
            @endforeach
        </select>
        <select aria-label="Account status" name="suspended" class="glass-input w-44 text-sm">
            <option value="">Any Status</option>
            <option value="0" @selected(request('suspended') === '0')>Active</option>
            <option value="1" @selected(request('suspended') === '1')>Suspended</option>
        </select>
        <button type="submit" class="glass-btn-primary text-xs">Apply</button>
        <a href="{{ route('admin.users.index') }}" class="glass-btn text-xs shrink-0">Reset</a>
    </form>

    @if (session('passwordResetLink'))
        <section aria-labelledby="reset-link-heading" class="glass-card p-4 sm:p-5 mb-6" x-data="{ copied: false }">
            <h2 id="reset-link-heading" class="font-semibold">Password reset link for {{ '@' . session('passwordResetLink.username') }}</h2>
            <p class="text-sm opacity-85 mt-1">Send this to them directly. It works once and expires in {{ intdiv(config('auth.passwords.users.expire'), 60) }} hours; their current password keeps working until they use it.</p>
            <div class="flex flex-col sm:flex-row gap-2 mt-3">
                <input type="text" readonly x-ref="link" value="{{ session('passwordResetLink.url') }}" aria-label="Reset link" class="glass-input flex-1 text-sm" @focus="$el.select()">
                <button type="button" class="glass-btn-primary text-sm shrink-0"
                        @click="navigator.clipboard.writeText($refs.link.value).then(() => copied = true)"
                        x-text="copied ? 'Copied' : 'Copy link'">Copy link</button>
            </div>
        </section>
    @endif

    <div class="glass-card overflow-x-auto">
        <table class="glass-table min-w-[820px]">
            <thead>
                <tr>
                    <th scope="col">User</th>
                    <th scope="col">Email</th>
                    <th scope="col" class="text-right">Entries</th>
                    <th scope="col" class="text-right">Collections</th>
                    <th scope="col">Role</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $u)
                    @php $isProtected = $u->isPrimaryAdmin() || (int) $u->id === (int) auth()->id(); @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <img loading="lazy" decoding="async" src="{{ $u->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover border border-white/35 shrink-0">
                                <div class="min-w-0">
                                    <div class="font-semibold truncate">{{ $u->name }}</div>
                                    <div class="text-xs opacity-75">{{ '@' . $u->username }}</div>
                                </div>
                                @if ($u->is_suspended)
                                    <span class="glass-badge badge-dropped !text-xs">Suspended</span>
                                @endif
                            </div>
                        </td>
                        <td class="opacity-85">{{ $u->email }}</td>
                        <td class="text-right tabular-nums">{{ $u->library_entries_count }}</td>
                        <td class="text-right tabular-nums">{{ $u->collections_count }}</td>
                        <td>
                            @if ($isProtected)
                                <span class="text-xs opacity-80">{{ $u->isPrimaryAdmin() ? 'Primary Admin' : $u->role->label() }}</span>
                            @else
                                <form action="{{ route('admin.users.role', $u) }}" method="POST" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Role for {{ '@' . $u->username }}" class="glass-input !py-1 !px-2.5 text-xs w-28">
                                        @foreach (\App\Enums\UserRole::cases() as $role)
                                            <option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="glass-btn !py-1 !px-3 text-xs">Set</button>
                                </form>
                            @endif
                        </td>
                        <td>
                            @unless ($isProtected)
                                <div class="flex items-center justify-end gap-2">
                                    <form action="{{ route('admin.users.suspend', $u) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="glass-btn !py-1 !px-3 text-xs">{{ $u->is_suspended ? 'Unsuspend' : 'Suspend' }}</button>
                                    </form>
                                    <form action="{{ route('admin.users.password-reset', $u) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="glass-btn !py-1 !px-3 text-xs">Reset password</button>
                                    </form>
                                    <button type="button" class="glass-btn glass-btn-danger !py-1 !px-3 text-xs"
                                            @click="$dispatch('open-confirm', @js(['action' => route('admin.users.destroy', $u), 'title' => 'Delete @' . $u->username . '?', 'message' => 'Their library, journal and collections are deleted with the account. This cannot be undone.', 'label' => 'Delete']))">Delete</button>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
@endsection
