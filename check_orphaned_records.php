<?php
require_once __DIR__.'/vendor/autoload.php';

// Create Laravel application instance
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    // Check for orphaned records in bahan_masuk that don't have corresponding records in bahan
    $orphanedRecords = DB::select("
        SELECT bm.id, bm.bahan_id 
        FROM bahan_masuk bm 
        LEFT JOIN bahan b ON bm.bahan_id = b.id 
        WHERE b.id IS NULL
    ");
    
    if (count($orphanedRecords) > 0) {
        echo "Found " . count($orphanedRecords) . " orphaned records in bahan_masuk:\n";
        foreach ($orphanedRecords as $record) {
            echo "  - Record ID: {$record->id}, Bahan ID: {$record->bahan_id}\n";
        }
        
        // Optionally, we could delete these records or update them
        // For safety, I'll just report them for now
    } else {
        echo "No orphaned records found in bahan_masuk table.\n";
    }
    
    // Also check if there are any records in bahan table
    $bahanCount = DB::table('bahan')->count();
    echo "Total records in bahan table: {$bahanCount}\n";
    
    $bahanMasukCount = DB::table('bahan_masuk')->count();
    echo "Total records in bahan_masuk table: {$bahanMasukCount}\n";
    
    echo "Verification completed.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}