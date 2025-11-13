<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KomponenRab extends Model
{
    use HasFactory;

    protected $table = 'komponen_rab'; // Specify the actual table name

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
    ];

    // Relationship to rab_proposal
    public function rabProposal()
    {
        return $this->hasMany(RabProposal::class, 'komponen_rab_id');
    }
}