<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Format tujuan konversi, disamakan persis dengan header yang
 * diterima import class yang sudah ada:
 * BahanImport, BahanMasukImport, BahanKeluarImport,
 * BarangPersediaanImport.
 */
class MasterFormatConverter
{
    public const KATEGORI_PERSEDIAAN = [
        'Alat Tulis Kantor',
        'Komputer Supply',
        'Alat Kebersihan',
        'Bahan Kebersihan',
        'Pemeliharaan Jaringan Listrik',
        'Pemeliharaan Air',
        'Perlengkapan Lainnya',
    ];

    public static function formats(): array
    {
        return [
            'bahan' => [
                'label' => 'Import Data Bahan (master bahan)',
                'file' => 'master-bahan',
                'headers' => ['kejuruan', 'program_pelatihan', 'kode_paket', 'nama_bahan', 'spesifikasi', 'satuan', 'deskripsi', 'jumlah'],
            ],
            'bahan_masuk' => [
                'label' => 'Import Data Bahan Masuk',
                'file' => 'master-bahan-masuk',
                'headers' => ['kejuruan', 'program_pelatihan', 'kode_paket', 'nama_bahan', 'spesifikasi', 'jumlah', 'satuan'],
            ],
            'bahan_keluar' => [
                'label' => 'Import Data Bahan Keluar',
                'file' => 'master-bahan-keluar',
                // spesifikasi ikut supaya import mencocokkan bahan yang tepat.
                'headers' => ['kejuruan', 'program_pelatihan', 'kode_paket', 'nama_bahan', 'spesifikasi', 'jumlah'],
            ],
            'persediaan' => [
                'label' => 'Import Data Barang Persediaan',
                'file' => 'master-barang-persediaan',
                'headers' => ['nama_barang', 'kode_barang', 'kategori', 'satuan', 'lokasi', 'spesifikasi'],
            ],
        ];
    }

    /**
     * Satu baris hasil untuk satu item, sesuai format tujuan.
     * $meta: kejuruan, program, kode_paket, deskripsi, kategori,
     * lokasi, kode_barang (per sheet). $item: nama, spesifikasi,
     * jumlah, satuan.
     */
    public static function row(string $format, array $meta, array $item): array
    {
        return match ($format) {
            'bahan' => [
                $meta['kejuruan'] ?? '',
                $meta['program'] ?? '',
                $meta['kode_paket'] ?? '',
                $item['nama'] ?? '',
                $item['spesifikasi'] ?? '',
                $item['satuan'] ?? '',
                $meta['deskripsi'] ?? '',
                0,
            ],
            'bahan_masuk' => [
                $meta['kejuruan'] ?? '',
                $meta['program'] ?? '',
                $meta['kode_paket'] ?? '',
                $item['nama'] ?? '',
                $item['spesifikasi'] ?? '',
                $item['jumlah'] ?? 0,
                $item['satuan'] ?? '',
            ],
            'bahan_keluar' => [
                $meta['kejuruan'] ?? '',
                $meta['program'] ?? '',
                $meta['kode_paket'] ?? '',
                $item['nama'] ?? '',
                $item['spesifikasi'] ?? '',
                $item['jumlah'] ?? 0,
            ],
            'persediaan' => [
                $item['nama'] ?? '',
                $meta['kode_barang'] ?? '',
                $meta['kategori'] ?? 'Perlengkapan Lainnya',
                $item['satuan'] ?? '',
                $meta['lokasi'] ?? 'Gudang',
                $item['spesifikasi'] ?? '',
            ],
            default => [],
        };
    }

    /**
     * Tulis file .xlsx hasil konversi ke $path.
     * $groups: daftar ['meta' => [...], 'items' => [...]] yang
     * digabung dalam satu sheet data.
     *
     * @return int jumlah baris data
     */
    public static function writeXlsx(string $format, array $groups, string $path): int
    {
        $definition = self::formats()[$format];

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');

        foreach ($definition['headers'] as $col => $header) {
            $sheet->setCellValueExplicit([$col + 1, 1], $header, DataType::TYPE_STRING);
            $sheet->getStyle([$col + 1, 1])->getFont()->setBold(true);
        }

        $rowNumber = 1;
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $rowNumber++;
                $values = self::row($format, $group['meta'], $item);
                foreach ($values as $col => $value) {
                    if (is_int($value) || is_float($value)) {
                        $sheet->setCellValue([$col + 1, $rowNumber], $value);
                    } else {
                        // Teks eksplisit: spesifikasi "568" dan kode
                        // tidak boleh berubah jadi angka.
                        $sheet->setCellValueExplicit([$col + 1, $rowNumber], (string) $value, DataType::TYPE_STRING);
                    }
                }
            }
        }

        foreach ($definition['headers'] as $col => $header) {
            $sheet->getColumnDimensionByColumn($col + 1)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $rowNumber - 1;
    }
}
