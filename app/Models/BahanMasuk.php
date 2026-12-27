<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class BahanMasuk extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $table = 'bahan_masuk';
    
    protected $fillable = [
        'kode_transaksi',
        'transaksi_bahan_id',
        'gudang_id',
        'kejuruan_id',
        'bahan_id',
        'paket_id',
        'nama_bahan',
        'jumlah',
        'satuan',
        'tanggal_masuk',
        'supplier',
        'penerima_barang',
        'nip_penerima',
        'keterangan',
        'sisa_peralihan',
        'gambar',
    ];

    public function transaksi()
    {
        return $this->belongsTo(TransaksiBahanMasuk::class, 'transaksi_bahan_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class);
    }

    public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class);
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class);
    }
}