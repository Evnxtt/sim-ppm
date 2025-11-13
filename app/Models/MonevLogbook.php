<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonevLogbook extends Model
{
    use HasFactory;

    protected $table = 'monev_logbook'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'tanggal',
        'aktivitas',
        'progres_persen',
        'kendala',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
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
}