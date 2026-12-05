@extends('layouts.app')

@section('title', 'Admin Users')

@section('content')
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-4">User Management</h1>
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

    <div class="space-y-3">
        @foreach ($users as $u)
            @php $isProtected = $u->isPrimaryAdmin() || (int) $u->id === (int) auth()->id(); @endphp
            <div class="glass-card p-4 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="w-11 h-11 rounded-full object-cover border border-white/35">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm truncate">{{ $u->name }}</span>
                            <span class="text-xs opacity-75">{{ '@' . $u->username }}</span>
                            @if ($u->isPrimaryAdmin())
                                <span class="glass-badge badge-completed !text-[10px]">Primary Admin</span>
                            @endif
                            @if ($u->is_suspended)
                                <span class="glass-badge badge-dropped !text-[10px]">Suspended</span>
                            @endif
                        </div>
                        <div class="text-xs opacity-75 truncate">
                            {{ $u->email }} &middot; {{ $u->library_entries_count }} entries &middot; {{ $u->collections_count }} collections
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if (! $isProtected)
                        <form action="{{ route('admin.users.role', $u) }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <select name="role" class="glass-input !py-1 !px-2.5 text-xs w-28">
                                @foreach (\App\Enums\UserRole::cases() as $role)
                                    <option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="glass-btn !py-1 !px-3 text-xs">Set Role</button>
                        </form>

                        <form action="{{ route('admin.users.suspend', $u) }}" method="POST">
                            @csrf
                            <button type="submit" class="glass-btn !py-1 !px-3 text-xs {{ $u->is_suspended ? 'text-[#22e564]' : 'text-amber-200' }}">
                                {{ $u->is_suspended ? 'Unsuspend' : 'Suspend' }}
                            </button>
                        </form>

                        <button type="button" class="glass-btn !py-1 !px-3 text-xs glass-btn-danger"
                                @click="$dispatch('open-confirm', @js(['action' => route('admin.users.destroy', $u), 'title' => 'Delete @' . $u->username . '?', 'message' => 'Their library, journal and collections are deleted with the account. This cannot be undone.', 'label' => 'Delete']))">Delete</button>
                    @else
                        <span class="text-xs opacity-70">Protected account</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
@endsection
