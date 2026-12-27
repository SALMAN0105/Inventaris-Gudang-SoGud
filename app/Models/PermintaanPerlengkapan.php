<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PermintaanPerlengkapan extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;

    protected $table = 'permintaan_perlengkapan';

    protected $fillable = [
        'user_id',
        'perlengkapan_pelatihan_id',
        'jumlah',
        'satuan',
        'keterangan',
        'status',
        'tanggal_disetujui',
        'approved_by',
        'tanggal_keluar',
        'instruktur',
        'gambar'
    ];

    protected $casts = [
        'tanggal_disetujui' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function perlengkapan()
    {
        return $this->belongsTo(PerlengkapanPelatihan::class, 'perlengkapan_pelatihan_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
