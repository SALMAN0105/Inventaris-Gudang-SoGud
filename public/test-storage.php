<?php
// Test if storage symlink is working properly
echo "<h2>Storage Link Test</h2>";

// Check if storage link exists
$storageLink = __DIR__ . '/storage';
echo "Storage link path: " . $storageLink . "<br>";

if (is_link($storageLink)) {
    echo "✓ Storage is a symlink<br>";
    echo "Link target: " . readlink($storageLink) . "<br>";
} else {
    echo "✗ Storage is not a symlink<br>";
}

if (is_dir($storageLink)) {
    echo "✓ Storage directory exists<br>";
    
    // List contents
    $files = scandir($storageLink);
    echo "Files in storage directory:<br>";
    foreach($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "- " . $file . "<br>";
        }
    }
    
    // Try to access a specific image file
    $testImagePath = 'barang_persediaan_transaksi_keluar/1770597118_12 Januari 2026 - Amirullah.jpeg';
    $fullPath = $storageLink . '/' . $testImagePath;
    
    if (file_exists($fullPath)) {
        echo "✓ Test image exists at: " . $fullPath . "<br>";
        echo "File size: " . filesize($fullPath) . " bytes<br>";
        echo "File URL should be: /storage/" . $testImagePath . "<br>";
        
        // Try to read first few bytes
        $handle = fopen($fullPath, 'rb');
        if ($handle) {
            $bytes = fread($handle, 10);
            fclose($handle);
            echo "First 10 bytes: " . bin2hex($bytes) . "<br>";
        }
    } else {
        echo "✗ Test image does not exist at: " . $fullPath . "<br>";
    }
} else {
    echo "✗ Storage directory does not exist<br>";
}
?>