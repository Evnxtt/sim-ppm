<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalStatusLog extends Model
{
    use HasFactory;

    protected $table = 'proposal_status_log'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'status',
        'noted_by',
        'reason',
    ];



    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user who noted the status
    public function notedBy()
    {
        return $this->belongsTo(User::class, 'noted_by');
    }
}