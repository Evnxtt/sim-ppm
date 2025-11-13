<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jurusan extends Model
{
    use HasFactory;

    protected $table = 'jurusan'; // Specify the actual table name (singular)

    protected $fillable = [
        'kode',
        'nama',
    ];

    // Relationship to users
    public function users()
    {
        return $this->hasMany(User::class, 'homebase_jurusan_id');
    }

    // Relationship to prodi
    public function prodi()
    {
        return $this->hasMany(Prodi::class, 'jurusan_id');
    }
}