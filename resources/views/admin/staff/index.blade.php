@extends('layouts.admin')

@section('title', 'Staff, RBAC & Activity Log — Admin')
@section('heading', 'Staff, Roles, Module Permissions & Activity Log')

@section('content')
    {{-- KPI Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Staff Accounts</p>
            <p class="mt-2 text-3xl font-black text-slate-900">{{ $stats['total_staff'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['active_staff'] }} active accounts</p>
        </div>
        <div class="rounded-3xl border border-emerald-200 bg-emerald-50/50 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">RBAC Roles Configured</p>
            <p class="mt-2 text-3xl font-black text-emerald-900">{{ count($roles) }}</p>
            <p class="mt-1 text-xs text-emerald-700">Admin, Manager, Fulfillment, Content</p>
        </div>
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Protected Modules</p>
            <p class="mt-2 text-3xl font-black text-slate-900">{{ count($modules) }}</p>
            <p class="mt-1 text-xs text-slate-500">Granular per-staff module overrides</p>
        </div>
        <div class="rounded-3xl border border-amber-200 bg-amber-50/60 p-6 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-800">CRUD Audit Events</p>
            <p class="mt-2 text-3xl font-black text-amber-900">{{ $stats['total_logs'] }}</p>
            <p class="mt-1 text-xs text-amber-800/80">{{ $stats['today_logs'] }} logged today</p>
        </div>
    </div>

    {{-- Section 1: Staff Directory & Module Permission Control --}}
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Staff Directory &amp; Role Permissions</h2>
                <p class="text-xs text-slate-500">Assign Admin, Manager, Fulfillment Staff, or Content Editor roles and control exact module access.</p>
            </div>
            <button type="button" id="open-create-staff"
                class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-700 transition cursor-pointer">
                + Add Staff Member
            </button>
        </div>

        <div class="table-wrapper" tabindex="0" role="region" aria-label="Staff Members Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Staff Member</th>
                        <th class="p-3">Role</th>
                        <th class="p-3">Allowed Modules</th>
                        <th class="p-3">CRUD Actions</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($staffMembers as $member)
                        @php
                            $effective = $member->effectivePermissions();
                            $roleBadge = match ($member->role) {
                                'admin' => 'bg-amber-100 text-amber-900 border border-amber-300',
                                'manager' => 'bg-emerald-100 text-emerald-900',
                                'fulfillment' => 'bg-sky-100 text-sky-900',
                                default => 'bg-violet-100 text-violet-900',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td data-label="Staff Member" class="p-3">
                                <p class="font-bold text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs text-slate-500">{{ $member->email }} @if($member->phone) &bull; {{ $member->phone }} @endif</p>
                            </td>
                            <td data-label="Role" class="p-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-extrabold {{ $roleBadge }}">
                                    {{ $member->roleLabel() }}
                                </span>
                                @if(is_array($member->permissions))
                                    <span class="block mt-1 text-[10px] font-bold text-slate-400">Custom Overrides</span>
                                @endif
                            </td>
                            <td data-label="Allowed Modules" class="p-3 text-xs">
                                <div class="flex flex-wrap gap-1 max-w-md">
                                    @if($member->role === 'admin')
                                        <span class="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 font-bold text-emerald-800">All {{ count($modules) }} Modules (Full Access)</span>
                                    @else
                                        @forelse($effective as $modKey)
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ $modKey }}</span>
                                        @empty
                                            <span class="text-rose-600 font-bold">No modules assigned</span>
                                        @endforelse
                                    @endif
                                </div>
                            </td>
                            <td data-label="CRUD Actions" class="p-3">
                                <a href="{{ route('admin.staff.index', ['actor_id' => $member->id]) }}" class="font-extrabold text-emerald-800 hover:underline">
                                    {{ $member->activity_logs_count }} logs →
                                </a>
                            </td>
                            <td data-label="Status" class="p-3">
                                <form action="{{ route('admin.staff.toggle', $member) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" @disabled($member->id === auth()->id())
                                        class="rounded-full px-2.5 py-1 text-xs font-bold cursor-pointer disabled:opacity-60 {{ ($member->is_active ?? true) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                        {{ ($member->is_active ?? true) ? 'Active' : 'Suspended' }}
                                    </button>
                                </form>
                            </td>
                            <td data-label="Actions" class="p-3 text-right space-x-1.5 whitespace-nowrap">
                                <button type="button"
                                    class="js-edit-staff rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    data-action="{{ route('admin.staff.update', $member) }}"
                                    data-name="{{ $member->name }}"
                                    data-email="{{ $member->email }}"
                                    data-phone="{{ $member->phone }}"
                                    data-role="{{ $member->role }}"
                                    data-active="{{ ($member->is_active ?? true) ? '1' : '0' }}"
                                    data-has-custom="{{ is_array($member->permissions) ? '1' : '0' }}"
                                    data-permissions='@json($effective)'>
                                    Edit &amp; Permissions
                                </button>
                                @if($member->id !== auth()->id())
                                    <form action="{{ route('admin.staff.destroy', $member) }}" method="POST" class="inline" onsubmit="return confirm('Remove staff account {{ $member->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Section 2: Activity Audit Log (Who changed what & which CRUD operation) --}}
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Staff CRUD Activity Audit Log</h2>
                <p class="text-xs text-slate-500">Tracks which staff user created, edited, toggled, or deleted orders, prices, products, options, categories, or staff roles.</p>
            </div>
        </div>

        <form action="{{ route('admin.staff.index') }}" method="GET" class="flex flex-wrap gap-2.5">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search staff, target, or change..."
                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs">
            <select name="actor_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="">All Staff Members</option>
                @foreach($staffMembers as $member)
                    <option value="{{ $member->id }}" @selected((int) request('actor_id') === $member->id)>{{ $member->name }} ({{ $member->roleLabel() }})</option>
                @endforeach
            </select>
            <select name="module" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="">All Modules</option>
                @foreach($modules as $mKey => $mLabel)
                    <option value="{{ $mKey }}" @selected(request('module') === $mKey)>{{ $mLabel }}</option>
                @endforeach
            </select>
            <select name="action" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="">All CRUD Operations</option>
                <option value="created" @selected(request('action') === 'created')>Created</option>
                <option value="updated" @selected(request('action') === 'updated')>Updated</option>
                <option value="deleted" @selected(request('action') === 'deleted')>Deleted</option>
            </select>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white cursor-pointer">Filter Logs</button>
            @if(request()->hasAny(['q', 'actor_id', 'module', 'action']))
                <a href="{{ route('admin.staff.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
            @endif
        </form>

        <div class="table-wrapper" tabindex="0" role="region" aria-label="Activity Audit Log Table">
            <table class="responsive-table text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="p-3">Time &amp; IP</th>
                        <th class="p-3">Staff Actor</th>
                        <th class="p-3">Module &amp; CRUD</th>
                        <th class="p-3">Record &amp; Exact Changes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $actStyle = match ($log->action) {
                                'created' => 'bg-emerald-100 text-emerald-900',
                                'deleted' => 'bg-rose-100 text-rose-800',
                                default => 'bg-amber-100 text-amber-900',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td data-label="Time & IP" class="p-3 text-xs text-slate-500 whitespace-nowrap">
                                <span class="block font-bold text-slate-800">{{ $log->created_at->format('d M Y, h:i A') }}</span>
                                <span class="text-[11px] font-mono">{{ $log->ip_address ?: 'CLI' }}</span>
                            </td>
                            <td data-label="Staff Actor" class="p-3 text-xs whitespace-nowrap">
                                <p class="font-bold text-slate-900">{{ $log->actor_name }}</p>
                                <span class="inline-block rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $log->actor_role }}</span>
                            </td>
                            <td data-label="Module & CRUD" class="p-3 text-xs whitespace-nowrap">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase {{ $actStyle }}">
                                    {{ $log->action }}
                                </span>
                                <span class="block mt-1 font-semibold text-slate-700">{{ $modules[$log->module] ?? ucfirst($log->module) }}</span>
                            </td>
                            <td data-label="Record & Exact Changes" class="p-3 text-xs space-y-1.5">
                                <p class="font-bold text-slate-900">{{ $log->subject_label ?? $log->description }}</p>
                                @if(!empty($log->changes))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($log->changes as $field => $diff)
                                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px]">
                                                <strong class="text-slate-700">{{ $field }}:</strong>
                                                <span class="text-rose-600 line-through">{{ $diff['from'] ?? '—' }}</span>
                                                →
                                                <span class="font-bold text-emerald-800">{{ $diff['to'] ?? '—' }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-slate-500">{{ $log->description }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-10 text-center text-slate-500">
                                No staff activity logs recorded yet matching these filters. Edit an order, product price, category, or option to see live audit diffs appear here.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>

    {{-- Create Staff Modal --}}
    <dialog id="create-staff-modal" class="CrudModal w-[min(40rem,calc(100dvw-2rem))]" closedby="any" aria-labelledby="create-staff-title">
        <form action="{{ route('admin.staff.store') }}" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="create-staff-title" class="text-lg font-extrabold text-slate-900">Add Staff Member</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="stf-new-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Name *</label>
                    <input id="stf-new-name" type="text" name="name" required autofocus class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="stf-new-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone (BD)</label>
                    <input id="stf-new-phone" type="tel" name="phone" placeholder="017XXXXXXXX" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="stf-new-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email *</label>
                    <input id="stf-new-email" type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="stf-new-pass" class="block text-xs font-bold uppercase text-slate-600 mb-1">Password (8+ chars) *</label>
                    <input id="stf-new-pass" type="password" name="password" minlength="8" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="stf-new-role" class="block text-xs font-bold uppercase text-slate-600 mb-1">Role *</label>
                <select id="stf-new-role" name="role" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($roles as $rk => $rl)
                        <option value="{{ $rk }}">{{ $rl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase text-slate-700">Module Permissions</span>
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 cursor-pointer">
                        <input id="stf-new-defaults" type="checkbox" name="use_role_defaults" value="1" checked class="accent-emerald-700">
                        Use Role Defaults
                    </label>
                </div>
                <div id="stf-new-perms" class="grid grid-cols-2 gap-2 text-xs">
                    @foreach($modules as $mk => $ml)
                        <label class="inline-flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" name="permissions[]" value="{{ $mk }}" class="js-new-perm-cb accent-emerald-700 h-4 w-4">
                            {{ $ml }}
                        </label>
                    @endforeach
                </div>
            </div>

            <input type="hidden" name="is_active" value="1">

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Create Staff</button>
            </div>
        </form>
    </dialog>

    {{-- Edit Staff & Module Permissions Modal --}}
    <dialog id="edit-staff-modal" class="CrudModal w-[min(40rem,calc(100dvw-2rem))]" closedby="any" aria-labelledby="edit-staff-title">
        <form id="edit-staff-form" method="POST" class="p-6 sm:p-7 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h1 id="edit-staff-title" class="text-lg font-extrabold text-slate-900">Edit Staff &amp; Module Permissions</h1>
                <button type="button" onclick="this.closest('dialog').close()" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="stf-ed-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Name *</label>
                    <input id="stf-ed-name" type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="stf-ed-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone (BD)</label>
                    <input id="stf-ed-phone" type="tel" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="stf-ed-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email *</label>
                    <input id="stf-ed-email" type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="stf-ed-pass" class="block text-xs font-bold uppercase text-slate-600 mb-1">New Password (Optional)</label>
                    <input id="stf-ed-pass" type="password" name="password" minlength="8" placeholder="Leave blank to keep" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="stf-ed-role" class="block text-xs font-bold uppercase text-slate-600 mb-1">Role *</label>
                    <select id="stf-ed-role" name="role" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($roles as $rk => $rl)
                            <option value="{{ $rk }}">{{ $rl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold">
                        <input id="stf-ed-active" type="checkbox" name="is_active" value="1" class="accent-emerald-700 h-4 w-4">
                        Active Staff Access
                    </label>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase text-slate-700">Module Permissions</span>
                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 cursor-pointer">
                        <input id="stf-ed-defaults" type="checkbox" name="use_role_defaults" value="1" class="accent-emerald-700">
                        Use Role Defaults
                    </label>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    @foreach($modules as $mk => $ml)
                        <label class="inline-flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" name="permissions[]" value="{{ $mk }}" class="js-ed-perm-cb accent-emerald-700 h-4 w-4">
                            {{ $ml }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600 cursor-pointer">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700 cursor-pointer">Save Staff Settings</button>
            </div>
        </form>
    </dialog>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const roleDefaults = @json($roleDefaults);

        function applyChecks(checkboxes, allowed) {
            const set = new Set(allowed || []);
            checkboxes.forEach((cb) => {
                cb.checked = set.has(cb.value);
            });
        }

        const newModal = document.getElementById('create-staff-modal');
        const newRole = document.getElementById('stf-new-role');
        const newDef = document.getElementById('stf-new-defaults');
        const newCbs = document.querySelectorAll('.js-new-perm-cb');

        applyChecks(newCbs, roleDefaults[newRole.value] || []);
        newRole.addEventListener('change', () => {
            if (newDef.checked) applyChecks(newCbs, roleDefaults[newRole.value] || []);
        });
        newCbs.forEach((cb) => cb.addEventListener('change', () => { newDef.checked = false; }));
        newDef.addEventListener('change', () => {
            if (newDef.checked) applyChecks(newCbs, roleDefaults[newRole.value] || []);
        });
        document.getElementById('open-create-staff').addEventListener('click', () => newModal.showModal());

        const edModal = document.getElementById('edit-staff-modal');
        const edForm = document.getElementById('edit-staff-form');
        const edRole = document.getElementById('stf-ed-role');
        const edDef = document.getElementById('stf-ed-defaults');
        const edCbs = document.querySelectorAll('.js-ed-perm-cb');

        edRole.addEventListener('change', () => {
            if (edDef.checked) applyChecks(edCbs, roleDefaults[edRole.value] || []);
        });
        edCbs.forEach((cb) => cb.addEventListener('change', () => { edDef.checked = false; }));
        edDef.addEventListener('change', () => {
            if (edDef.checked) applyChecks(edCbs, roleDefaults[edRole.value] || []);
        });

        document.querySelectorAll('.js-edit-staff').forEach((btn) => {
            btn.addEventListener('click', () => {
                edForm.action = btn.dataset.action;
                document.getElementById('stf-ed-name').value = btn.dataset.name || '';
                document.getElementById('stf-ed-email').value = btn.dataset.email || '';
                document.getElementById('stf-ed-phone').value = btn.dataset.phone || '';
                document.getElementById('stf-ed-pass').value = '';
                edRole.value = btn.dataset.role || 'manager';
                document.getElementById('stf-ed-active').checked = btn.dataset.active === '1';
                edDef.checked = btn.dataset.hasCustom !== '1';
                let perms = [];
                try { perms = JSON.parse(btn.dataset.permissions || '[]'); } catch {}
                applyChecks(edCbs, perms);
                edModal.showModal();
            });
        });
    });
    </script>
@endsection
