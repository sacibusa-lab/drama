<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name','username','email','phone','avatar','password','role','role_id','status','uid','coins','bonus_coins',
        'vip_expires_at','is_banned','provider','provider_id','signup_source','referral_code',
        'referred_by','email_verified_at','last_seen_at','two_factor_secret','two_factor_confirmed_at','fcm_token',
        'notification_settings','email_otp','email_otp_expires_at','pending_2fa_challenge',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'vip_expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'is_banned' => 'boolean',
            'two_factor_secret' => 'array',
            'notification_settings' => 'array',
            'password' => 'hashed',
        ];
    }

    public function roleModel()
    {
        return Role::where('slug', $this->role)->first();
    }

    public function isAdmin(): bool
    {
        if (in_array($this->role, ['super_admin', 'admin', 'moderator', 'editor', 'support'], true)) {
            return true;
        }

        return $this->role_id > 0 && $this->roleModel() !== null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isStaff(): bool
    {
        return $this->isAdmin();
    }

    public function isVip(): bool
    {
        return $this->vip_expires_at && $this->vip_expires_at->isFuture();
    }

    /** Default grants for the built-in roles when no custom Role record is assigned. */
    public const LEGACY_ROLE_PERMISSIONS = [
        'admin' => ['*'],
        'moderator' => ['view_users', 'manage_series', 'manage_episodes', 'view_support_tickets', 'reply_support_tickets', 'view_logs'],
        'editor' => ['manage_series', 'manage_episodes', 'manage_media', 'manage_categories'],
        'support' => ['view_users', 'view_support_tickets', 'reply_support_tickets'],
    ];

    public function permissions(): array
    {
        if (in_array($this->role, ['super_admin', 'admin'], true)) {
            return ['*'];
        }
        $role = $this->roleModel();
        if ($role) {
            return $role->permissions ?? [];
        }
        return self::LEGACY_ROLE_PERMISSIONS[$this->role] ?? [];
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->role === 'super_admin') return true;
        $perms = $this->permissions();
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar && (str_starts_with($this->avatar, 'http') || file_exists(public_path($this->avatar)))) {
            return str_starts_with($this->avatar, 'http') ? $this->avatar : asset($this->avatar);
        }
        return asset('images/default-avatar.jpg');
    }

    public function maskedEmail(): string
    {
        [$name, $domain] = array_pad(explode('@', $this->email, 2), 2, '');
        $domainParts = explode('.', $domain);
        $tld = count($domainParts) > 1 ? array_pop($domainParts) : '';
        return mb_substr($name, 0, 1) . '•••@' . '•••' . ($tld ? '.' . $tld : '');
    }

    public function favorites()
    {
        return $this->belongsToMany(Series::class, 'favorites');
    }

    public function histories()
    {
        return $this->hasMany(WatchHistory::class)->latest('watched_at');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class)->latest();
    }

    public function unlocks()
    {
        return $this->hasMany(EpisodeUnlock::class)->latest();
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class)->latest('updated_at');
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }
}
