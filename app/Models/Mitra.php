<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mitra extends Model
{
    use HasFactory;

    protected $table = 'mitra'; // Specify the actual table name

    protected $fillable = [
        'nama',
        'jenis',
        'kontak',
        'alamat',
    ];

    // Relationship to proposal_mitra
    public function proposalMitra()
    {
        return $this->hasMany(ProposalMitra::class, 'mitra_id');
    }
}