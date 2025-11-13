<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pencairan extends Model
{
    use HasFactory;

    protected $table = 'pencairan'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'termin_ke',
        'nilai_disetujui',
        'tgl_cair',
        'bukti_transfer',
        'status',
        'created_by',
    ];

    protected $casts = [
        'tgl_cair' => 'date',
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

    // Relationship to spj
    public function spj()
    {
        return $this->hasMany(Spj::class, 'pencairan_id');
    }
}