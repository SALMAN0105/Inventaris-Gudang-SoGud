<?php
// Test image access
$imagePath = 'storage/barang_persediaan_transaksi_keluar/1770598286_29 Januari 2026 - Amirullah.jpg';
$fullPath = __DIR__ . '/' . $imagePath;

echo "Testing image access:\n";
echo "Image path: " . $imagePath . "\n";
echo "Full path: " . $fullPath . "\n";
echo "File exists: " . (file_exists($fullPath) ? 'Yes' : 'No') . "\n";
echo "File size: " . (file_exists($fullPath) ? filesize($fullPath) : 'N/A') . " bytes\n";

if (file_exists($fullPath)) {
    echo "Image URL should be: http://localhost/inventaris_app%20-%20Copy/" . $imagePath . "\n";
    echo "Direct access test: <img src='" . $imagePath . "' width='100' height='100'>";
}
?>