<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Storage;
use App\Models\BarangPersediaanKeluar;

echo "Testing image paths...\n\n";

// Get all transactions with images
$transactions = BarangPersediaanKeluar::whereNotNull('gambar')->get();

foreach ($transactions as $transaction) {
    echo "Transaction ID: " . $transaction->id . "\n";
    echo "Image path: " . $transaction->gambar . "\n";
    
    // Check if file exists in storage
    $exists = Storage::disk('public')->exists($transaction->gambar);
    echo "File exists in storage: " . ($exists ? 'Yes' : 'No') . "\n";
    
    // Get the full URL
    $url = Storage::url($transaction->gambar);
    echo "Generated URL: " . $url . "\n";
    
    // Try to get the real path
    $realPath = Storage::disk('public')->path($transaction->gambar);
    echo "Real path: " . $realPath . "\n";
    echo "File exists at real path: " . (file_exists($realPath) ? 'Yes' : 'No') . "\n";
    
    echo "-------------------\n";
}