<?php

namespace App\Support;

use App\Models\Kejuruan;

/**
 * Struktur pelatihan terdaftar (kejuruan -> program -> paket)
 * untuk dropdown berantai fitur konversi, plus pencocokan otomatis
 * nama kejuruan/program dari kop surat jalan ke nama terdaftar.
 *
 * Kop penyedia sering beda ejaan dari struktur resmi, mis.
 * "TATA KECANTIKAN" vs "Kecantikan", "PROSESING" vs "Processing",
 * "KEJ. PARIWISATA" vs "Pariwisata", "DAILY MAKEUP 1" vs
 * "Flawlesh Make Up Look". Pencocokan menormalisasi huruf,
 * tanda baca, awalan, dan nomor paket di akhir, lalu menilai
 * kemiripan kata; hanya kecocokan terbaik yang unik dan cukup
 * kuat yang dipilih otomatis, sisanya diserahkan ke user.
 */
class KonversiStruktur
{
    /** @return array<int, array{nama:string, programs:array<int, array{nama:string, pakets:array<int, array{kode:string, nama:string}>}>}> */
    public static function struktur(): array
    {
        return Kejuruan::with(['programPelatihan' => fn ($q) => $q->orderBy('nama_program'), 'programPelatihan.paket' => fn ($q) => $q->orderBy('kode_paket')])
            ->orderBy('nama_kejuruan')
            ->get()
            ->map(fn ($kejuruan) => [
                'nama' => $kejuruan->nama_kejuruan,
                'programs' => $kejuruan->programPelatihan->map(fn ($program) => [
                    'nama' => $program->nama_program,
                    'pakets' => $program->paket->map(fn ($paket) => [
                        'kode' => $paket->kode_paket,
                        'nama' => $paket->nama_paket ?? '',
                    ])->values()->all(),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Cocokkan kop satu sheet ke struktur terdaftar.
     *
     * @return array{kejuruan:?string, program:?string}
     *         nama terdaftar yang terpilih otomatis, null bila
     *         tidak ada kecocokan yang cukup yakin.
     */
    public static function cocokkanKop(?string $kopKejuruan, ?string $kopProgram, array $struktur): array
    {
        $kejuruan = self::terbaik($kopKejuruan, array_column($struktur, 'nama'));

        // Program dicari dulu di dalam kejuruan hasil cocok kop.
        $program = null;
        $kejuruanProgram = null;
        if ($kejuruan !== null) {
            $daftar = collect($struktur)->firstWhere('nama', $kejuruan)['programs'] ?? [];
            $program = self::terbaik($kopProgram, array_column($daftar, 'nama'));
            $kejuruanProgram = $program !== null ? $kejuruan : null;
        }

        // Bila di kejuruan kop tidak ketemu, cari ke semua program.
        // Program penyedia kadang terdaftar di bawah kejuruan lain
        // (mis. kop "GARMEN APPAREL" tetapi program menjahitnya
        // terdaftar di "Fashion Technology"); yang dipakai adalah
        // rantai terdaftar program itu supaya import selaras.
        if ($program === null && filled($kopProgram)) {
            $semua = [];
            foreach ($struktur as $k) {
                foreach ($k['programs'] as $p) {
                    $semua[] = ['kejuruan' => $k['nama'], 'program' => $p['nama']];
                }
            }
            $cocok = self::terbaik($kopProgram, array_column($semua, 'program'));
            if ($cocok !== null) {
                $program = $cocok;
                $kejuruanProgram = collect($semua)->firstWhere('program', $cocok)['kejuruan'];
            }
        }

        return [
            'kejuruan' => $kejuruanProgram ?? $kejuruan,
            'program' => $program,
        ];
    }

    /** Rantai kejuruan -> program -> kode paket benar-benar ada? */
    public static function rantaiValid(string $kejuruan, string $program, string $kodePaket, array $struktur): bool
    {
        foreach ($struktur as $k) {
            if ($k['nama'] !== $kejuruan) {
                continue;
            }
            foreach ($k['programs'] as $p) {
                if ($p['nama'] !== $program) {
                    continue;
                }
                return collect($p['pakets'])->contains('kode', $kodePaket);
            }
        }

        return false;
    }

    /** Nama terdaftar terbaik untuk satu nama kop, atau null. */
    private static function terbaik(?string $kop, array $kandidat): ?string
    {
        if (! filled($kop) || $kandidat === []) {
            return null;
        }

        $skor = [];
        foreach ($kandidat as $nama) {
            $skor[$nama] = self::kemiripan($kop, $nama);
        }
        arsort($skor);

        $nama = array_keys($skor);
        $terbaik = $skor[$nama[0]];
        $kedua = isset($nama[1]) ? $skor[$nama[1]] : 0.0;

        // Harus cukup kuat dan unik, supaya tidak salah pilih.
        if ($terbaik < 0.5 || ($terbaik - $kedua) < 0.05) {
            return null;
        }

        return $nama[0];
    }

    /** Skor kemiripan 0..1 antara nama kop dan nama terdaftar. */
    private static function kemiripan(string $kop, string $terdaftar): float
    {
        $a = self::normalisasi($kop);
        $b = self::normalisasi($terdaftar);
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 1.0;
        }

        // Satu nama memuat nama lainnya, mis. "tata kecantikan"
        // memuat "kecantikan".
        if (str_contains($a, $b) || str_contains($b, $a)) {
            return 0.92;
        }

        $kataA = array_unique(explode(' ', $a));
        $kataB = array_unique(explode(' ', $b));
        $sama = count(array_intersect($kataA, $kataB));
        $skorKata = $sama / min(count($kataA), count($kataB));

        // Kemiripan ejaan untuk nama satu-dua kata yang salah ketik,
        // mis. "prosesing" vs "processing".
        $rapatA = str_replace(' ', '', $a);
        $rapatB = str_replace(' ', '', $b);
        $jarak = levenshtein($rapatA, $rapatB);
        $skorEjaan = 1 - ($jarak / max(strlen($rapatA), strlen($rapatB)));

        return max($skorKata, $skorEjaan >= 0.8 ? $skorEjaan : 0.0);
    }

    private static function normalisasi(string $nama): string
    {
        $nama = mb_strtolower(trim($nama));
        $nama = str_replace(['makeup', 'make-up'], 'make up', $nama);
        $nama = preg_replace('/[^a-z0-9 ]+/', ' ', $nama);
        $nama = preg_replace('/\s+/', ' ', trim($nama));

        // Buang awalan kop seperti "kej", "kejuruan", "program".
        $nama = preg_replace('/^(kej|kejuruan|program pelatihan|program)\s+/', '', $nama);
        // Buang nomor paket/kelas di akhir, mis. "daily makeup 1".
        $nama = preg_replace('/\s+\d+$/', '', $nama);
        // Buang kata generik yang muncul di banyak nama program dan
        // bisa menyesatkan, mis. kop "PELATIHAN TEKNIK DASAR DAN
        // LANJUTAN MENJAHIT..." jangan sampai cocok ke program lain
        // hanya karena sama-sama mengandung "pelatihan dasar".
        $kata = array_diff(explode(' ', $nama), ['pelatihan', 'program', 'teknik', 'dasar', 'lanjutan', 'dan']);
        $nama = implode(' ', $kata);

        return trim($nama);
    }
}
