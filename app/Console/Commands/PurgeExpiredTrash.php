<?php

namespace App\Console\Commands;

use App\Support\TrashPurger;
use App\Support\TrashRegistry;
use Illuminate\Console\Command;

/**
 * Hapus permanen data terhapus yang sudah lewat masa restore (30 hari).
 *
 * Data yang masih dirujuk data aktif lain tidak ikut dihapus permanen,
 * supaya foreign key CASCADE tidak menghapus data yang masih hidup.
 * Data seperti itu ditahan dan dilaporkan, bukan dipaksa hilang.
 */
class PurgeExpiredTrash extends Command
{
    protected $signature = 'trash:purge-expired
        {--days= : Masa restore dalam hari (default dari TrashRegistry)}
        {--dry-run : Hanya tampilkan yang akan dihapus, tanpa menghapus}';

    protected $description = 'Hapus permanen data terhapus yang sudah lewat masa restore 30 hari';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: TrashRegistry::RETENTION_DAYS);
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);
        $purger = new TrashPurger();

        $purged = 0;
        $blocked = 0;

        foreach (TrashRegistry::types() as $key => [$modelClass, $label]) {
            $expired = $modelClass::onlyTrashed()
                ->where('deleted_at', '<=', $cutoff)
                ->orderBy('deleted_at')
                ->get();

            foreach ($expired as $model) {
                if ($dryRun) {
                    $this->line("[dry-run] Akan dihapus permanen: {$label} #{$model->getKey()} (terhapus {$model->deleted_at})");
                    $purged++;
                    continue;
                }

                if (! $purger->forceDelete($key, $model)) {
                    $blocked++;
                    $this->warn("Ditahan: {$label} #{$model->getKey()} masih dirujuk data lain.");
                    continue;
                }

                $purged++;
            }
        }

        $this->info(($dryRun ? '[dry-run] ' : '') . "Selesai. Dihapus permanen: {$purged}, ditahan karena masih dirujuk: {$blocked}.");

        return self::SUCCESS;
    }

}
