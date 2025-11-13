<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalKeputusan extends Model
{
    use HasFactory;

    protected $table = 'proposal_keputusan'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'final_score',
        'rekomendasi',
        'decided_by',
        'decided_at',
        'catatan',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user who decided
    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}