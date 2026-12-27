<?php
require_once '../vendor/autoload.php';
$app = require_once '../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "<h2>Image Display Test</h2>";

$transactions = \App\Models\BarangPersediaanKeluar::whereNotNull('gambar')->limit(5)->get();

foreach($transactions as $transaction) {
    $hasImage = $transaction->gambar && Storage::disk('public')->exists($transaction->gambar);
    
    if($hasImage) {
        $storageUrl = Storage::url($transaction->gambar);
        $directPath = '/storage/' . $transaction->gambar;
        
        echo "<div style='margin: 20px 0; padding: 10px; border: 1px solid #ddd;'>";
        echo "<h3>Transaction ID: " . $transaction->id . "</h3>";
        echo "<p>Storage URL: " . $storageUrl . "</p>";
        echo "<p>Direct Path: " . $directPath . "</p>";
        echo "<p>File exists: " . (Storage::disk('public')->exists($transaction->gambar) ? 'Yes' : 'No') . "</p>";
        
        echo "<div style='display: flex; gap: 20px;'>";
        echo "<div>";
        echo "<h4>Direct Path (new approach):</h4>";
        echo "<img src='" . $directPath . "' width='100' height='100' style='object-fit: cover; border: 1px solid #ddd;' onerror=\"this.style.border='2px solid red'; this.nextSibling.style.display='block';\" />";
        echo "<span style='display: none; color: red;'>Failed to load</span>";
        echo "</div>";
        
        echo "<div>";
        echo "<h4>Storage URL (fallback):</h4>";
        echo "<img src='" . $storageUrl . "' width='100' height='100' style='object-fit: cover; border: 1px solid #ddd;' onerror=\"this.style.border='2px solid red'; this.nextSibling.style.display='block';\" />";
        echo "<span style='display: none; color: red;'>Failed to load</span>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
    }
}
?>