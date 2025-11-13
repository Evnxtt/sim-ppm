<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KontrakTermin extends Model
{
    use HasFactory;

    protected $table = 'kontrak_termin'; // Specify the actual table name

    protected $fillable = [
        'kontrak_id',
        'termin_no',
        'persentase',
        'nilai',
        'target_tanggal',
        'status',
        'dicairkan_pada',
        'dicairkan_oleh',
        'keterangan',
    ];

    protected $casts = [
        'target_tanggal' => 'date',
        'dicairkan_pada' => 'datetime',
    ];

    // Relationship to kontrak
    public function kontrak()
    {
        return $this->belongsTo(Kontrak::class, 'kontrak_id');
    }

    // Relationship to user who cairkan
    public function dicairkanOleh()
    {
        return $this->belongsTo(User::class, 'dicairkan_oleh');
    }
}