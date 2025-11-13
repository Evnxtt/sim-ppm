<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    use HasFactory;

    protected $table = 'notification_template'; // Specify the actual table name

    protected $fillable = [
        'code',
        'channel',
        'subject_tpl',
        'body_tpl',
    ];
}