<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';
    
    protected $fillable = [
        'barang_id',
        'nama_barang',
        'jumlah',
        'satuan',
        'tanggal_masuk',
        'supplier',
        'penerima_barang',
        'keterangan',
        'gambar',
        'gudang_id',
        'kejuruan_id',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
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