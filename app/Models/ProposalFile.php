<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalFile extends Model
{
    use HasFactory;

    protected $table = 'proposal_file'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'jenis',
        'file_url',
        'file_path',
        'keterangan',
        'uploaded_by',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user who uploaded
    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}