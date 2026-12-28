<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PerlengkapanPelatihanSeeder extends Seeder
{
    public function run()
    {
        // Ambil data dari tabel paket untuk membuat perlengkapan pelatihan
        $paketData = DB::table('paket')->get();
        
        foreach ($paketData as $paket) {
            // Dapatkan program pelatihan dan kejuruan terkait
            $program = DB::table('program_pelatihan')->where('id', $paket->program_pelatihan_id)->first();
            if (!$program) continue;
            
            $kejuruan = DB::table('kejuruan')->where('id', $program->kejuruan_id)->first();
            if (!$kejuruan) continue;
            
            // Buat beberapa perlengkapan pelatihan contoh untuk setiap paket
            $perlengkapanContoh = [
                [
                    'nama_perlengkapan' => 'Seragam Pelatihan ' . $kejuruan->nama_kejuruan,
                    'satuan' => 'Set',
                    'jumlah' => 5,
                    'deskripsi' => 'Seragam pelatihan untuk ' . $kejuruan->nama_kejuruan,
                ],
                [
                    'nama_perlengkapan' => 'Modul Pelatihan ' . $program->nama_program,
                    'satuan' => 'Buku',
                    'jumlah' => 10,
                    'deskripsi' => 'Modul pelatihan untuk program ' . $program->nama_program,
                ],
                [
                    'nama_perlengkapan' => 'Alat Praktek ' . $paket->nama_paket,
                    'satuan' => 'Unit',
                    'jumlah' => 8,
                    'deskripsi' => 'Alat praktek untuk paket ' . $paket->nama_paket,
                ]
            ];
            
            foreach ($perlengkapanContoh as $perlengkapan) {
                // Cek apakah perlengkapan sudah ada
                $existing = DB::table('perlengkapan_pelatihans')
                    ->where('nama_perlengkapan', $perlengkapan['nama_perlengkapan'])
                    ->where('paket_id', $paket->id)
                    ->first();
                
                if (!$existing) {
                    DB::table('perlengkapan_pelatihans')->insert([
                        'nama_perlengkapan' => $perlengkapan['nama_perlengkapan'],
                        'satuan' => $perlengkapan['satuan'],
                        'jumlah' => $perlengkapan['jumlah'],
                        'deskripsi' => $perlengkapan['deskripsi'],
                        'kejuruan_id' => $program->kejuruan_id,
                        'program_pelatihan_id' => $paket->program_pelatihan_id,
                        'paket_id' => $paket->id,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                }
            }
        }
    }
}