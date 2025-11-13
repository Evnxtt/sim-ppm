<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewerKepakaran extends Model
{
    use HasFactory;

    protected $table = 'reviewer_kepakaran'; // Specify the actual table name

    protected $fillable = [
        'user_id',
        'kata_kunci',
    ];

    // Relationship to user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}