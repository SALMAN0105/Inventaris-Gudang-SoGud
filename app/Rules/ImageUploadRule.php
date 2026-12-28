<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ImageUploadRule implements ValidationRule
{
    protected $maxSize;
    protected $allowedExtensions;

    public function __construct($maxSize = 2048, $allowedExtensions = ['jpeg', 'jpg', 'png', 'gif'])
    {
        $this->maxSize = $maxSize;
        $this->allowedExtensions = $allowedExtensions;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Check if value is an instance of UploadedFile
        if (! $value instanceof UploadedFile) {
            $fail('File yang diupload harus berupa file yang valid.');
            return;
        }

        // Check if file was uploaded without errors
        if (! $value->isValid()) {
            $fail('Terjadi kesalahan saat upload file.');
            return;
        }

        // Check file size (convert to KB for comparison)
        $fileSizeKB = $value->getSize() / 1024;
        if ($fileSizeKB > $this->maxSize) {
            $fail('Ukuran gambar tidak boleh lebih dari ' . ($this->maxSize / 1024) . 'MB.');
            return;
        }

        // Get the original file extension
        $extension = strtolower($value->getClientOriginalExtension());

        // If extension is available, check if it's in allowed list
        if ($extension && !in_array($extension, $this->allowedExtensions)) {
            $fail('Format gambar harus berupa: ' . implode(', ', $this->allowedExtensions) . '.');
            return;
        }

        // Alternative method: Check MIME type without relying solely on extension
        $mimeType = $value->getMimeType();
        $allowedMimeTypes = [
            'image/jpeg',
            'image/jpg', 
            'image/png',
            'image/gif',
            'image/bmp',
            'image/webp'
        ];

        if (!in_array($mimeType, $allowedMimeTypes)) {
            // As fallback, try to detect image using getimagesize
            $tempPath = $value->getPathname();
            $imageInfo = @getimagesize($tempPath);
            if ($imageInfo === false) {
                $fail('File yang diupload harus berupa gambar yang valid.');
                return;
            }
            
            // Verify that it's actually an image based on getimagesize result
            $validImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_BMP, IMAGETYPE_WEBP];
            if (!in_array($imageInfo[2], $validImageTypes)) {
                $fail('File yang diupload harus berupa gambar yang valid.');
                return;
            }
        }
    }
}