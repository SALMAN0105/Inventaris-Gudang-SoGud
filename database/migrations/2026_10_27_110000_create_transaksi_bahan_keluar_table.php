<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Buat tabel transaksi_bahan_keluar
        if (!Schema::hasTable('transaksi_bahan_keluar')) {
            Schema::create('transaksi_bahan_keluar', function (Blueprint $table) {
                $table->id();
                $table->string('kode_transaksi', 50)->unique();
                $table->unsignedBigInteger('kejuruan_id')->nullable();
                $table->unsignedBigInteger('paket_id')->nullable();
                $table->string('instruktur')->nullable();
                $table->date('tanggal_transaksi');
                $table->text('keterangan')->nullable();
                $table->string('status', 50)->default('menunggu');
                $table->string('gambar')->nullable();
                $table->timestamps();

                $table->index('kejuruan_id');
                $table->index('paket_id');
                $table->index('tanggal_transaksi');
            });
        }

        // 2. Tambahkan kolom ke tabel bahan_keluar
        Schema::table('bahan_keluar', function (Blueprint $table) {
            if (!Schema::hasColumn('bahan_keluar', 'kode_transaksi')) {
                $table->string('kode_transaksi', 50)->nullable()->after('id')->index();
            }
            if (!Schema::hasColumn('bahan_keluar', 'transaksi_bahan_id')) {
                $table->unsignedBigInteger('transaksi_bahan_id')->nullable()->after('kode_transaksi')->index();
            }
        });

        // 3. Backfill data lama agar memiliki relasi transaksi batch
        $unlinkedItems = DB::table('bahan_keluar')
            ->whereNull('transaksi_bahan_id')
            ->orderBy('id', 'asc')
            ->get();

        if ($unlinkedItems->isNotEmpty()) {
            // Kelompokkan berdasarkan paket_id, instruktur, dan tanggal_keluar (tanggal saja)
            $grouped = $unlinkedItems->groupBy(function ($item) {
                $tgl = $item->tanggal_keluar ? Carbon::parse($item->tanggal_keluar)->format('Y-m-d') : 'unknown';
                $instruktur = trim($item->instruktur ?? 'unknown');
                $paket = $item->paket_id ?? 0;
                return "{$paket}_{$instruktur}_{$tgl}";
            });

            $counter = 1;
            foreach ($grouped as $groupKey => $items) {
                $first = $items->first();
                $tgl = $first->tanggal_keluar ? Carbon::parse($first->tanggal_keluar)->format('Y-m-d') : now()->format('Y-m-d');
                $dateCode = Carbon::parse($tgl)->format('Ymd');
                $kodeTransaksi = 'BK-' . $dateCode . '-' . str_pad($counter, 4, '0', STR_PAD_LEFT);

                // Pastikan kode unik
                while (DB::table('transaksi_bahan_keluar')->where('kode_transaksi', $kodeTransaksi)->exists()) {
                    $counter++;
                    $kodeTransaksi = 'BK-' . $dateCode . '-' . str_pad($counter, 4, '0', STR_PAD_LEFT);
                }

                $transaksiId = DB::table('transaksi_bahan_keluar')->insertGetId([
                    'kode_transaksi'   => $kodeTransaksi,
                    'kejuruan_id'      => $first->kejuruan_id,
                    'paket_id'         => $first->paket_id,
                    'instruktur'       => $first->instruktur,
                    'tanggal_transaksi'=> $tgl,
                    'keterangan'       => $first->keterangan,
                    'status'           => $first->status ?? 'menunggu',
                    'gambar'           => $first->gambar ?? null,
                    'created_at'       => $first->created_at ?? now(),
                    'updated_at'       => $first->updated_at ?? now(),
                ]);

                $itemIds = $items->pluck('id')->toArray();
                DB::table('bahan_keluar')
                    ->whereIn('id', $itemIds)
                    ->update([
                        'transaksi_bahan_id' => $transaksiId,
                        'kode_transaksi'     => $kodeTransaksi,
                    ]);

                $counter++;
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bahan_keluar', function (Blueprint $table) {
            if (Schema::hasColumn('bahan_keluar', 'transaksi_bahan_id')) {
                $table->dropColumn('transaksi_bahan_id');
            }
            if (Schema::hasColumn('bahan_keluar', 'kode_transaksi')) {
                $table->dropColumn('kode_transaksi');
            }
        });

        Schema::dropIfExists('transaksi_bahan_keluar');
    }
};
