<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Episode;
use App\Models\Series;
use App\Models\StaticPage;
use App\Models\SupportTicket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DashboardController extends Controller
{
    public function index()
    {
        $totalUsers = User::count();
        $activeUsers = User::where('is_banned', false)->count();
        $newToday = User::whereDate('created_at', today())->count();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $monthRevenue = (float) Transaction::where('status', 'paid')->whereBetween('created_at', [$monthStart, $monthEnd])->sum('amount');
        $todayRevenue = (float) Transaction::where('status', 'paid')->whereDate('created_at', today())->sum('amount');
        $weekRevenue = (float) Transaction::where('status', 'paid')->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('amount');
        $totalSeries = Series::count();
        $publishedSeries = Series::where('status', 'published')->count();
        $featuredSeries = Series::where('is_featured', true)->count();
        $totalEpisodes = Episode::count();
        $vipMembers = User::where('vip_expires_at', '>', now())->count();
        $totalViews = (int) Series::sum('views');

        $labels = [];
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->format('M d');
            $trend[] = User::whereDate('created_at', $date->toDateString())->count();
        }

        $logs = ActivityLog::latest()->take(6)->get();
        $recentUsers = User::orderByDesc('created_at')->take(5)->get();

        return view('admin.dashboard', compact(
            'totalUsers', 'activeUsers', 'newToday', 'monthRevenue', 'todayRevenue', 'weekRevenue',
            'totalSeries', 'publishedSeries', 'featuredSeries', 'totalEpisodes', 'vipMembers', 'totalViews',
            'labels', 'trend', 'logs', 'recentUsers'
        ));
    }

    public function notifications(Request $request)
    {
        $notifUser = User::find(1) ?? $request->user();
        $filter = $request->query('filter', 'all');
        $query = $notifUser->notifications()->latest();
        if ($filter === 'unread') $query->whereNull('read_at');
        $notifications = $query->paginate(15)->withQueryString();
        $total = $notifUser->notifications()->count();
        $unread = $notifUser->unreadNotifications()->count();
        return view('admin.notifications', compact('notifications', 'filter', 'total', 'unread'));
    }

    private function notifUser()
    {
        return User::find(1) ?? auth()->user();
    }

    public function readNotification(string $id)
    {
        $n = $this->notifUser()->notifications()->where('id', $id)->first();
        if ($n) $n->markAsRead();
        return back();
    }

    public function readAllNotifications()
    {
        $this->notifUser()->unreadNotifications->markAsRead();
        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroyNotification(string $id)
    {
        $this->notifUser()->notifications()->where('id', $id)->delete();
        return back()->with('success', 'Notification deleted.');
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        return view('admin.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $name = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $dir = public_path('uploads/avatars');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $file->move($dir, $name);
            $data['avatar'] = 'uploads/avatars/' . $name;
        }
        $user->update($data);
        log_activity('update', 'Updated admin profile.', $user);
        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', 'min:6'],
        ]);
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }
        $user->password = Hash::make($data['password']);
        $user->save();
        log_activity('update', 'Updated admin password.', $user);
        return back()->with('success', 'Password updated successfully.');
    }

    public function activityLogs(Request $request)
    {
        $query = ActivityLog::query();
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")->orWhere('user_name', 'like', "%{$search}%")->orWhere('ip_address', 'like', "%{$search}%");
            });
        }
        if ($event = $request->query('event')) {
            if ($event !== 'all') $query->where('event', $event);
        }
        $logs = $query->latest()->paginate(20)->withQueryString();
        $events = ActivityLog::query()->distinct()->pluck('event')->filter()->values();
        return view('admin.activity-logs', compact('logs', 'events'));
    }

    public function systemStatus()
    {
        $status = [
            'Application' => ['version' => '1.0.5', 'environment' => app()->environment(), 'debug' => config('app.debug')],
            'PHP' => ['version' => PHP_VERSION, 'memory_limit' => ini_get('memory_limit')],
            'Laravel' => ['version' => app()->version()],
            'Database' => ['driver' => config('database.default'), 'status' => 'Connected'],
            'Cache' => ['driver' => config('cache.default')],
            'Queue' => ['driver' => config('queue.default')],
            'Storage' => ['disk' => config('filesystems.default'), 'media_files' => is_dir(media_storage_path('media/5')) ? count(glob(media_storage_path('media/5') . '/*')) : 0],
        ];
        return view('admin.system-status', compact('status'));
    }

    public function globalSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') return response()->json([]);
        $results = [];
        foreach (User::where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('uid', 'like', "%{$q}%")->limit(6)->get() as $u) {
            $results[] = ['title' => $u->name, 'subtitle' => $u->uid . ' • ' . $u->maskedEmail(), 'type' => 'User', 'icon' => 'user', 'url' => url('/users/' . $u->id)];
        }
        foreach (Category::where('name', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")->limit(6)->get() as $c) {
            $results[] = ['title' => $c->name, 'subtitle' => $c->slug, 'type' => 'Category', 'icon' => 'folder', 'url' => url('/categories')];
        }
        foreach (Series::where('title', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")->limit(6)->get() as $s) {
            $results[] = ['title' => $s->title, 'subtitle' => $s->slug, 'type' => 'Series', 'icon' => 'film', 'url' => url('/series/' . $s->id)];
        }
        foreach (StaticPage::where('title', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")->limit(4)->get() as $p) {
            $results[] = ['title' => $p->title, 'subtitle' => '/p/' . $p->slug, 'type' => 'Page', 'icon' => 'file-text', 'url' => url('/pages')];
        }
        return response()->json($results);
    }
}
