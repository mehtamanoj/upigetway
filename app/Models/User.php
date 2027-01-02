<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'user_token', 'callback_secret', 'otp', 'pin', 'instance_secret'];

    public function isAdmin(): bool { return $this->role === 'Admin'; }
    public function orders() { return $this->hasMany(Order::class); }
    public function gateways() { return $this->hasMany(GatewayConnection::class); }

    /** @return array<string, string> */
    public static function upiApps(): array
    {
        return [
            'paytm' => 'Paytm',
            'phonepe' => 'PhonePe',
            'googlepay' => 'Google Pay (GPay)',
            'navi' => 'Navi',
            'mobikwik' => 'MobiKwik',
            'freecharge' => 'Freecharge',
        ];
    }

    public function upiAppVisible(string $app): bool
    {
        $saved = $this->upi_app_visibility;
        if (! is_array($saved) || ! array_key_exists($app, $saved)) {
            return true;
        }

        return (bool) $saved[$app];
    }

    public function headerPlanLabel(): string
    {
        if ($this->isAdmin()) {
            return 'Admin';
        }
        if (! $this->expiry || $this->expiry->lt(today())) {
            return 'Merchant';
        }

        $name = trim((string) $this->plan_name);
        if ($name === '' && $this->plan_id) {
            $name = trim((string) Plan::query()->whereKey($this->plan_id)->value('plan_name'));
        }
        if ($name === '') {
            $name = 'Enterprise';
        }

        return preg_match('/\bplan$/i', $name) ? $name : $name.' Plan';
    }
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'expiry' => 'date',
            'wallet' => 'decimal:2',
            'upi_app_visibility' => 'array',
        ];
    }
}
