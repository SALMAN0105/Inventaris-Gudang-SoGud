<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PelatihanSeeder extends Seeder
{
    public function run()
    {
        // DATA LENGKAP
        $rawData = [
            ['Otomotif', 'Service Sepeda Motor Injeksi', 'Kerja Sama'],
            ['Bisnis Dan Manajemen', 'Pengelolah Administrasi Perkantoran', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Computer Operator Assistant', 'PBK'],
            ['Welding', 'Plate Welder SMAW 3G0UP/PF', 'PBK'],
            ['Processing', 'Pembuatan Roti Dan Kue', 'PBK'],
            ['Kecantikan', 'Merias Wajah Dan Menata Rambut', 'PBK'],
            ['Bangunan', 'Juru Ukur (Surveyor) Jenjang 2', 'PBK'],
            ['Bangunan', 'Juru Gambar Pekerjaan Jalan Dan Jembatan', 'PBK'],
            ['Otomotif', 'Service Sepeda Motor Injeksi', 'PBK'],
            ['Pariwisata', 'Barista Cafe', 'PBK'],
            ['Fashion Technology', 'Asisten Pembuat Pakaian', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Junior Desain Grafis', 'PBK'],
            ['Garmen Apparel', 'Operator Garmen (Generic)', 'Kerja Sama'],
            ['Bisnis Dan Manajemen', 'Pelayanan Pelanggan', 'PBK'],
            ['Welding', 'Plate Welder SMAW 3G0UP/PF', 'PBK'],
            ['Kecantikan', 'Merias Wajah', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Pembuatan Konten Visual Untuk Medsos', 'PBL'],
            ['Listrik', 'Pemasangan Sistem Integrasi Bangunan Cerdas', 'PBL'],
            ['Teknologi Informasi Dan Komunikasi', 'Pengoperasian Tools Generative AI Untuk Konten Digital Dan Bismin', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 1', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 2', 'PBL'],
            ['Elektronika', 'Automatic Irrigation System 1', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 3', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 4', 'PBL'],
            ['Elektronika', 'Automatic Irrigation System 2', 'PBL'],
            ['Teknologi Informasi Dan Komunikasi', 'Pengoperasian Tools Generative AI Untuk Konten Digital Dan Bisnis', 'PBL'],
            ['Teknologi Informasi Dan Komunikasi', 'Pembuatan Konten Visual Untuk Medsos 2', 'PBL'],
            ['Welding', 'Perakitan Komponen Fabrikasi', 'PBK'],
            ['Processing', 'Pembuatan Roti Dan Kue 2', 'PBK'],
            ['Kecantikan', 'Merias Wajah Dan Menata Rambut', 'PBK'],
            ['Bangunan', 'Juru Ukur (Surveyor) Jenjang 3', 'PBK'],
            ['Fashion Technology', 'Asisten Pembuat Pakaian 2', 'PBK'],
            ['Pertambangan', 'Operator Track Excavator', 'PBK'],
            ['Pariwisata', 'Barista Cafe 2', 'PBK'],
            ['Otomotif', 'Service Sepeda Motor Sistem Injeksi', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Computer Operator Assistant 2', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Practical Office Advance 1', 'PBK'],
            ['Welding', 'Perakitan Komponen Fabrikasi 2', 'PBK'],
            ['Kecantikan', 'Merias Wajah 2', 'PBK'],
            ['Bangunan', 'Juru Ukur (Surveyor) Jenjang 3', 'PBK'],
            ['Pertambangan', 'Operator Track Excavator 2', 'PBK'],
            ['Pariwisata', 'Barista Cafe 3', 'PBK'],
            ['Elektronika', 'Teknisi Telepon Seluler Perangkat Keras', 'PBK'],
            ['Welding', 'Perakitan Komponen Fabrikasi Paket 3', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Practical Office Advance 2', 'PBK'],
            ['Fashion Technology', 'Asisten Pembuat Pakaian 3', 'PBK'],
            ['Kecantikan', 'Merias Wajah 2', 'PBK'],
            ['Processing', 'Pembuatan Roti Dan Kue 3', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Practical Office Advance 3', 'PBK'],
            ['Teknologi Informasi Dan Komunikasi', 'Computer Operator Assistant 3', 'PBK'],
            ['Processing', 'Pembuatan Roti Dan Kue 4', 'PBK'],
            ['Welding', 'Perakitan Komponen Fabrikasi 4', 'PBK'],
            ['Pariwisata', 'Barista Cafe 4', 'PBK'],
            ['Pertambangan', 'Operator Track Excavator 3', 'PBK'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 5', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 6', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 7', 'PBL'],
            ['Bisnis Dan Manajemen', 'Digital Office Administration Berbasis Google Workspace 8', 'PBL'],
            ['Listrik', 'Pemasangan Sistem Integrasi Bangunan Cerdas', 'PBL'],
            ['Teknologi Informasi Dan Komunikasi', 'Pengoperasian Tools Generative AI Untuk Konten Digital Dan Bisnis', 'PBL'],
            ['Teknologi Informasi Dan Komunikasi', 'Pembuatan Konten Visual Untuk Medsos', 'PBL'],
            ['Teknologi Informasi Dan Komunikasi', 'Practical Office Advance 4', 'PBK'],
            ['Kecantikan', 'Merias Wajah 4', 'PBK'],
            ['Pariwisata', 'Housekeeping', 'PBK'],
            ['Welding', 'Perakitan Komponen Fabrikasi 5', 'PBK'],
            ['Bangunan', 'Juru Ukur (Surveyor) Jenjang 3', 'PBK'],
            ['Otomotif', 'Service Sepeda Motor Sistem Injeksi 3', 'PBK'],
            ['Processing', 'Pembuatan Jajanan Pasar', 'TMT'],
            ['Pariwisata', 'Pembuatan Minuman Kopi Untuk Cafe', 'TMT'],
            ['Kecantikan', 'Flawlesh Make Up Look', 'TMT'],
            ['Processing', 'Pembuatan Jajanan Pasar', 'TMT'],
            ['Pariwisata', 'Pembuatan Minuman Kopi Untuk Cafe 2', 'TMT'],
            ['Teknologi Informasi Dan Komunikasi', 'Microsoft Office Untuk Perkantoran', 'TMT'],
            ['Processing', 'Pembudidayaan Sayuran Hidroponik', 'TMT'],
            ['Processing', 'Pengolahan Makanan Bergizi Gratis 1', 'TMT'],
            ['Processing', 'Pengolahan Makanan Bergizi Gratis 2', 'TMT'],
            ['Processing', 'Penjamah Makanan 1', 'TMT'],
            ['Processing', 'Penjamah Makanan 2', 'TMT'],
            ['Processing', 'Penjamah Makanan 3', 'TMT'],
            ['Processing', 'Penjamah Makanan 4', 'TMT'],
            ['Fashion Technology', 'Menjahit Pakaian Pemula', 'TMT'],
            ['Welding', 'Perakitan Produk Fabrikasi', 'TMT'],
        ];

        foreach ($rawData as $index => $row) {
            $namaKejuruan = $row[0];
            $namaPaketRaw = $row[1];
            $tipe = isset($row[2]) ? $row[2] : 'PBK';

            // 1. KEJURUAN
            $kodeKejuruan = strtoupper(substr($namaKejuruan, 0, 3));
            $existingKejuruan = DB::table('kejuruan')->where('nama_kejuruan', $namaKejuruan)->first();
            
            if ($existingKejuruan) {
                $kejuruanId = $existingKejuruan->id;
            } else {
                $kejuruanId = DB::table('kejuruan')->insertGetId([
                    'kode_kejuruan' => $kodeKejuruan . rand(10, 99),
                    'nama_kejuruan' => $namaKejuruan,
                    'deskripsi'     => 'Kejuruan ' . $namaKejuruan,
                    'created_at'    => Carbon::now(),
                    'updated_at'    => Carbon::now(),
                ]);
            }

            // 2. PROGRAM PELATIHAN
            $namaProgram = preg_replace('/\s+\d+$/', '', $namaPaketRaw);
            $namaProgram = preg_replace('/\s+Paket\s+\d+$/i', '', $namaProgram);
            $namaProgram = trim($namaProgram);
            
            // Generate Kode Program (Pake microtime biar unik)
            $kodeProgram = 'PROG-' . strtoupper(substr(str_replace(' ', '', $namaProgram), 0, 3)) . rand(100, 999);

            $existingProgram = DB::table('program_pelatihan')
                                ->where('nama_program', $namaProgram)
                                ->where('kejuruan_id', $kejuruanId)
                                ->first();

            if ($existingProgram) {
                $programId = $existingProgram->id;
            } else {
                $programId = DB::table('program_pelatihan')->insertGetId([
                    'kejuruan_id'   => $kejuruanId,
                    'kode_program'  => $kodeProgram,
                    'nama_program'  => $namaProgram,
                    'deskripsi'     => 'Program Pelatihan ' . $namaProgram,
                    'created_at'    => Carbon::now(),
                    'updated_at'    => Carbon::now(),
                ]);
            }

            // 3. PAKET (DIPERBAIKI DISINI)
            // Menggunakan $index agar urut (PKT-0001, PKT-0002, dst)
            // Dijamin tidak akan duplicate/kembar
            $kodePaket = 'PKT-' . str_pad($index + 1, 4, '0', STR_PAD_LEFT);
            
            DB::table('paket')->insert([
                'program_pelatihan_id' => $programId,
                'kode_paket'    => $kodePaket,
                'nama_paket'    => $namaPaketRaw,
                'deskripsi'     => "Jenis: $tipe",
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ]);
        }
    }
}