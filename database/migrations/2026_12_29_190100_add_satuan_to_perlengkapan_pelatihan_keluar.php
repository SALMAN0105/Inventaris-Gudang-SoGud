<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transaksi perlengkapan keluar mencatat satuan dari master,
     * tetapi kolomnya belum ada sehingga insert gagal setelah
     * satuan dimasukkan ke fillable model.
     */
    public function up(): void
    {
        Schema::table('perlengkapan_pelatihan_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('perlengkapan_pelatihan_keluar', 'satuan')) {
                $table->string('satuan', 50)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('perlengkapan_pelatihan_keluar', function (Blueprint $table) {
            if (Schema::hasColumn('perlengkapan_pelatihan_keluar', 'satuan')) {
                $table->dropColumn('satuan');
            }
        });
    }
};
