<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PermintaanPersediaan extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;

    protected $table = 'permintaan_persediaan';

    protected $fillable = [
        'user_id',
        'batch_code',
        'barang_id',
        'jumlah',
        'jumlah_disetujui',
        'satuan',
        'keterangan',
        'keterangan_admin',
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

    public function barang()
    {
        return $this->belongsTo(BarangPersediaan::class, 'barang_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
