<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dokumen extends Model
{
    use HasFactory;

    protected $table = 'dokumen'; // Specify the actual table name (singular)

    protected $fillable = [
        'owner_type',
        'owner_id',
        'kategori',
        'original_name',
        'storage_uri',
        'mime',
        'size',
        'hash',
        'uploaded_by',
        'uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    // Relationship to user who uploaded
    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}