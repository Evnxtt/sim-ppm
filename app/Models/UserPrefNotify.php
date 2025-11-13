<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPrefNotify extends Model
{
    use HasFactory;

    protected $table = 'user_pref_notify'; // Specify the actual table name

    protected $fillable = [
        'user_id',
        'inapp_enabled',
        'email_enabled',
        'digest_enabled',
        'digest_day',
        'digest_hour',
    ];

    public $timestamps = false;
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $casts = [
        'user_id' => 'integer',
        'inapp_enabled' => 'boolean',
        'email_enabled' => 'boolean',
        'digest_enabled' => 'boolean',
    ];

    // Relationship to user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}