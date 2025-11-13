<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkemaRabRule extends Model
{
    use HasFactory;

    protected $table = 'skema_rab_rule'; // Specify the actual table name

    public $timestamps = false; // The original table doesn't have Laravel's default timestamps

    protected $fillable = [
        'skema_hibah_id',
        'cap_total',
        'cap_honor',
        'cap_bahan',
        'cap_perjalanan',
        'cap_jasa',
        'pct_honor_max',
        'pct_perjalanan_max',
    ];

    // Relationship to skema_hibah
    public function skemaHibah()
    {
        return $this->belongsTo(SkemaHibah::class, 'skema_hibah_id');
    }
}