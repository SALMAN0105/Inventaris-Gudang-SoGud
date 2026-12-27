<?php
// Test if images are accessible via web server
$imagePath = 'storage/barang_persediaan_transaksi_keluar/1770597118_12 Januari 2026 - Amirullah.jpeg';
$fullUrl = 'http://localhost:8000/' . $imagePath;

echo "<h2>Web Image Test</h2>";
echo "Testing image URL: $fullUrl<br>";

// Try to get image info
$imageInfo = @getimagesize($fullUrl);
if ($imageInfo) {
    echo "✓ Image is accessible via web<br>";
    echo "Image dimensions: " . $imageInfo[0] . "x" . $imageInfo[1] . "<br>";
    echo "MIME type: " . $imageInfo['mime'] . "<br>";
} else {
    echo "✗ Image is NOT accessible via web<br>";
}

// Also test with file_get_contents
echo "<h3>Direct file access test:</h3>";
$localPath = __DIR__ . '/' . $imagePath;
if (file_exists($localPath)) {
    echo "✓ Local file exists: $localPath<br>";
    echo "File size: " . filesize($localPath) . " bytes<br>";
} else {
    echo "✗ Local file does not exist: $localPath<br>";
}
?>