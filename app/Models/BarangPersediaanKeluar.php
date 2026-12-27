<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;
use App\Models\BarangPersediaan;

class BarangPersediaanKeluar extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $table = 'barang_persediaan_keluar';
    
    protected $fillable = [
        'barang_id',
        'nama_barang',
        'jumlah',
        'tanggal_keluar',
        'instruktur',
        'gambar',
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