<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom verifikasi transaksi perlengkapan keluar.
     * Halaman dan aksi verifikasi mengandalkan kolom status
     * (menunggu/disetujui/ditolak) yang sebelumnya tidak ada,
     * sehingga keduanya error 500.
     */
    public function up(): void
    {
        Schema::table('perlengkapan_pelatihan_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('perlengkapan_pelatihan_keluar', 'status')) {
                $table->string('status')->default('menunggu')->index();
            }
            if (! Schema::hasColumn('perlengkapan_pelatihan_keluar', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable();
            }
            if (! Schema::hasColumn('perlengkapan_pelatihan_keluar', 'tanggal_disetujui')) {
                $table->timestamp('tanggal_disetujui')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('perlengkapan_pelatihan_keluar', function (Blueprint $table) {
            foreach (['status', 'approved_by', 'tanggal_disetujui'] as $column) {
                if (Schema::hasColumn('perlengkapan_pelatihan_keluar', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
