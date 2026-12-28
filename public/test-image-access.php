<?php
// Simple test to check if images are accessible via web
$imagePath = 'storage/barang_persediaan_transaksi_keluar/1770598286_29 Januari 2026 - Amirullah.jpg';

echo "<h2>Testing Image Access</h2>";
echo "<p>Testing image: $imagePath</p>";

// Check if file exists
if (file_exists($imagePath)) {
    echo "<p style='color: green;'>✓ File exists on server</p>";
    
    // Try to get image info
    $imageInfo = getimagesize($imagePath);
    if ($imageInfo) {
        echo "<p style='color: green;'>✓ Image is valid</p>";
        echo "<p>Dimensions: " . $imageInfo[0] . " x " . $imageInfo[1] . "</p>";
        echo "<p>MIME Type: " . $imageInfo['mime'] . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Image is not valid</p>";
    }
    
    // Display the image
    echo "<h3>Image Preview:</h3>";
    echo "<img src='$imagePath' alt='Test Image' style='max-width: 300px; border: 1px solid #ccc;'>";
    
} else {
    echo "<p style='color: red;'>✗ File does not exist</p>";
    echo "<p>Looking for: " . realpath($imagePath) . "</p>";
}

echo "<hr>";
echo "<h3>Directory Contents:</h3>";
$dir = 'storage/barang_persediaan_transaksi_keluar/';
if (is_dir($dir)) {
    $files = scandir($dir);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "<li>$file</li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p>Directory not found: $dir</p>";
}
?>