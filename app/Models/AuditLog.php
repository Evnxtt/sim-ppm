<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'occured_at',
        'user_id',
        'action',
        'target_table',
        'target_id',
        'before_data',
        'after_data',
        'ip_addr',
        'ua',
    ];

    protected $casts = [
        'occured_at' => 'datetime',
        'before_data' => 'array',
        'after_data' => 'array',
    ];

    // Relationship to user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}