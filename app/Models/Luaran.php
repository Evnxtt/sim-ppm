<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Luaran extends Model
{
    use HasFactory;

    protected $table = 'luaran'; // Specify the actual table name (singular)

    protected $fillable = [
        'proposal_id',
        'jenis',
        'judul',
        'tahun',
        'url',
        'no_dokumen',
        'keterangan',
        'status_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'created_by',
    ];

    protected $casts = [
        'diverifikasi_pada' => 'datetime',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user who verified
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    // Relationship to user who created
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}