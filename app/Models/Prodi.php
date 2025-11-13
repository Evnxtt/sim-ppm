<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prodi extends Model
{
    use HasFactory;

    protected $table = 'prodi'; // Specify the actual table name (singular)

    protected $fillable = [
        'jurusan_id',
        'kode',
        'nama',
        'jenjang',
    ];

    // Relationship to jurusan
    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }

    // Relationship to users
    public function users()
    {
        return $this->hasMany(User::class, 'prodi_id');
    }

    // Relationship to proposals
    public function proposals()
    {
        return $this->hasMany(Proposal::class, 'prodi_id');
    }

    // Relationship to skema_kuota
    public function skemaKuota()
    {
        return $this->hasMany(SkemaKuota::class, 'prodi_id');
    }
}