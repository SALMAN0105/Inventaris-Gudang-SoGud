<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class Bahan extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $table = 'bahan';
    
    protected $fillable = [
        'kode_bahan',
        'gudang_id',
        'kejuruan_id',
        'program_pelatihan_id',
        'paket_id',
        'spesifikasi',
        'nama_bahan',
        'kategori',
        'satuan',
        'deskripsi',
        'jenis',
        'gambar'
    ];

    public function gudang()
    {
        return $this->belongsTo(Gudang::class);
    }

   public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class, 'kejuruan_id');
    }
    
    public function programPelatihan()
    {
        return $this->belongsTo(ProgramPelatihan::class, 'program_pelatihan_id');
    }
    
    public function paket()
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    public function bahanMasuk()
    {
        return $this->hasMany(BahanMasuk::class);
    }

    public function bahanKeluar()
    {
        return $this->hasMany(BahanKeluar::class);
    }

    public function getStokGudang()
    {
        $masuk = $this->bahanMasuk()->where('gudang_id', $this->gudang_id)->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
        $keluar = $this->bahanKeluar()->where('gudang_id', $this->gudang_id)->sum('jumlah');
        return $masuk - $keluar;
    }
}