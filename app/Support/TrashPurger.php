<?php

namespace App\Support;

use App\Models\BahanKeluar;
use App\Models\BahanMasuk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus permanen satu data terhapus dengan aman.
 *
 * Data yang masih dirujuk data lain tidak dipaksa hilang, supaya
 * foreign key CASCADE tidak menghapus data yang masih aktif.
 * Khusus record transaksi bahan, item yang ikut terhapus bersama
 * record-nya ikut dihapus permanen; item yang masih aktif menahan
 * record-nya.
 */
class TrashPurger
{
    private ?array $references = null;

    /**
     * @return bool true kalau berhasil dihapus permanen,
     *              false kalau ditahan karena masih dirujuk data lain
     */
    public function forceDelete(string $type, $model): bool
    {
        // Item record yang ikut terhapus dibersihkan dulu.
        $itemClass = match ($type) {
            'transaksi-bahan-masuk' => BahanMasuk::class,
            'transaksi-bahan-keluar' => BahanKeluar::class,
            default => null,
        };

        if ($itemClass) {
            foreach ($itemClass::onlyTrashed()->where('transaksi_bahan_id', $model->getKey())->get() as $item) {
                if (! $this->forceDeleteRow($item)) {
                    return false;
                }
            }
        }

        return $this->forceDeleteRow($model);
    }

    private function forceDeleteRow($model): bool
    {
        if ($this->isStillReferenced($model->getTable(), $model->getKey())) {
            return false;
        }

        // File gambar baru ikut dihapus sekarang, bukan saat soft delete,
        // supaya data yang dipulihkan gambarnya masih ada.
        if (! empty($model->gambar)) {
            Storage::disk('public')->delete($model->gambar);
        }

        $model->forceDelete();

        return true;
    }

    private function isStillReferenced(string $table, $id): bool
    {
        foreach ($this->foreignKeyReferences()[$table] ?? [] as [$childTable, $column]) {
            if (DB::table($childTable)->where($column, $id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Peta tabel yang dirujuk => daftar [tabel anak, kolom foreign key].
     * Hanya MySQL yang punya information_schema seperti ini.
     */
    private function foreignKeyReferences(): array
    {
        if ($this->references !== null) {
            return $this->references;
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            return $this->references = [];
        }

        $map = [];
        $rows = DB::select(
            'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL'
        );

        foreach ($rows as $row) {
            $map[$row->REFERENCED_TABLE_NAME][] = [$row->TABLE_NAME, $row->COLUMN_NAME];
        }

        return $this->references = $map;
    }
}
