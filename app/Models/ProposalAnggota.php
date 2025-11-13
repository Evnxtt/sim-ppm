<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalAnggota extends Model
{
    use HasFactory;

    protected $table = 'proposal_anggota'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'user_id',
        'peran',
        'kontribusi_persen',
        'pbl_tefa_flag',
    ];

    public $timestamps = true;

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}