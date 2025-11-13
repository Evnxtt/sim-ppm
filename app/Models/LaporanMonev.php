<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanMonev extends Model
{
    use HasFactory;

    protected $table = 'laporan_monev'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'periode',
        'persentase',
        'tanggal_lapor',
        'status',
        'catatan',
        'file_url',
        'created_by',
    ];

    protected $casts = [
        'tanggal_lapor' => 'date',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user who created
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relationship to laporan_monev_luaran
    public function laporanMonevLuaran()
    {
        return $this->hasMany(LaporanMonevLuaran::class, 'laporan_monev_id');
    }
}