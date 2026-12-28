<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\BarangPersediaan;

class BarangPersediaanMasuk extends Model
{
    protected $table = 'barang_persediaan_masuk';
    
    protected $fillable = [
        'barang_id',
        'nama_barang',
        'jumlah',
        'satuan',
        'tanggal_masuk',
        'keterangan',
        'gudang_id',
        'kejuruan_id',
    ];

    public function barang()
    {
        return $this->belongsTo(BarangPersediaan::class, 'barang_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class);
    }

    public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class);
    }
}
