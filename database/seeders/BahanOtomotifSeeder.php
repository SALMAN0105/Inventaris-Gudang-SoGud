<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BahanOtomotifSeeder extends Seeder
{
    public function run()
    {
        // 1. CARI ID KEJURUAN (Otomotif)
        $kejuruan = DB::table('kejuruan')
                      ->where('nama_kejuruan', 'like', '%Otomotif%')
                      ->first();

        // 2. CARI ID PROGRAM (Service Sepeda Motor Injeksi)
        $program = DB::table('program_pelatihan')
                     ->where('nama_program', 'like', '%Service Sepeda Motor Injeksi%')
                     ->first();

        // 3. CARI ID PAKET (Service Sepeda Motor Injeksi)
        // Kita cari paket yang namanya mirip, pastikan PelatihanSeeder sudah dijalankan sebelumnya
        $paket = DB::table('paket')
                   ->where('nama_paket', 'like', '%Service Sepeda Motor Injeksi%')
                   ->first();

        // Pengecekan agar tidak error jika data induk belum ada
        if (!$kejuruan || !$program || !$paket) {
            $this->command->error("DATA INDUK TIDAK DITEMUKAN! Pastikan Anda sudah menjalankan PelatihanSeeder.");
            $this->command->info("Kejuruan: " . ($kejuruan ? 'OK' : 'MISSING'));
            $this->command->info("Program: " . ($program ? 'OK' : 'MISSING'));
            $this->command->info("Paket: " . ($paket ? 'OK' : 'MISSING'));
            return; // Berhenti jika data induk tidak lengkap
        }

        $kejuruanId = $kejuruan->id;
        $programId  = $program->id;
        $paketId    = $paket->id;

        // 4. DATA BAHAN (Lengkap)
        $items = [
            // ATK & Kantor
            ['Spidol white board', 'Snowman ( merah)', 'Pcs', 'ATK'],
            ['Spidol white board', 'Snowman ( hitam)', 'Pcs', 'ATK'],
            ['Spidol white board', 'Snowman ( biru)', 'Pcs', 'ATK'],
            ['Tinta printer', 'EPSON L3110 BK 003', 'Pcs', 'ATK'],
            ['Tinta printer', 'EPSON L3110 Y 003', 'Pcs', 'ATK'],
            ['Tinta printer', 'EPSON L3110 C 003', 'Pcs', 'ATK'],
            ['Tinta printer', 'EPSON L3110 M 003', 'Pcs', 'ATK'],
            ['Kertas A4', '210x 207 mm', 'Rim', 'ATK'],
            ['Kertas Folio Bergaris', 'Sidu, 200 sheet', 'Pcs', 'ATK'],
            ['Isolasi', 'National', 'Pcs', 'ATK'],

            // Kebersihan & Consumables
            ['Kain Lap/ majun', 'Majun', 'Kg', 'Perlengkapan'],
            ['Sabun colek', 'Ekonomi ( 3kg )', 'Ember', 'Perlengkapan'],
            ['Sarung tangan', 'Kain', 'Pasang', 'Perlengkapan'],
            ['Kertas amplas', 'Nomor 500', 'Lembar', 'Perlengkapan'],
            ['Kuas', '1 Inci, High Quality', 'Pcs', 'Perlengkapan'],
            ['Lem threebond', 'Kecil', 'Pcs', 'Perlengkapan'],
            ['Lem Silicon merah', 'Kecil', 'Pcs', 'Perlengkapan'],
            ['Seal Tape', 'all merk', 'Pcs', 'Perlengkapan'],

            // Cairan & Oli (Fluids)
            ['Bahan bakar', 'Pertamax', 'Liter', 'Bahan Bakar'],
            ['Injektor cleaner', '@500 ml', 'Botol', 'Cairan'],
            ['Penetrant', 'Wd-40, 412 ml', 'Kaleng', 'Cairan'],
            ['Oli mesin', 'Yamalube gold, @1 L', 'Botol', 'Oli'],
            ['Oli mesin', 'Yamalube matic, @0.8 L', 'Botol', 'Oli'],
            ['Oli mesin', 'AHM Matic, @0.8 L', 'Botol', 'Oli'],
            ['Gear oil matic (oli gardan)', 'Yamalube, 140 ml', 'Botol', 'Oli'],
            ['Gear oil matic (oli gardan)', 'AHM, 120 ml', 'Botol', 'Oli'],
            ['Air radiator', 'Ahm 1 liter', 'Botol', 'Cairan'],
            ['Minyak rem', 'Dot 3 @ 300ml Merah', 'Botol', 'Cairan'],
            ['Grease', 'Top 1 one 500 gr', 'Kaleng', 'Cairan'],
            ['Oli shock breaker', 'Yamalube', 'Botol', 'Oli'],

            // Sparepart Mesin & Body
            ['Filter udara', 'Mio M3, Ori', 'Pcs', 'Sparepart'],
            ['Filter udara', 'Honda Beat 2020, Ori', 'Pcs', 'Sparepart'],
            ['Busi iridium', 'Honda Beat 2020( NGK)', 'Pcs', 'Sparepart'],
            ['Busi', 'Ulir pendek NGK', 'Pcs', 'Sparepart'],
            ['Tutup busi', 'Honda', 'Pcs', 'Sparepart'],
            ['V Belt Set', 'Mio M3 125, Ori', 'Set', 'Sparepart'],
            ['V Belt Set', 'Honda Beat 2020, Ori', 'Set', 'Sparepart'],
            ['Kampas rem Cakram', 'Honda Beat 2020, Ori', 'Set', 'Sparepart'],
            ['Kampas rem Cakram', 'Mio M3, Ori', 'Set', 'Sparepart'],
            ['Oil Seal shock breaker', 'Honda Beat 2020, Ori', 'Set', 'Sparepart'],
            ['Oil Seal shock breaker', 'Mio M3, Ori', 'Set', 'Sparepart'],
            ['pompa bahn bakar', 'honda beat 2020', 'unit', 'Sparepart'],
            ['Filter pompa BBM', 'Honda Beat street 2020', 'Pcs', 'Sparepart'],
            ['Baut Spit cap', 'Yamaha', 'Pcs', 'Sparepart'],
            ['Baut Spit cap', 'Honda Beat 2020', 'Pcs', 'Sparepart'],
            ['Baut Penyetel Klep', 'Yamaha jupiter z', 'Pcs', 'Sparepart'],

            // Kelistrikan
            ['Kabel Serabut Biru', 'Diameter 0,8 mm', 'Roll', 'Kelistrikan'],
            ['Kabel Serabut Merah', 'Diameter 0,8 mm', 'Roll', 'Kelistrikan'],
            ['Kabel Serabut Kuning', 'Diameter 0,8 mm', 'Roll', 'Kelistrikan'],
            ['Accu kering', 'GS 12 V 6 AH', 'Pcs', 'Kelistrikan'],
            ['Accu kering', 'GS 12 v 3,5 AH', 'Pcs', 'Kelistrikan'],
            ['Bohlam depan', '12 v 2 Filamen', 'dos', 'Kelistrikan'],
            ['Bohlam belakang', '12 v 2 Filamen', 'dos', 'Kelistrikan'],
            ['Lampu sein', '12 (50 pcs) Orens', 'dos', 'Kelistrikan'],
            ['Lampu Speedometer', '1,7 Watt (50 pcs)', 'dos', 'Kelistrikan'],
            ['Fuse mikro', '5 Ampere', 'dos', 'Kelistrikan'],
            ['Fuse mikro', '10 Ampere', 'dos', 'Kelistrikan'],
            ['Fuse mikro', '20 Ampere', 'dos', 'Kelistrikan'],
            ['Baterai (isi 2)', 'alkalin AAA', 'pcs', 'Kelistrikan'],
            ['Baterai (isi 2)', 'alkalin AA', 'pcs', 'Kelistrikan'],
        ];

        foreach ($items as $index => $item) {
            $namaBahan = $item[0];
            $spesifikasi = $item[1];
            $satuan = $item[2];
            $kategori = $item[3];


            // Kode Bahan: BHN-OTO-0001
            $nomorUrut = str_pad($index + 1, 4, '0', STR_PAD_LEFT);
            $kodeBahan = 'BHN-OTO-' . $nomorUrut;

            // Cek exist
            $exists = DB::table('bahan')
                ->where('kode_bahan', $kodeBahan)
                ->exists();

            if (!$exists) {
                DB::table('bahan')->insert([
                    'gudang_id'            => null,
                    'kejuruan_id'          => $kejuruanId,     // <--- SUDAH TERISI
                    'program_pelatihan_id' => $programId,      // <--- SUDAH TERISI
                    'paket_id'             => $paketId,        // <--- SUDAH TERISI
                    'kode_bahan'           => $kodeBahan,
                    'nama_bahan'           => $namaBahan,
                    'spesifikasi'          => $spesifikasi,
                    'kategori'             => $kategori,
                    'satuan'               => $satuan,
                    'deskripsi'            => "Bahan Praktik $namaBahan - Service Injeksi",
                    'created_at'           => Carbon::now(),
                    'updated_at'           => Carbon::now(),
                ]);
            }
        }
    }
}