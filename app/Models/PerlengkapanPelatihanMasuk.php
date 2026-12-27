<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class PerlengkapanPelatihanMasuk extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $table = 'perlengkapan_pelatihan_masuk';
    
    protected $fillable = [
        'perlengkapan_pelatihan_id',
        'nama_perlengkapan',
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

    public function perlengkapanPelatihan()
    {
        return $this->belongsTo(PerlengkapanPelatihan::class, 'perlengkapan_pelatihan_id');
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