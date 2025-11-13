<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonevLaporan extends Model
{
    use HasFactory;

    protected $table = 'monev_laporan'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'jenis',
        'tanggal_upload',
        'file_url',
        'ringkasan',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'status',
        'catatan',
    ];

    protected $casts = [
        'tanggal_upload' => 'date',
        'diverifikasi_pada' => 'datetime',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user who verified
    public function diverifikasiOleh()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}