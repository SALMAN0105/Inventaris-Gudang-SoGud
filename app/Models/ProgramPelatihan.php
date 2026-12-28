<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramPelatihan extends Model
{
    use HasFactory;

    protected $table = 'program_pelatihan';

    protected $fillable = [
        'kejuruan_id',
        'kode_program',
        'nama_program',
        'deskripsi'
    ];

    public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class);
    }

    public function paket()
    {
        return $this->hasMany(Paket::class);
    }
}