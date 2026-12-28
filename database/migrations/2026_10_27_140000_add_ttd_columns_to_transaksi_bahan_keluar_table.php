<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambahkan kolom TTD ke transaksi_bahan_keluar
        Schema::table('transaksi_bahan_keluar', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi_bahan_keluar', 'nip_instruktur')) {
                $table->string('nip_instruktur', 100)->nullable()->after('instruktur');
            }
            if (!Schema::hasColumn('transaksi_bahan_keluar', 'petugas_gudang')) {
                $table->string('petugas_gudang', 255)->nullable()->after('nip_instruktur');
            }
            if (!Schema::hasColumn('transaksi_bahan_keluar', 'nip_petugas_gudang')) {
                $table->string('nip_petugas_gudang', 100)->nullable()->after('petugas_gudang');
            }
            if (!Schema::hasColumn('transaksi_bahan_keluar', 'mengetahui')) {
                $table->string('mengetahui', 255)->nullable()->default('Anshari, S.Sos., M.Ak')->after('nip_petugas_gudang');
            }
            if (!Schema::hasColumn('transaksi_bahan_keluar', 'nip_mengetahui')) {
                $table->string('nip_mengetahui', 100)->nullable()->default('19770731 200312 1 007')->after('mengetahui');
            }
        });

        // 2. Tambahkan kolom TTD ke bahan_keluar
        Schema::table('bahan_keluar', function (Blueprint $table) {
            if (!Schema::hasColumn('bahan_keluar', 'nip_instruktur')) {
                $table->string('nip_instruktur', 100)->nullable()->after('instruktur');
            }
            if (!Schema::hasColumn('bahan_keluar', 'petugas_gudang')) {
                $table->string('petugas_gudang', 255)->nullable()->after('nip_instruktur');
            }
            if (!Schema::hasColumn('bahan_keluar', 'nip_petugas_gudang')) {
                $table->string('nip_petugas_gudang', 100)->nullable()->after('petugas_gudang');
            }
            if (!Schema::hasColumn('bahan_keluar', 'mengetahui')) {
                $table->string('mengetahui', 255)->nullable()->default('Anshari, S.Sos., M.Ak')->after('nip_petugas_gudang');
            }
            if (!Schema::hasColumn('bahan_keluar', 'nip_mengetahui')) {
                $table->string('nip_mengetahui', 100)->nullable()->default('19770731 200312 1 007')->after('mengetahui');
            }
        });

        // 3. Set nilai default untuk data yang sudah ada
        DB::table('transaksi_bahan_keluar')->whereNull('petugas_gudang')->orWhere('petugas_gudang', 'Amirullah, SE')->update([
            'petugas_gudang'     => 'Yuslan, S.T',
            'nip_petugas_gudang' => '19950408 202505 1 002',
            'mengetahui'         => 'Anshari, S.Sos., M.Ak',
            'nip_mengetahui'     => '19770731 200312 1 007',
        ]);

        DB::table('bahan_keluar')->whereNull('petugas_gudang')->orWhere('petugas_gudang', 'Amirullah, SE')->update([
            'petugas_gudang'     => 'Yuslan, S.T',
            'nip_petugas_gudang' => '19950408 202505 1 002',
            'mengetahui'         => 'Anshari, S.Sos., M.Ak',
            'nip_mengetahui'     => '19770731 200312 1 007',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi_bahan_keluar', function (Blueprint $table) {
            $table->dropColumn(['nip_instruktur', 'petugas_gudang', 'nip_petugas_gudang', 'mengetahui', 'nip_mengetahui']);
        });

        Schema::table('bahan_keluar', function (Blueprint $table) {
            $table->dropColumn(['nip_instruktur', 'petugas_gudang', 'nip_petugas_gudang', 'mengetahui', 'nip_mengetahui']);
        });
    }
};
