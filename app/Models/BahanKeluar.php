<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class BahanKeluar extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $table = 'bahan_keluar';
    
    protected $fillable = [
        'kode_transaksi',
        'transaksi_bahan_id',
        'gudang_id',
        'kejuruan_id',
        'bahan_id',
        'paket_id',
        'nama_bahan',
        'jumlah',
        'tanggal_keluar',
        'instruktur',
        'nip_instruktur',
        'petugas_gudang',
        'nip_petugas_gudang',
        'mengetahui',
        'nip_mengetahui',
        'gambar',
        'keterangan',
        'status'
    ];

    public function transaksi()
    {
        return $this->belongsTo(TransaksiBahanKeluar::class, 'transaksi_bahan_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class);
    }

    public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'bahan_id');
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