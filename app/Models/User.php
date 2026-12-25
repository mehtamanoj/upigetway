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
        ];
    }
}
