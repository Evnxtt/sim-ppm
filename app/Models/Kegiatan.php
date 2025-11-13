<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kegiatan extends Model
{
    use HasFactory;

    protected $table = 'kegiatan'; // Specify the actual table name (singular)

    protected $fillable = [
        'nama',
        'tahun_anggaran',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    // Relationship to skema_hibah
    public function skemaHibah()
    {
        return $this->hasMany(SkemaHibah::class, 'kegiatan_id');
    }
}