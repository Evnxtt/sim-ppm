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

    /**
     * The "booting" method of the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->total)) {
                $model->total = $model->qty * $model->harga_satuan;
            }
        });

        static::updating(function ($model) {
            if (empty($model->total)) {
                $model->total = $model->qty * $model->harga_satuan;
            }
        });
    }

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