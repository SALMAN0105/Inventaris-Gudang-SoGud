<?php
require_once 'vendor/autoload.php';

use Illuminate\Support\Facades\Storage;

// Check if we can access the storage
echo "Checking storage access...\n";

// Check if the symlink works
$testImagePath = 'barang_persediaan_transaksi_keluar/1770598286_29 Januari 2026 - Amirullah.jpg';
$exists = Storage::disk('public')->exists($testImagePath);
echo "File exists in storage: " . ($exists ? 'Yes' : 'No') . "\n";

// Try to get the URL
$url = Storage::url($testImagePath);
echo "Generated URL: " . $url . "\n";

// Check if we can read the file directly
$fullPath = storage_path('app/public/' . $testImagePath);
echo "Full path: " . $fullPath . "\n";
echo "File exists directly: " . (file_exists($fullPath) ? 'Yes' : 'No') . "\n";

// Try to get the public path
$publicPath = public_path('storage/' . $testImagePath);
echo "Public path: " . $publicPath . "\n";
echo "Public path exists: " . (file_exists($publicPath) ? 'Yes' : 'No') . "\n";