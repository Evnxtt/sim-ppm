<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Spj extends Model
{
    use HasFactory;

    protected $table = 'spj'; // Specify the actual table name (singular)

    protected $fillable = [
        'proposal_id',
        'pencairan_id',
        'total_realisasi',
        'status_verifikasi',
        'verified_by',
        'verified_at',
        'catatan',
        'kontrak_id',
        'termin_id',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to pencairan
    public function pencairan()
    {
        return $this->belongsTo(Pencairan::class, 'pencairan_id');
    }

    // Relationship to kontrak
    public function kontrak()
    {
        return $this->belongsTo(Kontrak::class, 'kontrak_id');
    }

    // Relationship to user who verified
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Relationship to spj_item
    public function spjItem()
    {
        return $this->hasMany(SpjItem::class, 'spj_id');
    }

    // Relationship to termin
    public function termin()
    {
        return $this->belongsTo(KontrakTermin::class, 'termin_id');
    }
}