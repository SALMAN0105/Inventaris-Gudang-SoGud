<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;

class BarangPersediaan extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;

    protected $table = 'barang_persediaans';
    
    protected $fillable = [
        'nama_barang',
        'kode_barang',
        'kategori',
        'jumlah',
        'satuan',
        'harga_satuan',
        'lokasi',
        'spesifikasi',
        'kejuruan_id'
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'harga_satuan' => 'decimal:2',
    ];

    // Accessors to map fields appropriately for the view
    public function getNamaPersediaanAttribute()
    {
        return $this->nama_barang;
    }

    public function getDeskripsiAttribute()
    {
        return $this->spesifikasi;
    }
}
