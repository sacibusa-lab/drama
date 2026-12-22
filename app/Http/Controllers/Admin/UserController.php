<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MembershipPackage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('uid', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        $status = $request->query('status');
        if ($status === 'active') $query->where('status', 'active')->where('is_banned', false);
        elseif ($status === 'inactive') $query->where('status', 'inactive');
        elseif ($status === 'banned') $query->where(fn ($w) => $w->where('status', 'banned')->orWhere('is_banned', true));
        elseif ($status === 'pending') $query->where('status', 'pending');
        if ($role = $request->query('role')) $query->where('role', self::roleSlug($role));
        $users = $query->orderByRaw("CASE WHEN role IN ('admin','super_admin') THEN 0 ELSE 1 END")->orderByDesc('id')->paginate(10)->withQueryString();
        $roles = Role::orderBy('id')->get();
        return view('admin.users.index', compact('users', 'roles'));
    }

    public function export(Request $request)
    {
        $query = User::query();
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('uid', 'like', "%{$search}%"));
        }
        if ($role = $request->query('role')) $query->where('role', self::roleSlug($role));
        $status = $request->query('status');
        if ($status === 'active') $query->where('status', 'active')->where('is_banned', false);
        elseif ($status === 'inactive') $query->where('status', 'inactive');
        elseif ($status === 'banned') $query->where(fn ($w) => $w->where('status', 'banned')->orWhere('is_banned', true));
        elseif ($status === 'pending') $query->where('status', 'pending');
        $users = $query->orderByRaw("CASE WHEN role IN ('admin','super_admin') THEN 0 ELSE 1 END")->orderByDesc('id')->get();
        $headers = ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="users-' . date('Y-m-d') . '.csv"'];
        return response()->stream(function () use ($users) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'UID', 'Username', 'Email', 'Phone', 'Role', 'Status', 'Coins', 'VIP Expires', 'Provider', 'Signup Source', 'Joined']);
            foreach ($users as $u) {
                fputcsv($out, [$u->id, $u->name, $u->uid, $u->username, $u->email, $u->phone, $u->role, $u->status, $u->coins, $u->vip_expires_at?->toDateTimeString(), $u->provider, $u->signup_source, $u->created_at?->toDateTimeString()]);
            }
            fclose($out);
        }, 200, $headers);
    }

    public function create()
    {
        $roles = Role::orderBy('id')->get();
        return view('admin.users.form', ['user' => new User(['status' => 'active', 'coins' => 50, 'role' => 'user']), 'roles' => $roles]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'coins_balance' => ['nullable', 'integer', 'min:0'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:active,inactive,banned,pending'],
            'avatar' => ['nullable', 'image', 'max:4096'],
        ]);
        $role = $data['role'] ? self::roleSlug($data['role']) : 'user';
        $roleModel = Role::where('slug', $role)->first();
        $user = new User();
        $user->name = $data['name'];
        $user->username = ltrim((string) ($data['username'] ?? ''), '@') ?: null;
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->coins = (int) ($data['coins_balance'] ?? 10);
        $user->password = $data['password'];
        $user->role = $role;
        $user->role_id = $roleModel?->id;
        $user->status = $data['status'];
        $user->is_banned = $data['status'] === 'banned';
        $user->uid = 'DR-' . strtoupper(Str::random(6));
        while (User::where('uid', $user->uid)->exists()) $user->uid = 'DR-' . strtoupper(Str::random(6));
        $user->referral_code = $user->uid;
        $user->provider = 'email';
        $user->signup_source = 'Web';
        $user->email_verified_at = $data['status'] === 'pending' ? null : now();
        if ($request->hasFile('avatar')) $user->avatar = $this->uploadAvatar($request);
        $user->save();
        log_activity('create', 'Created user account ' . $user->name . ' (' . $user->uid . ').', $request->user());
        return redirect('/users/' . $user->id)->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        $logs = ActivityLog::where('user_id', $user->id)->orderByDesc('created_at')->orderByDesc('id')->take(20)->get();
        $logCount = $logs->count();
        $orders = \App\Models\Transaction::where('user_id', $user->id)->where('type', 'membership')->orderByDesc('created_at')->orderByDesc('id')->take(10)->get();
        $devices = \App\Models\Device::where('user_id', $user->id)->orderByDesc('last_seen_at')->get();
        $membershipDays = MembershipPackage::pluck('days', 'id');
        $role = Role::where('slug', $user->role)->first();
        $vipTx = \App\Models\Transaction::where('user_id', $user->id)->where('type', 'membership')->where('status', 'paid')->orderByDesc('paid_at')->first();
        return view('admin.users.show', compact('user', 'logs', 'logCount', 'orders', 'devices', 'membershipDays', 'role', 'vipTx'));
    }

    public function edit(User $user)
    {
        $roles = Role::orderBy('id')->get();
        $vipPackages = MembershipPackage::orderBy('id')->get();
        $vipActive = $user->vip_expires_at && $user->vip_expires_at->isFuture();
        $vipPackageName = \App\Models\Transaction::where('user_id', $user->id)
            ->where('type', 'membership')->where('status', 'paid')
            ->orderByDesc('paid_at')->value('package_name');
        return view('admin.users.form', compact('user', 'roles', 'vipPackages', 'vipActive', 'vipPackageName'));
    }

    public function update(Request $request, User $user)
    {
        // The edit form echoes masked PII; keep stored values when the mask was left untouched.
        $request->merge([
            'email' => str_contains((string) $request->input('email'), '•') ? $user->email : $request->input('email'),
            'phone' => str_contains((string) $request->input('phone'), '•') ? $user->phone : $request->input('phone'),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'coins_balance' => ['nullable', 'integer', 'min:0'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'in:active,inactive,banned,pending'],
            'avatar' => ['nullable', 'image', 'max:4096'],
        ]);
        $user->name = $data['name'];
        if ($request->has('username')) $user->username = ltrim((string) ($data['username'] ?? ''), '@') ?: null;
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        if ($request->has('coins_balance')) $user->coins = (int) ($data['coins_balance'] ?? 0);
        if (!empty($data['password'])) $user->password = $data['password'];
        if ($request->has('role')) {
            $role = !empty($data['role']) ? self::roleSlug($data['role']) : 'user';
            $roleModel = Role::where('slug', $role)->first();
            $user->role = $role;
            $user->role_id = $roleModel?->id;
        }
        if (!empty($data['status'])) {
            $user->status = $data['status'];
            $user->is_banned = $data['status'] === 'banned';
            if ($data['status'] === 'active' && !$user->email_verified_at) $user->email_verified_at = now();
        }
        if ($request->hasFile('avatar')) $user->avatar = $this->uploadAvatar($request);
        $user->save();
        log_activity('update', 'Updated user account ' . $user->name . ' (' . $user->uid . ').', $request->user());
        return redirect('/users/' . $user->id)->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) return back()->with('error', 'You cannot delete your own account.');
        if ($user->id === 1) return back()->with('error', 'The pinned admin account cannot be deleted.');
        $name = $user->name; $uid = $user->uid;
        $user->delete();
        log_activity('delete', "Permanently deleted user account {$name} ({$uid}).", $request->user());
        return redirect('/users')->with('success', 'User deleted successfully.');
    }

    public function toggleBan(Request $request, User $user)
    {
        if ($user->id === 1) return back()->with('error', 'The pinned admin account cannot be banned.');
        $user->is_banned = !$user->is_banned;
        $user->status = $user->is_banned ? 'banned' : 'active';
        $user->save();
        log_activity('update', ($user->is_banned ? 'Banned' : 'Unbanned') . ' user ' . $user->name . '.', $request->user());
        return back()->with('success', $user->is_banned ? 'User banned.' : 'User unbanned.');
    }

    public function bulkAction(Request $request)
    {
        $ids = array_values(array_filter((array) $request->input('ids', []), fn ($id) => (int) $id !== $request->user()->id && (int) $id !== 1));
        $action = $request->input('action');
        if (!$ids) return back()->with('error', 'No eligible users selected.');
        if ($action === 'activate') {
            User::whereIn('id', $ids)->update(['status' => 'active', 'is_banned' => false]);
            $msg = 'Selected accounts activated.';
        } elseif ($action === 'deactivate') {
            User::whereIn('id', $ids)->update(['status' => 'inactive', 'is_banned' => false]);
            $msg = 'Selected accounts deactivated.';
        } elseif ($action === 'ban') {
            User::whereIn('id', $ids)->update(['status' => 'banned', 'is_banned' => true]);
            $msg = 'Selected accounts banned.';
        } elseif ($action === 'delete') {
            $count = User::whereIn('id', $ids)->count();
            User::whereIn('id', $ids)->delete();
            $msg = "Deleted {$count} accounts.";
        } else {
            return back()->with('error', 'Unknown bulk action.');
        }
        log_activity('update', $msg, $request->user());
        return back()->with('success', $msg);
    }

    public function grantVip(Request $request, User $user)
    {
        if ($user->id === 1) return back()->with('error', 'Pinned admin account cannot have VIP modified.');
        $data = $request->validate([
            'membership_package_id' => ['nullable', 'integer', 'exists:membership_packages,id'],
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);
        $package = !empty($data['membership_package_id']) ? MembershipPackage::find($data['membership_package_id']) : null;
        $days = (int) ($data['days'] ?? 0);
        if ($days <= 0) $days = (int) ($package->days ?? 0);
        if ($days <= 0) return back()->with('error', 'Select a VIP package or enter the number of days.');
        $base = ($user->vip_expires_at && $user->vip_expires_at->isFuture()) ? $user->vip_expires_at : now();
        $user->vip_expires_at = $base->copy()->addDays($days);
        $user->save();
        log_activity('update', "Granted {$days} days VIP to {$user->name}" . ($package ? " ({$package->name})" : '') . '.', $request->user());
        return back()->with('success', 'VIP membership granted.');
    }

    public function revokeVip(Request $request, User $user)
    {
        if ($user->id === 1) return back()->with('error', 'Pinned admin account cannot have VIP modified.');
        $user->vip_expires_at = null;
        $user->save();
        log_activity('update', "Revoked VIP membership from {$user->name}.", $request->user());
        return back()->with('success', 'VIP membership revoked.');
    }

    private static function roleSlug(string $role): string
    {
        return ['Super Admin' => 'super_admin', 'Admin' => 'admin', 'Moderator' => 'moderator'][$role] ?? $role;
    }

    private function uploadAvatar(Request $request): string
    {
        $file = $request->file('avatar');
        $dir = public_path('storage/avatars');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = $file->hashName();
        $file->move($dir, $name);
        return 'storage/avatars/' . $name;
    }
}
