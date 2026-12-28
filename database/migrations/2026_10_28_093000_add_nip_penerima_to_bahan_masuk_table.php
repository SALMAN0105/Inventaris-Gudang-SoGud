<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transaksi_bahan_masuk', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi_bahan_masuk', 'nip_penerima')) {
                $table->string('nip_penerima', 100)->nullable()->after('penerima_barang');
            }
        });

        Schema::table('bahan_masuk', function (Blueprint $table) {
            if (!Schema::hasColumn('bahan_masuk', 'nip_penerima')) {
                $table->string('nip_penerima', 100)->nullable()->after('penerima_barang');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi_bahan_masuk', function (Blueprint $table) {
            if (Schema::hasColumn('transaksi_bahan_masuk', 'nip_penerima')) {
                $table->dropColumn('nip_penerima');
            }
        });

        Schema::table('bahan_masuk', function (Blueprint $table) {
            if (Schema::hasColumn('bahan_masuk', 'nip_penerima')) {
                $table->dropColumn('nip_penerima');
            }
        });
    }
};
