<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkemaKuota extends Model
{
    use HasFactory;

    protected $table = 'skema_kuota'; // Specify the actual table name

    protected $fillable = [
        'skema_id',
        'prodi_id',
        'kuota',
        'max_plafon_per_proposal',
    ];

    // Relationship to skema_hibah
    public function skemaHibah()
    {
        return $this->belongsTo(SkemaHibah::class, 'skema_id');
    }

    // Relationship to prodi
    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}