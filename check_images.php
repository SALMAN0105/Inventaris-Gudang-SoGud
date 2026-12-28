<?php
// Script sederhana untuk memeriksa data gambar di database
require_once __DIR__.'/vendor/autoload.php';

use Illuminate\Support\Facades\DB;

try {
    $results = DB::select('SELECT id, nama_barang, gambar FROM barang ORDER BY created_at DESC LIMIT 10');
    
    echo "Data Gambar Barang:\n";
    echo "==================\n";
    
    foreach ($results as $row) {
        echo "ID: {$row->id}\n";
        echo "Nama Barang: {$row->nama_barang}\n";
        echo "Gambar: {$row->gambar}\n";
        echo "---\n";
    }
    
    if (empty($results)) {
        echo "Tidak ada data barang ditemukan.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}