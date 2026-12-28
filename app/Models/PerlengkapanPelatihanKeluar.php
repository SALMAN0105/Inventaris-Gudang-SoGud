<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerlengkapanPelatihanKeluar extends Model
{
    protected $table = 'perlengkapan_pelatihan_keluar';
    
    protected $fillable = [
        'perlengkapan_pelatihan_id',
        'nama_perlengkapan',
        'jumlah',
        'tanggal_keluar',
        'instruktur',
        'gambar',
        'keterangan',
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