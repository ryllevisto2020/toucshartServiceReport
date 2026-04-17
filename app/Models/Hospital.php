<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Hospital extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'hospitals';

    protected $fillable = [
        'client_name',
        'email',
        'password',
        'position',
        'profile_picture',
        'role',
        'status',
        'login_enabled',
        'last_login_at',
        'last_login_ip',
        'session_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'login_enabled' => 'boolean',
    ];

    // Accessor for initials from client_name
    public function getInitialsAttribute()
    {
        $parts = explode(' ', trim($this->client_name));
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        return $initials;
    }

    // Alias for full_name to use client_name
    public function getFullNameAttribute()
    {
        return $this->client_name;
    }

    // Check if hospital can login
    public function canLogin()
    {
        return $this->login_enabled && $this->status === 'active';
    }
     public function machines()
    {
        return $this->hasMany(Machine::class, 'client_location', 'client_name');
    }

    /**
     * Get active machines count
     */
    public function getActiveMachinesCountAttribute()
    {
        return $this->machines()
            ->where('status', 'Operational')
            ->count();
    }

    /**
     * Get total machines count
     */
    public function getTotalMachinesCountAttribute()
    {
        return $this->machines()->count();
    }
}