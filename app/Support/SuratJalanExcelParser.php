<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Membaca file Excel invoice / surat jalan dari penyedia.
 *
 * Setiap sheet lampiran biasanya berisi kop (KEJURUAN / PROGRAM /
 * TAHUN / LOKASI, posisi dan ejaannya bervariasi) lalu tabel
 * NO | NAMA BAHAN | SPESIFIKASI | VOLUME | SATUAN | CEKLIS | KET.
 * Sheet rekap/invoice tidak punya tabel bahan dan ditandai begitu.
 */
class SuratJalanExcelParser
{
    /**
     * @return array<int, array{nama_sheet:string, kejuruan:?string, program:?string,
     *     ada_tabel:bool, items:array<int, array{nama:string, spesifikasi:string, jumlah:float|int, satuan:string}>}>
     */
    public function parse(string $path): array
    {
        // Jalur cepat untuk .xlsx: baca XML di dalam file langsung.
        // File penyedia sering penuh styling, baris kosong terformat
        // sampai ratusan, dan external link yang membuat pembacaan
        // penuh PhpSpreadsheet sangat lambat; kita hanya butuh nilai.
        $xlsx = $this->parseXlsxXml($path);
        if ($xlsx !== null) {
            return $xlsx;
        }

        // Cadangan untuk .xls lama.
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $hasil = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $rows = $sheet->toArray(null, false, false, false);
            $hasil[] = $this->parseSheet(trim($sheet->getTitle()), $rows);
        }

        $spreadsheet->disconnectWorksheets();

        return $hasil;
    }

    /** Baca .xlsx dari XML-nya; null kalau bukan xlsx yang valid. */
    private function parseXlsxXml(string $path): ?array
    {
        if (! class_exists(\ZipArchive::class)) {
            return null;
        }

        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return null;
        }

        try {
            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($workbookXml === false || $relsXml === false) {
                return null;
            }

            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $shared = simplexml_load_string($sharedXml);
                foreach ($shared->si as $si) {
                    $teks = '';
                    foreach ($si->xpath('.//*[local-name()="t"]') as $t) {
                        $teks .= (string) $t;
                    }
                    $sharedStrings[] = $teks;
                }
            }

            $targets = [];
            $rels = simplexml_load_string($relsXml);
            foreach ($rels->Relationship as $rel) {
                $targets[(string) $rel['Id']] = (string) $rel['Target'];
            }

            $workbook = simplexml_load_string($workbookXml);
            $workbook->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $workbook->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

            $hasil = [];
            foreach ($workbook->xpath('//m:sheets/m:sheet') as $sheetNode) {
                $namaSheet = trim((string) $sheetNode['name']);
                $relId = (string) $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $target = $targets[$relId] ?? null;
                if ($target === null) {
                    continue;
                }
                $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.ltrim($target, '/');
                $sheetXml = $zip->getFromName($sheetPath);
                if ($sheetXml === false) {
                    continue;
                }

                $hasil[] = $this->parseSheet($namaSheet, $this->rowsFromSheetXml($sheetXml, $sharedStrings));
            }

            return $hasil === [] ? null : $hasil;
        } finally {
            $zip->close();
        }
    }

    private function rowsFromSheetXml(string $sheetXml, array $sharedStrings): array
    {
        $sheet = simplexml_load_string($sheetXml);
        $sheet->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $rows = [];
        foreach ($sheet->xpath('//m:sheetData/m:row') as $rowNode) {
            $rowIndex = max(0, ((int) $rowNode['r']) - 1);
            $cells = [];
            $maxCol = -1;

            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                if (! preg_match('/^([A-Z]+)/', $ref, $m)) {
                    continue;
                }
                $col = 0;
                foreach (str_split($m[1]) as $huruf) {
                    $col = $col * 26 + (ord($huruf) - 64);
                }
                $col--;
                if ($col > 40) {
                    continue;
                }

                $type = (string) $cell['t'];
                if ($type === 'inlineStr') {
                    $nilai = '';
                    foreach ($cell->xpath('.//*[local-name()="t"]') as $t) {
                        $nilai .= (string) $t;
                    }
                } elseif (! isset($cell->v)) {
                    continue;
                } elseif ($type === 's') {
                    $nilai = $sharedStrings[(int) $cell->v] ?? '';
                } elseif ($type === 'str' || $type === 'e') {
                    $nilai = (string) $cell->v;
                } else {
                    $nilai = is_numeric((string) $cell->v) ? (string) $cell->v + 0 : (string) $cell->v;
                }

                $cells[$col] = $nilai;
                $maxCol = max($maxCol, $col);
            }

            if ($maxCol < 0) {
                continue;
            }
            $row = array_fill(0, $maxCol + 1, null);
            foreach ($cells as $col => $nilai) {
                $row[$col] = $nilai;
            }
            $rows[$rowIndex] = $row;
        }

        if ($rows === []) {
            return [];
        }
        ksort($rows);
        $dense = [];
        for ($i = 0; $i <= max(array_keys($rows)); $i++) {
            $dense[] = $rows[$i] ?? [];
        }

        return $dense;
    }

    private function parseSheet(string $namaSheet, array $rows): array
    {
        $headerIndex = null;
        $kolom = [];

        foreach (array_slice($rows, 0, 20, true) as $i => $row) {
            $map = $this->mapHeader($row);
            if ($map !== null) {
                $headerIndex = $i;
                $kolom = $map;
                break;
            }
        }

        [$kejuruan, $program] = $this->parseKop($rows, $headerIndex ?? min(20, count($rows)));

        if ($headerIndex === null) {
            return [
                'nama_sheet' => $namaSheet,
                'kejuruan' => $kejuruan,
                'program' => $program,
                'ada_tabel' => false,
                'items' => [],
            ];
        }

        $items = [];
        for ($i = $headerIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $nama = $this->teks($row[$kolom['nama']] ?? null);

            if ($nama === '' || $this->barisPenutup($nama)) {
                continue;
            }

            $items[] = [
                'nama' => $nama,
                'spesifikasi' => isset($kolom['spesifikasi']) ? $this->teks($row[$kolom['spesifikasi']] ?? null) : '',
                'jumlah' => isset($kolom['jumlah']) ? $this->angka($row[$kolom['jumlah']] ?? null) : 0,
                'satuan' => isset($kolom['satuan']) ? $this->teks($row[$kolom['satuan']] ?? null) : '',
            ];
        }

        return [
            'nama_sheet' => $namaSheet,
            'kejuruan' => $kejuruan,
            'program' => $program,
            'ada_tabel' => true,
            'items' => $items,
        ];
    }

    /** Petakan kolom dari baris header, atau null kalau bukan header tabel bahan. */
    private function mapHeader(array $row): ?array
    {
        $kolom = [];

        foreach ($row as $idx => $cell) {
            $label = strtoupper(trim((string) $cell));
            $label = preg_replace('/\s+/', ' ', $label);

            if (in_array($label, ['NAMA BAHAN', 'NAMA BARANG', 'NAMA BAHAN/BARANG', 'BAHAN', 'BARANG'], true)) {
                $kolom['nama'] = $idx;
            } elseif (in_array($label, ['SPESIFIKASI', 'SPESIFIKASI BAHAN', 'SPESIFIKASI BARANG', 'SPEK'], true)) {
                $kolom['spesifikasi'] = $idx;
            } elseif (in_array($label, ['VOLUME', 'JUMLAH', 'QTY', 'QUANTITY', 'BANYAKNYA'], true)) {
                $kolom['jumlah'] = $idx;
            } elseif ($label === 'SATUAN') {
                $kolom['satuan'] = $idx;
            }
        }

        return isset($kolom['nama']) ? $kolom : null;
    }

    /** Cari KEJURUAN/KEJURAN dan PROGRAM di kop sebelum tabel. */
    private function parseKop(array $rows, int $batas): array
    {
        $kejuruan = null;
        $program = null;

        for ($i = 0; $i < $batas && $i < count($rows); $i++) {
            foreach ($rows[$i] as $idx => $cell) {
                $label = strtoupper(trim((string) $cell));
                $label = rtrim($label, ':');

                $isKejuruan = in_array($label, ['KEJURUAN', 'KEJURAN', 'NAMA KEJURUAN'], true);
                $isProgram = in_array($label, ['PROGRAM', 'PROGRAM PELATIHAN', 'NAMA PROGRAM'], true);

                if (! $isKejuruan && ! $isProgram) {
                    continue;
                }

                // Nilai biasanya di sel kanan label, kadang diawali ': '.
                $nilai = null;
                for ($j = $idx + 1; $j < count($rows[$i]); $j++) {
                    $calon = trim(ltrim(trim((string) $rows[$i][$j]), ':'));
                    if ($calon !== '') {
                        $nilai = $calon;
                        break;
                    }
                }

                if ($isKejuruan && $kejuruan === null) {
                    $kejuruan = $nilai;
                }
                if ($isProgram && $program === null) {
                    $program = $nilai;
                }
            }
        }

        return [$kejuruan, $program];
    }

    /** Baris total / tanda tangan / penutup setelah data. */
    private function barisPenutup(string $nama): bool
    {
        $upper = strtoupper($nama);

        foreach (['TOTAL', 'SUBTOTAL', 'GRAND TOTAL', 'MENGETAHUI', 'HORMAT KAMI', 'TANDA TANGAN', 'DISETUJUI', 'DITERIMA OLEH', 'DISERAHKAN'] as $kata) {
            if (str_starts_with($upper, $kata)) {
                return true;
            }
        }

        // Nama bahan tidak mungkin murni angka.
        return is_numeric(str_replace([',', '.'], '', $nama));
    }

    /** Sel jadi teks bersih; angka murni seperti 568 tetap teks "568". */
    private function teks(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        return trim((string) $value);
    }

    /** VOLUME bisa 10, "1,5", "1.000", atau "10 pcs". */
    private function angka(mixed $value): float|int
    {
        if (is_int($value) || is_float($value)) {
            return $this->rapikanAngka((float) $value);
        }

        $teks = trim((string) $value);
        if ($teks === '') {
            return 0;
        }
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $teks)) {
            $teks = str_replace('.', '', $teks);
        }
        $teks = str_replace(',', '.', $teks);

        if (preg_match('/-?\d+(\.\d+)?/', $teks, $m)) {
            return $this->rapikanAngka((float) $m[0]);
        }

        return 0;
    }

    private function rapikanAngka(float $value): float|int
    {
        return floor($value) === $value ? (int) $value : $value;
    }
}
