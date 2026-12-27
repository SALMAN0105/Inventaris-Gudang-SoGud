<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;
use Carbon\Carbon;

class TransaksiBahanMasuk extends Model
{
    use SoftDeletes, TracksDeletedBy;

    protected $table = 'transaksi_bahan_masuk';

    protected $fillable = [
        'kode_transaksi',
        'kejuruan_id',
        'paket_id',
        'supplier',
        'penerima_barang',
        'nip_penerima',
        'tanggal_transaksi',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
    ];

    public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class);
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class);
    }

    public function bahanMasuk()
    {
        return $this->hasMany(BahanMasuk::class, 'transaksi_bahan_id');
    }

    /**
     * Generate unique transaction code: BM-YYYYMMDD-0001
     */
    public static function generateKodeTransaksi($date = null): string
    {
        $date = $date ? Carbon::parse($date) : now();
        $datePrefix = 'BM-' . $date->format('Ymd') . '-';

        $latest = self::where('kode_transaksi', 'like', $datePrefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest) {
            $lastNumber = (int) substr($latest->kode_transaksi, strlen($datePrefix));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $datePrefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get distinct arrival dates for this transaction
     */
    public function getTanggalMasukListAttribute()
    {
        return $this->bahanMasuk
            ->pluck('tanggal_masuk')
            ->map(function ($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->unique()
            ->values();
    }
}
