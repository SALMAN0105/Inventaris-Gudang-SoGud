<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Log Aktivitas + Data Terhapus (restore maksimal 30 hari)
 * khusus akun Admin Gudang.
 *
 * - users.is_admin_gudang menandai akun Admin Gudang. Ini BUKAN role baru:
 *   akun tersebut tetap role=admin, admin biasa tidak ikut mendapat akses.
 * - Tabel data master/transaksi/permintaan mendapat kolom deleted_at
 *   (soft delete) dan deleted_by (siapa yang menghapus).
 */
return new class extends Migration
{
    /** Tabel yang datanya bisa dipulihkan dari menu Data Terhapus. */
    private array $tables = [
        'bahan',
        'bahan_masuk',
        'bahan_keluar',
        'transaksi_bahan_masuk',
        'transaksi_bahan_keluar',
        'barangs',
        'barang_masuk',
        'barang_keluar',
        'barang_persediaans',
        'barang_persediaan_masuk',
        'barang_persediaan_keluar',
        'perlengkapan_pelatihans',
        'perlengkapan_pelatihan_masuk',
        'perlengkapan_pelatihan_keluar',
        'kejuruan',
        'program_pelatihan',
        'paket',
        'gudang',
        'permintaan_bahans',
        'permintaan_perlengkapan',
        'permintaan_persediaan',
    ];

    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'is_admin_gudang')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_admin_gudang')->default(false)->index()->after('role');
            });
        }

        // Tandai akun Admin Gudang yang sudah ada (role admin, nama ADMIN GUDANG).
        // Admin biasa dengan role yang sama tidak ikut tertandai.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_admin_gudang')) {
            DB::table('users')
                ->where('role', 'admin')
                ->whereRaw('UPPER(TRIM(name)) = ?', ['ADMIN GUDANG'])
                ->update(['is_admin_gudang' => true]);
        }

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $needsDeletedAt = ! Schema::hasColumn($tableName, 'deleted_at');
            $needsDeletedBy = ! Schema::hasColumn($tableName, 'deleted_by');

            if ($needsDeletedAt || $needsDeletedBy) {
                Schema::table($tableName, function (Blueprint $table) use ($needsDeletedAt, $needsDeletedBy) {
                    if ($needsDeletedAt) {
                        $table->softDeletes()->index();
                    }
                    if ($needsDeletedBy) {
                        $table->unsignedBigInteger('deleted_by')->nullable()->index();
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $columns = [];
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                $columns[] = 'deleted_at';
            }
            if (Schema::hasColumn($tableName, 'deleted_by')) {
                $columns[] = 'deleted_by';
            }

            if ($columns) {
                Schema::table($tableName, function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_admin_gudang')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_admin_gudang');
            });
        }
    }
};
