<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\StaffPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin RBAC Staff & Role management controller plus CRUD Activity Audit Log viewer.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $roleOrder = array_flip(StaffPermissions::STAFF_ROLES);
        $staffMembers = User::whereIn('role', StaffPermissions::STAFF_ROLES)
            ->withCount('activityLogs')
            ->get()
            ->sortBy(fn (User $u): array => [$roleOrder[$u->role] ?? 99, strtolower($u->name)])
            ->values();

        $logQuery = ActivityLog::latest();

        if ($request->filled('actor_id')) {
            $logQuery->where('user_id', (int) $request->input('actor_id'));
        }
        if ($request->filled('module')) {
            $logQuery->where('module', (string) $request->input('module'));
        }
        if ($request->filled('action')) {
            $logQuery->where('action', (string) $request->input('action'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $logQuery->where(function ($sub) use ($term): void {
                $sub->where('actor_name', 'like', "%{$term}%")
                    ->orWhere('subject_label', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $logs = $logQuery->paginate(20)->withQueryString();

        $stats = [
            'total_staff' => $staffMembers->count(),
            'active_staff' => $staffMembers->where('is_active', true)->count(),
            'total_logs' => ActivityLog::count(),
            'today_logs' => ActivityLog::whereDate('created_at', today())->count(),
        ];

        $roles = StaffPermissions::ROLES;
        $modules = StaffPermissions::MODULES;
        $roleDefaults = StaffPermissions::ROLE_DEFAULTS;

        return view('admin.staff.index', compact(
            'staffMembers',
            'logs',
            'stats',
            'roles',
            'modules',
            'roleDefaults'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $moduleKeys = array_keys(StaffPermissions::MODULES);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'role' => ['required', Rule::in(StaffPermissions::STAFF_ROLES)],
            'password' => ['required', 'string', 'min:8'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($moduleKeys)],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
        ]);

        $customPermissions = ($validated['role'] === 'admin' || $request->boolean('use_role_defaults'))
            ? null
            : array_values(array_unique($validated['permissions'] ?? []));

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'permissions' => $customPermissions,
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Staff member \"{$validated['name']}\" added with ".StaffPermissions::roleLabel($validated['role']).' role.');
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        abort_unless(StaffPermissions::isStaffRole($staff->role), 404);

        $moduleKeys = array_keys(StaffPermissions::MODULES);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'role' => ['required', Rule::in(StaffPermissions::STAFF_ROLES)],
            'password' => ['nullable', 'string', 'min:8'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($moduleKeys)],
        ]);

        if ((int) $staff->id === (int) $request->user()->id && ($validated['role'] !== 'admin' || ! $request->boolean('is_active'))) {
            return back()->with('error', 'You cannot demote or deactivate your own Super Admin account.');
        }

        $customPermissions = ($validated['role'] === 'admin' || $request->boolean('use_role_defaults'))
            ? null
            : array_values(array_unique($validated['permissions'] ?? []));

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'permissions' => $customPermissions,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $staff->update($payload);

        return back()->with('success', "Updated role & permissions for \"{$staff->name}\".");
    }

    public function toggle(Request $request, User $staff): RedirectResponse
    {
        abort_unless(StaffPermissions::isStaffRole($staff->role), 404);

        if ((int) $staff->id === (int) $request->user()->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $staff->update(['is_active' => ! $staff->is_active]);

        return back()->with('success', "Staff member \"{$staff->name}\" ".($staff->is_active ? 'activated' : 'suspended').'.');
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        abort_unless(StaffPermissions::isStaffRole($staff->role), 404);

        if ((int) $staff->id === (int) $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $name = $staff->name;
        $staff->delete();

        return back()->with('success', "Staff member \"{$name}\" removed.");
    }
}
