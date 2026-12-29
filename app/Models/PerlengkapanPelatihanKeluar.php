<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class PerlengkapanPelatihanKeluar extends Model
{
    use SoftDeletes, TracksDeletedBy;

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
        'satuan',
        'status',
        'approved_by',
        'tanggal_disetujui',
    ];

    protected $casts = [
        'tanggal_keluar' => 'date',
        'tanggal_disetujui' => 'datetime',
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