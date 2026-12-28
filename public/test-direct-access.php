<?php
// Test direct file access
$imagePath = 'storage/barang_persediaan_transaksi_keluar/1770597118_12 Januari 2026 - Amirullah.jpeg';

if (file_exists($imagePath)) {
    echo "File exists: " . $imagePath . "<br>";
    echo "File size: " . filesize($imagePath) . " bytes<br>";
    
    // Try to read first few bytes to verify it's a valid image
    $handle = fopen($imagePath, 'rb');
    if ($handle) {
        $bytes = fread($handle, 10);
        fclose($handle);
        echo "First 10 bytes: " . bin2hex($bytes) . "<br>";
        
        // Check if it's a JPEG
        if (substr(bin2hex($bytes), 0, 4) === 'ffd8') {
            echo "✓ File appears to be a valid JPEG<br>";
        } else {
            echo "✗ File may not be a valid JPEG<br>";
        }
    }
    
    // Try to display the image
    echo "<h3>Image Preview:</h3>";
    echo "<img src='" . $imagePath . "' alt='Test Image' style='max-width: 300px; border: 1px solid #ddd;'>";
    
} else {
    echo "File does not exist: " . $imagePath . "<br>";
    echo "Current directory: " . getcwd() . "<br>";
    
    // List files in storage directory
    $storageDir = 'storage/barang_persediaan_transaksi_keluar';
    if (is_dir($storageDir)) {
        echo "Files in storage directory:<br>";
        $files = scandir($storageDir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                echo "- " . $file . "<br>";
            }
        }
    } else {
        echo "Storage directory does not exist<br>";
    }
}
?>