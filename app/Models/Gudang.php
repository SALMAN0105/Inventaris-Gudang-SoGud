<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class Gudang extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;
    
    protected $table = 'gudang';
    
    protected $fillable = [
        'kode_gudang',
        'nama_gudang',
        'lokasi',
        'penanggung_jawab',
        'keterangan'
    ];

    public function bahanMasuk()
    {
        return $this->hasMany(BahanMasuk::class);
    }

    public function bahanKeluar()
    {
        return $this->hasMany(BahanKeluar::class);
    }
}