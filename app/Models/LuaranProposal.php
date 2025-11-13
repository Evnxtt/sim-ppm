<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LuaranProposal extends Model
{
    use HasFactory;

    protected $table = 'luaran_proposal'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'kanal',
        'judul',
        'level_mutu',
        'link_bukti',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to laporan_monev_luaran
    public function laporanMonevLuaran()
    {
        return $this->hasMany(LaporanMonevLuaran::class, 'luaran_proposal_id');
    }
}