<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenugasanReviewer extends Model
{
    use HasFactory;

    protected $table = 'penugasan_reviewer'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'reviewer_id',
        'assigned_by',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to reviewer (user)
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    // Relationship to user who assigned
    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    // Relationship to penilaian
    public function penilaian()
    {
        return $this->hasMany(Penilaian::class, 'penugasan_id');
    }
}