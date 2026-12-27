<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class PerlengkapanPelatihan extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $fillable = [
        'nama_perlengkapan',
        'satuan',
        'jumlah',
        'deskripsi',
        'gambar',
        'kejuruan_id',
        'program_pelatihan_id',
        'paket_id'
    ];

    protected $casts = [
        'jumlah' => 'integer',
    ];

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
}