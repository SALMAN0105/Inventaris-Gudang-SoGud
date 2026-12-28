<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

class ImageController extends Controller
{
    public function show($path)
    {
        // Security check - only allow specific directories
        $allowedPaths = [
            'barang_persediaan_transaksi_keluar',
            'barang_persediaan_transaksi_masuk',
            'bahan_keluar',
            'bahan_masuk',
            'perlengkapan_transaksi_keluar',
            'perlengkapan_transaksi_masuk'
        ];
        
        $pathParts = explode('/', $path);
        $directory = $pathParts[0] ?? '';
        
        if (!in_array($directory, $allowedPaths)) {
            abort(404);
        }
        
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }
        
        $file = Storage::disk('public')->path($path);
        $mimeType = mime_content_type($file);
        
        return Response::file($file, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=31536000'
        ]);
    }
}