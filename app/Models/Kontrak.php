<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kontrak extends Model
{
    use HasFactory;

    protected $table = 'kontrak'; // Specify the actual table name (singular)

    protected $fillable = [
        'proposal_id',
        'nomor',
        'tanggal',
        'nilai_disetujui',
        'dokumen_kontrak',
        'kode',
        'tanggal_kontrak',
        'total_kontrak',
        'status',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to kontrak_termin
    public function termin()
    {
        return $this->hasMany(KontrakTermin::class, 'kontrak_id');
    }

    // Relationship to spj
    public function spj()
    {
        return $this->hasMany(Spj::class, 'kontrak_id');
    }
    
    // Accessor for status badge class
    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'draft' => 'secondary',
            'aktif' => 'success',
            'selesai' => 'info',
            'dihentikan' => 'danger',
            default => 'secondary'
        };
    }

    // Accessor for status label
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'draft' => 'Draft',
            'aktif' => 'Aktif',
            'selesai' => 'Selesai',
            'dihentikan' => 'Dihentikan',
            default => ucfirst($this->status)
        };
    }
}