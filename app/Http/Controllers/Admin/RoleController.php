<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public const PERMISSIONS = [
        'view_users' => 'View Users',
        'create_users' => 'Create Users',
        'edit_users' => 'Edit Users',
        'delete_users' => 'Delete Users',
        'manage_roles' => 'Manage Roles',
        'manage_categories' => 'Manage Categories',
        'manage_settings' => 'Manage Settings',
        'manage_media' => 'Manage Media',
        'view_logs' => 'View Logs',
        'manage_app' => 'Manage App',
        'manage_payments' => 'Manage Payments',
        'manage_series' => 'Manage Series',
        'manage_episodes' => 'Manage Episodes',
        'manage_users' => 'Manage Users',
        'view_support_tickets' => 'View Support Tickets',
        'reply_support_tickets' => 'Reply Support Tickets',
    ];

    public function index()
    {
        $roles = Role::withCount('users')->orderBy('id')->get();
        return view('admin.roles', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:' . implode(',', array_keys(self::PERMISSIONS))],
        ]);
        $slug = Str::slug($data['name'], '_');
        while (Role::where('slug', $slug)->exists()) $slug .= '_' . rand(10, 99);
        $role = Role::create([
            'name' => $data['name'],
            'slug' => $slug,
            'permissions' => array_values($data['permissions'] ?? []),
            'is_system' => false,
        ]);
        log_activity('create', 'Created role ' . $role->name . '.', $request->user());
        return back()->with('success', 'Role created successfully.');
    }

    public function update(Request $request, Role $role)
    {
        if ($role->id === 1) return back()->with('error', 'The protected Super Admin role cannot be modified.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:roles,name,' . $role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'in:' . implode(',', array_keys(self::PERMISSIONS))],
        ]);
        $role->update([
            'name' => $data['name'],
            'permissions' => array_values($data['permissions'] ?? []),
        ]);
        log_activity('update', 'Updated role ' . $role->name . '.', $request->user());
        return back()->with('success', 'Role updated successfully.');
    }

    public function destroy(Request $request, Role $role)
    {
        if ($role->id === 1) return back()->with('error', 'The protected Super Admin role cannot be deleted.');
        if ($role->users()->count() > 0) return back()->with('error', 'Cannot delete a role that is assigned to users.');
        $name = $role->name;
        $role->delete();
        log_activity('delete', 'Deleted role ' . $name . '.', $request->user());
        return back()->with('success', 'Role deleted successfully.');
    }
}
