<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\TracksDeletedBy;
use Illuminate\Database\Eloquent\Relations\HasMany; // Pastikan ini di-import

class Barang extends Model
{
    use SoftDeletes, TracksDeletedBy;

    use HasFactory;

    // Jika nama tabel kamu di database adalah 'gudang', aktifkan baris di bawah ini:
    // protected $table = 'gudang';

    protected $fillable = [
        'nama_barang',
        'spesifikasi',
        'jumlah',
        'satuan',
        'kondisi',
        'lokasi',
        'penanggung_jawab',
        'kejuruan_id',
        'gambar',
        'kategori',
    ];

    /**
     * Relasi ke tabel barang_masuk
     */
    public function barangMasuk(): HasMany
    {
        // Merujuk ke tabel barang_masuk dengan foreign key 'barang_id'
        return $this->hasMany(BarangMasuk::class, 'barang_id', 'id');
    }

    /**
     * Relasi ke tabel barang_keluar
     */
    public function barangKeluar(): HasMany
    {
        // Merujuk ke tabel barang_keluar dengan foreign key 'barang_id'
        return $this->hasMany(BarangKeluar::class, 'barang_id', 'id');
    }

    /**
     * Relasi ke tabel kejuruan
     */
    public function kejuruan()
    {
        return $this->belongsTo(Kejuruan::class);
    }
    
    /**
     * Fungsi untuk mendapatkan stok barang
     * Jika kolom stok tidak kosong, gunakan nilai itu
     * Jika kosong, hitung dari transaksi masuk/keluar
     */
    public function getStokAttribute()
    {
        // Cek apakah kolom stok ada di dalam model
        if (array_key_exists('stok', $this->attributes) && $this->attributes['stok'] !== null) {
            return $this->attributes['stok'];
        }
        
        // Jika kolom stok tidak ada, gunakan nilai jumlah
        if (isset($this->attributes['jumlah'])) {
            return $this->attributes['jumlah'];
        }
        
        // Hitung dari transaksi jika stok tidak di-set langsung
        $masuk = $this->barangMasuk()->sum('jumlah');
        $keluar = $this->barangKeluar()->sum('jumlah');
        return $masuk - $keluar;
    }
    
    /**
     * Atribut jumlah sebagai alias untuk stok
     */
    public function getJumlahAttribute()
    {
        return $this->getStokAttribute();
    }
    
    /**
     * Setter untuk jumlah
     */
    public function setJumlahAttribute($value)
    {
        $this->attributes['jumlah'] = $value;
        // Jika kolom stok ada, set juga
        if (array_key_exists('stok', $this->attributes)) {
            $this->attributes['stok'] = $value;
        }
    }
    
    /**
     * Setter untuk stok
     */
    public function setStokAttribute($value)
    {
        // Jika kolom stok ada di tabel, simpan nilainya
        if (array_key_exists('stok', $this->attributes)) {
            $this->attributes['stok'] = $value;
        }
        $this->attributes['jumlah'] = $value;
    }
    
    /**
     * Method untuk mengupdate stok langsung
     */
    public function updateStok($jumlah)
    {
        // Update kolom yang tersedia
        $this->jumlah = $jumlah;
        // Jika kolom stok ada, update juga
        if (array_key_exists('stok', $this->getAttributes())) {
            $this->stok = $jumlah;
        }
        $this->save();
    }
    
    /**
     * Method untuk menambah stok
     */
    public function tambahStok($jumlah)
    {
        $currentStok = $this->getStokAttribute();
        $this->updateStok($currentStok + $jumlah);
    }
    
    /**
     * Method untuk mengurangi stok
     */
    public function kurangiStok($jumlah)
    {
        $currentStok = $this->getStokAttribute();
        $newStok = max(0, $currentStok - $jumlah); // Pastikan stok tidak negatif
        $this->updateStok($newStok);
    }
}