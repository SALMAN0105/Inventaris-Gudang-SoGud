<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PermintaanBahan extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;

    protected $table = 'permintaan_bahans';

    protected $fillable = [
        'user_id',
        'bahan_id',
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
        'tanggal_permintaan' => 'datetime',
        'tanggal_disetujui' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}