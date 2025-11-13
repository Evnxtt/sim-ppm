<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penilaian extends Model
{
    use HasFactory;

    protected $table = 'penilaian'; // Specify the actual table name (singular)

    protected $fillable = [
        'penugasan_id',
        'total_skor',
        'rekomendasi',
        'catatan',
        'dinilai_at',
    ];

    protected $casts = [
        'dinilai_at' => 'datetime',
    ];

    // Relationship to penugasan_reviewer
    public function penugasan()
    {
        return $this->belongsTo(PenugasanReviewer::class, 'penugasan_id');
    }
}