<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RabProposal extends Model
{
    use HasFactory;

    protected $table = 'rab_proposal'; // Specify the actual table name

    protected $fillable = [
        'proposal_id',
        'komponen_rab_id',
        'uraian',
        'qty',
        'harga_satuan',
    ];
    
    protected $guarded = [
        'subtotal',
    ];

    // Relationship to proposal
    public function proposal()
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    // Relationship to komponen_rab
    public function komponenRab()
    {
        return $this->belongsTo(KomponenRab::class, 'komponen_rab_id');
    }

    // Relationship to spj_item
    public function spjItem()
    {
        return $this->hasMany(SpjItem::class, 'rab_proposal_id');
    }
}