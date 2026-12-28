<?php

// Create symlink using PHP
$target = __DIR__ . '/storage/app/public';
$link = __DIR__ . '/public/storage';

echo "Target: $target\n";
echo "Link: $link\n";

// Check if target exists
if (!is_dir($target)) {
    echo "Target directory does not exist!\n";
    exit(1);
}

// Remove existing link if it's a directory
if (is_dir($link) && !is_link($link)) {
    echo "Removing existing directory...\n";
    // Remove directory contents first
    $files = glob($link . '/*');
    foreach($files as $file) {
        if(is_file($file)) {
            unlink($file);
        }
    }
    rmdir($link);
}

// Create symlink
if (symlink($target, $link)) {
    echo "Symlink created successfully!\n";
} else {
    echo "Failed to create symlink!\n";
    
    // Try alternative approach - copy files
    echo "Trying to copy files instead...\n";
    if (!is_dir($link)) {
        mkdir($link, 0755, true);
    }
    
    // Copy all files from target to link
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($target, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $item) {
        $targetPath = $item->getPathname();
        $relativePath = str_replace($target, '', $targetPath);
        $linkPath = $link . $relativePath;
        
        if ($item->isDir()) {
            if (!is_dir($linkPath)) {
                mkdir($linkPath);
            }
        } else {
            copy($targetPath, $linkPath);
        }
    }
    
    echo "Files copied successfully!\n";
}

// Test the link
if (is_link($link)) {
    echo "Storage is a proper symlink\n";
} else {
    echo "Storage is a directory (copied files)\n";
}

echo "Done!\n";