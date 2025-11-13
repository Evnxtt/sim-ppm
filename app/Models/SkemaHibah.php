<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkemaHibah extends Model
{
    use HasFactory;

    protected $table = 'skema_hibah'; // Specify the actual table name

    protected $fillable = [
        'kegiatan_id',
        'nama_skema',
        'jenis',
        'pagu_total',
        'plafon_maks',
        'min_anggota',
        'max_anggota',
        'status',
    ];

    // Relationship to kegiatan
    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id');
    }

    // Relationship to proposals
    public function proposals()
    {
        return $this->hasMany(Proposal::class, 'skema_hibah_id');
    }

    // Relationship to skema_kuota
    public function skemaKuota()
    {
        return $this->hasMany(SkemaKuota::class, 'skema_id');
    }

    // Relationship to skema_rab_rule
    public function skemaRabRule()
    {
        return $this->hasOne(SkemaRabRule::class, 'skema_hibah_id');
    }
}