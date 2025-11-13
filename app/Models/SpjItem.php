<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpjItem extends Model
{
    use HasFactory;

    protected $table = 'spj_item'; // Specify the actual table name

    protected $fillable = [
        'spj_id',
        'rab_proposal_id',
        'uraian',
        'qty',
        'harga_satuan',
        'total',
        'bukti_uri',
    ];

    // Relationship to spj
    public function spj()
    {
        return $this->belongsTo(Spj::class, 'spj_id');
    }

    // Relationship to rab_proposal
    public function rabProposal()
    {
        return $this->belongsTo(RabProposal::class, 'rab_proposal_id');
    }
}