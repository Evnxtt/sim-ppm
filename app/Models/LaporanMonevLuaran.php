<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanMonevLuaran extends Model
{
    use HasFactory;

    protected $table = 'laporan_monev_luaran'; // Specify the actual table name

    protected $fillable = [
        'laporan_monev_id',
        'luaran_proposal_id',
    ];

    // Relationship to laporan_monev
    public function laporanMonev()
    {
        return $this->belongsTo(LaporanMonev::class, 'laporan_monev_id');
    }

    // Relationship to luaran_proposal
    public function luaranProposal()
    {
        return $this->belongsTo(LuaranProposal::class, 'luaran_proposal_id');
    }
}