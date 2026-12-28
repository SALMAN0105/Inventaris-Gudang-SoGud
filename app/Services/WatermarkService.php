<?php

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class WatermarkService
{
    protected $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Add BPVP2 watermark to an image
     * 
     * @param string $imagePath Path to the original image
     * @param string $watermarkPosition Position of watermark (bottom-right, bottom-left, top-right, top-left, center)
     * @param int $opacity Opacity of the watermark (0-100)
     * @return \Intervention\Image\Image
     */
    public function addWatermark($imagePath, $watermarkPosition = 'bottom-right', $opacity = 50)
    {
        // Load the original image
        $image = $this->manager->read($imagePath);

        // Load the BPVP2 logo
        $logoPath = public_path('image/bpvp2.png');
        
        if (!file_exists($logoPath)) {
            throw new \Exception('BPVP2 logo not found at ' . $logoPath);
        }

        $logo = $this->manager->read($logoPath);

        // Calculate position based on the selected position
        switch ($watermarkPosition) {
            case 'top-left':
                $x = 10;
                $y = 10;
                break;
            case 'top-right':
                $x = $image->width() - $logo->width() - 10;
                $y = 10;
                break;
            case 'bottom-left':
                $x = 10;
                $y = $image->height() - $logo->height() - 10;
                break;
            case 'center':
                $x = ($image->width() - $logo->width()) / 2;
                $y = ($image->height() - $logo->height()) / 2;
                break;
            case 'bottom-right':
            default:
                $x = $image->width() - $logo->width() - 10;
                $y = $image->height() - $logo->height() - 10;
                break;
        }

        // Insert the logo onto the image with opacity
        $image->place($logo, 'top-left', $x, $y, $opacity / 100);

        return $image;
    }

    /**
     * Save watermarked image
     * 
     * @param string $sourceImagePath Path to the original image
     * @param string $destinationPath Path where watermarked image will be saved
     * @param string $watermarkPosition Position of watermark
     * @param int $opacity Opacity of the watermark
     * @return bool
     */
    public function saveWatermarkedImage($sourceImagePath, $destinationPath, $watermarkPosition = 'bottom-right', $opacity = 50)
    {
        try {
            $watermarkedImage = $this->addWatermark($sourceImagePath, $watermarkPosition, $opacity);
            $watermarkedImage->save($destinationPath);
            return true;
        } catch (\Exception $e) {
            \Log::error('Error adding watermark: ' . $e->getMessage());
            return false;
        }
    }
}