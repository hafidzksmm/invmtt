<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Semua kolom bisa diisi (atau ubah sesuai kolom di tabel)
    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'role' => 'string',
    ];

    public function isDeleteApprover(): bool
    {
        return in_array($this->username, config('delete_approval.approvers'));
    }

    public function pendingDeleteRequests()
    {
        return \App\Models\DeleteRequest::pending()->latest()->get();
    }

    public function pendingDeleteRequestsCount(): int
    {
        return \App\Models\DeleteRequest::pending()->count();
    }
}