<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlagiarismCheck extends Model
{
    use HasFactory;

    protected $table = 'plagiarism_check'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'source',
        'file_url',
        'similarity',
        'report_url',
        'status',
        'checked_at',
        'created_by',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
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