<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProposalMitra extends Model
{
    use HasFactory;

    protected $table = 'proposal_mitra'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'mitra_id',
        'bentuk_kerjasama',
        'surat_pernyataan_doc',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to mitra
    public function mitra()
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }
}