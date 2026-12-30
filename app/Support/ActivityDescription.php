<?php

namespace App\Support;

use App\Models\Bahan;
use App\Models\BarangPersediaan;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\PerlengkapanPelatihan;
use App\Models\ProgramPelatihan;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Mengubah aktivitas sistem menjadi kalimat bahasa manusia.
 *
 * Contoh: "Menambahkan paket Las Dasar ke program Pengelasan",
 * "Menghapus kejuruan Teknik Mesin dari Struktur Pelatihan",
 * "Mengimpor bahan masuk dari Excel".
 *
 * Log lama yang formatnya "GET ke bahan" / "POST ke bahan/import"
 * juga diterjemahkan di sini saat ditampilkan, jadi halaman log
 * tidak lagi menampilkan istilah GET/POST/PUT/DELETE.
 */
class ActivityDescription
{
    /**
     * Deskripsi untuk request yang mengubah data.
     * Mengembalikan null kalau request ini tidak perlu dicatat:
     * membuka halaman (GET), atau aksi yang sudah dicatat rinci
     * oleh controller-nya (mis. "Menambah Bahan Masuk: ... sebanyak ...").
     */
    public static function describe(Request $request, ?string $capturedName = null): ?string
    {
        $method = $request->method();
        $path = trim($request->path(), '/');

        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return null;
        }

        if (self::alreadyLoggedByController($method, $path)) {
            return null;
        }

        // --- Masuk / keluar sistem ---
        if ($method === 'POST' && $path === 'login') {
            return 'Masuk ke sistem';
        }
        if ($method === 'POST' && $path === 'logout') {
            return 'Keluar dari sistem';
        }

        // --- Impor Excel ---
        $imports = [
            'bahan/import' => 'Mengimpor data bahan dari Excel',
            'bahan-masuk/import' => 'Mengimpor bahan masuk dari Excel',
            'bahan-masuk/import-confirm' => 'Mengonfirmasi impor bahan masuk dari Excel',
            'bahan-keluar/import' => 'Mengimpor bahan keluar dari Excel',
            'bahan-keluar/import-confirm' => 'Mengonfirmasi impor bahan keluar dari Excel',
            'barang-persediaan/import' => 'Mengimpor barang persediaan dari Excel',
            'perlengkapan-pelatihan/import' => 'Mengimpor perlengkapan pelatihan dari Excel',
        ];
        if (isset($imports[$path])) {
            return $imports[$path];
        }

        // --- Struktur pelatihan: kejuruan, program, paket ---
        if ($method === 'POST' && $path === 'kejuruan') {
            return 'Menambahkan kejuruan ' . self::input($request, 'nama_kejuruan') . ' ke Struktur Pelatihan';
        }
        if (preg_match('#^kejuruan/(\d+)$#', $path, $m)) {
            $name = $method === 'DELETE'
                ? (Kejuruan::onlyTrashed()->find($m[1])?->nama_kejuruan ?? $capturedName)
                : self::input($request, 'nama_kejuruan');
            return $method === 'DELETE'
                ? 'Menghapus kejuruan ' . ($name ?: 'tanpa nama') . ' dari Struktur Pelatihan'
                : 'Mengubah kejuruan ' . ($name ?: 'tanpa nama') . ' di Struktur Pelatihan';
        }
        if ($method === 'POST' && $path === 'program-pelatihan') {
            $kejuruan = Kejuruan::find($request->input('kejuruan_id'))?->nama_kejuruan;
            return 'Menambahkan program pelatihan ' . self::input($request, 'nama_program')
                . ($kejuruan ? ' ke kejuruan ' . $kejuruan : '');
        }
        if (preg_match('#^program-pelatihan/(\d+)$#', $path, $m)) {
            $name = $method === 'DELETE'
                ? (ProgramPelatihan::onlyTrashed()->find($m[1])?->nama_program ?? $capturedName)
                : self::input($request, 'nama_program');
            return $method === 'DELETE'
                ? 'Menghapus program pelatihan ' . ($name ?: 'tanpa nama') . ' dari Struktur Pelatihan'
                : 'Mengubah program pelatihan ' . ($name ?: 'tanpa nama') . ' di Struktur Pelatihan';
        }
        if ($method === 'POST' && $path === 'paket') {
            $program = ProgramPelatihan::find($request->input('program_pelatihan_id'))?->nama_program;
            return 'Menambahkan paket ' . self::input($request, 'nama_paket')
                . ($program ? ' ke program ' . $program : '');
        }
        if (preg_match('#^paket/(\d+)$#', $path, $m)) {
            $name = $method === 'DELETE'
                ? (Paket::onlyTrashed()->find($m[1])?->nama_paket ?? $capturedName)
                : self::input($request, 'nama_paket');
            return $method === 'DELETE'
                ? 'Menghapus paket ' . ($name ?: 'tanpa nama') . ' dari Struktur Pelatihan'
                : 'Mengubah paket ' . ($name ?: 'tanpa nama') . ' di Struktur Pelatihan';
        }

        // --- Permintaan ---
        if ($method === 'POST' && in_array($path, ['permintaan-bahan', 'permintaan-perlengkapan', 'permintaan-persediaan'], true)) {
            return self::describePermintaan($request, $path);
        }
        if (preg_match('#^permintaan-(bahan|perlengkapan|persediaan)/(\d+)/status$#', $path, $m)) {
            $status = self::input($request, 'status');
            return 'Memverifikasi permintaan ' . $m[1] . ($status ? ' menjadi ' . $status : '');
        }
        if (preg_match('#^permintaan-(bahan|persediaan)/batch/status$#', $path, $m)
            || preg_match('#^permintaan-persediaan/batch/[^/]+/status$#', $path)) {
            $status = self::input($request, 'status');
            return 'Memverifikasi permintaan ' . ($m[1] ?? 'persediaan') . ' secara massal'
                . ($status ? ' menjadi ' . $status : '');
        }
        if (str_starts_with($path, 'permintaan-bahan/approve-by-instruktur')) {
            return 'Menyetujui permintaan bahan sebagai instruktur';
        }
        if (preg_match('#^permintaan-(bahan|perlengkapan|persediaan)/(\d+)$#', $path, $m)) {
            return $method === 'DELETE'
                ? 'Menghapus permintaan ' . $m[1]
                : 'Mengubah permintaan ' . $m[1];
        }

        // --- Manajemen user & profil ---
        if ($method === 'POST' && $path === 'user-management') {
            return 'Menambahkan akun pengguna ' . self::input($request, 'name')
                . ' sebagai ' . self::input($request, 'role');
        }
        if (preg_match('#^user-management/(\d+)/(verify|unverify)$#', $path, $m)) {
            $name = User::find($m[1])?->name;
            return ($m[2] === 'verify' ? 'Memverifikasi akun pengguna ' : 'Membatalkan verifikasi akun pengguna ')
                . ($name ?: 'tanpa nama');
        }
        if (preg_match('#^user-management/(\d+)$#', $path)) {
            if ($method === 'DELETE') {
                return 'Menghapus akun pengguna ' . ($capturedName ?: 'tanpa nama');
            }
            return 'Mengubah akun pengguna ' . self::input($request, 'name');
        }
        if ($path === 'profile/password') {
            return 'Mengubah kata sandi sendiri';
        }
        if ($path === 'profile') {
            return 'Mengubah profil sendiri';
        }

        // --- Lainnya ---
        if (preg_match('#^verifikasi-edit/(\d+)/reject$#', $path)) {
            return 'Menolak usulan perubahan data bahan masuk';
        }
        if ($path === 'activity-logs/clear') {
            return 'Menghapus semua log aktivitas';
        }

        if (preg_match('#^bahan-keluar/\d+/jumlah$#', $path)) {
            return 'Mengubah jumlah bahan keluar menjadi ' . self::input($request, 'jumlah');
        }

        // Cadangan umum, tetap bahasa manusia.
        $label = self::labelForPath($path);
        return match ($method) {
            'POST' => 'Menambahkan data di ' . $label,
            'PUT', 'PATCH' => 'Mengubah data di ' . $label,
            'DELETE' => 'Menghapus data di ' . $label,
            default => 'Mengubah data di ' . $label,
        };
    }

    /**
     * Nama yang perlu ditangkap sebelum request dijalankan,
     * karena setelahnya data sudah hilang (hapus akun pengguna).
     */
    public static function captureNameBefore(Request $request): ?string
    {
        if ($request->method() === 'DELETE'
            && preg_match('#^user-management/(\d+)$#', trim($request->path(), '/'), $m)) {
            return User::find($m[1])?->name;
        }

        return null;
    }

    /**
     * Terjemahkan log lama berformat teknis menjadi bahasa manusia.
     * Log yang sudah berbentuk kalimat dikembalikan apa adanya,
     * dengan sedikit perapian istilah.
     */
    public static function humanize(string $activity): string
    {
        $activity = trim($activity);

        // Format lama: "GET ke bahan", "POST ke bahan/import", dst.
        if (preg_match('/^(GET|POST|PUT|PATCH|DELETE) ke (.+)$/', $activity, $m)) {
            return self::humanizeMethodPath($m[1], trim($m[2], '/'));
        }

        // Format perantara: "Menghapus data: DELETE ke bahan/12", dst.
        if (preg_match('/^[^:]+: (GET|POST|PUT|PATCH|DELETE) ke (.+)$/', $activity, $m)) {
            return self::humanizeMethodPath($m[1], trim($m[2], '/'));
        }

        $replacements = [
            'Menghapus Transaksi Bahan Masuk Batch: ' => 'Menghapus record bahan masuk ',
            'Menghapus Transaksi Bahan Keluar Batch: ' => 'Menghapus record bahan keluar ',
            'Menghapus Data Bahan Masuk: ' => 'Menghapus bahan masuk ',
            'Menghapus Data Keluar Bahan: ' => 'Menghapus bahan keluar ',
            'Menghapus Transaksi Persediaan Masuk: ' => 'Menghapus persediaan masuk ',
            'Menghapus Transaksi Persediaan Keluar: ' => 'Menghapus persediaan keluar ',
            'Menghapus Transaksi Perlengkapan Masuk: ' => 'Menghapus perlengkapan masuk ',
            'Menghapus Transaksi Perlengkapan Keluar: ' => 'Menghapus perlengkapan keluar ',
            'Menambah Barang Baru: ' => 'Menambahkan barang ',
            'Menambah Bahan: ' => 'Menambahkan bahan ',
            'Menambah Barang Persediaan: ' => 'Menambahkan barang persediaan ',
            'Menambah Perlengkapan Pelatihan: ' => 'Menambahkan perlengkapan pelatihan ',
            'Menambah Bahan Masuk' => 'Menambahkan bahan masuk',
            'Menambah Barang Persediaan Masuk' => 'Menambahkan barang persediaan masuk',
            'Menambah Perlengkapan Masuk' => 'Menambahkan perlengkapan masuk',
            'Mengupdate ' => 'Mengubah ',
            'Super Admin Mengubah Bahan Masuk ID: ' => 'Mengubah data bahan masuk',
            'Memulihkan data terhapus: ' => 'Memulihkan data terhapus ',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $activity);
    }

    private static function humanizeMethodPath(string $method, string $path): string
    {
        if ($path === 'login') {
            return $method === 'POST' ? 'Masuk ke sistem' : 'Membuka halaman login';
        }
        if ($path === 'logout') {
            return 'Keluar dari sistem';
        }
        if (str_starts_with($path, 'api/')) {
            return 'Memuat data pilihan untuk formulir';
        }

        $label = self::labelForPath($path);

        return match ($method) {
            'GET' => 'Membuka halaman ' . $label,
            'POST' => str_contains($path, 'import')
                ? 'Mengimpor data di ' . $label . ' dari Excel'
                : 'Menambahkan data di ' . $label,
            'PUT', 'PATCH' => 'Mengubah data di ' . $label,
            'DELETE' => 'Menghapus data di ' . $label,
            default => 'Mengubah data di ' . $label,
        };
    }

    /** Nama halaman/menu yang enak dibaca untuk sebuah path. */
    public static function labelForPath(string $path): string
    {
        $path = trim($path, '/');

        $exact = [
            '' => 'Dashboard',
            'home' => 'Dashboard',
            'pegawai/dashboard' => 'Dashboard Pegawai',
            'pegawai/activity' => 'Aktivitas Permintaan',
            'profile' => 'Profil Saya',
            'login' => 'Login',
            'bahan' => 'Data Bahan',
            'bahan/create' => 'Tambah Bahan',
            'bahan/import' => 'Import Bahan',
            'bahan-masuk' => 'Bahan Masuk',
            'bahan-masuk-transaksi' => 'Record Masuk Bahan',
            'bahan-keluar' => 'Bahan Keluar',
            'bahan-keluar-transaksi' => 'Record Keluar Bahan',
            'barang' => 'Data Barang',
            'barang-persediaan' => 'Barang Persediaan',
            'perlengkapan-pelatihan' => 'Perlengkapan Pelatihan',
            'kejuruan' => 'Kejuruan',
            'program-pelatihan' => 'Program Pelatihan',
            'paket' => 'Paket',
            'permintaan-bahan' => 'Permintaan Bahan',
            'permintaan-bahan-verifikasi' => 'Verifikasi Bahan',
            'permintaan-bahan-riwayat' => 'Riwayat Permintaan Bahan',
            'permintaan-perlengkapan' => 'Permintaan Perlengkapan',
            'permintaan-perlengkapan-verifikasi' => 'Verifikasi Perlengkapan',
            'permintaan-persediaan' => 'Permintaan Persediaan',
            'permintaan-persediaan-verifikasi' => 'Verifikasi Persediaan',
            'reports/stock' => 'Laporan Stok',
            'reports/stock/export' => 'Export Laporan Stok',
            'laporan-stok' => 'Laporan Stok',
            'user-management' => 'Manajemen User',
            'activity-logs' => 'Log Aktivitas',
            'verifikasi-edit' => 'Verifikasi Perubahan Bahan Masuk',
            'admin-gudang/log-aktivitas' => 'Log Aktivitas',
            'admin-gudang/data-terhapus' => 'Data Terhapus',
        ];

        if (isset($exact[$path])) {
            return $exact[$path];
        }

        $prefixes = [
            'bahan-masuk-transaksi/' => 'Record Masuk Bahan',
            'bahan-keluar-transaksi/' => 'Record Keluar Bahan',
            'bahan-masuk/' => 'Bahan Masuk',
            'bahan-keluar/' => 'Bahan Keluar',
            'bahan/' => 'Data Bahan',
            'barang-persediaan-transactions/masuk' => 'Persediaan Masuk',
            'barang-persediaan-transactions/keluar' => 'Persediaan Keluar',
            'barang-persediaan/' => 'Barang Persediaan',
            'barang/' => 'Data Barang',
            'perlengkapan-transactions/masuk' => 'Perlengkapan Masuk',
            'perlengkapan-transactions/keluar' => 'Perlengkapan Keluar',
            'perlengkapan-pelatihan/' => 'Perlengkapan Pelatihan',
            'kejuruan/' => 'Kejuruan',
            'program-pelatihan/' => 'Program Pelatihan',
            'paket/' => 'Paket',
            'permintaan-bahan/' => 'Permintaan Bahan',
            'permintaan-perlengkapan/' => 'Permintaan Perlengkapan',
            'permintaan-persediaan/' => 'Permintaan Persediaan',
            'reports/stock/' => 'Laporan Stok',
            'user-management/' => 'Manajemen User',
            'admin-gudang/data-terhapus/' => 'Data Terhapus',
        ];

        foreach ($prefixes as $prefix => $label) {
            if (str_starts_with($path, $prefix)) {
                return $label;
            }
        }

        return ucwords(str_replace(['-', '_', '/'], ' ', $path));
    }

    /**
     * Aksi yang controller-nya sudah mencatat log rinci sendiri,
     * jadi middleware tidak perlu mencatat lagi supaya tidak dobel.
     */
    private static function alreadyLoggedByController(string $method, string $path): bool
    {
        $patterns = [
            // Bahan, barang, persediaan, perlengkapan (master)
            '#^(bahan|barang|barang-persediaan|perlengkapan-pelatihan)$#',
            '#^(bahan|barang|barang-persediaan|perlengkapan-pelatihan)/\d+$#',
            // Bahan masuk/keluar + record + bertahap + ubah jumlah + verifikasi keluar
            '#^bahan-(masuk|keluar)$#',
            '#^bahan-(masuk|keluar)/\d+$#',
            '#^bahan-(masuk|keluar)-transaksi/\d+$#',
            '#^bahan-masuk/bertahap/\d+$#',
            '#^bahan-masuk/\d+/jumlah$#',
            '#^bahan-keluar/\d+/verifikasi$#',
            // Transaksi persediaan & perlengkapan
            '#^barang-persediaan-transactions/(masuk|keluar)(/\d+)?$#',
            '#^perlengkapan-transactions/(masuk|keluar)(/\d+)?$#',
            '#^perlengkapan-transactions/keluar/\d+/verifikasi$#',
            // Verifikasi perubahan bahan masuk (approve), restore data terhapus,
            // hapus semua permintaan bahan
            '#^verifikasi-edit/\d+/approve$#',
            '#^admin-gudang/data-terhapus/[^/]+/\d+/restore$#',
            '#^admin-gudang/data-terhapus/hapus-permanen$#',
            '#^admin-gudang/data-terhapus/[^/]+/\d+/hapus-permanen$#',
            '#^permintaan-bahan/delete-all$#',
            // Konversi ke format master: hanya unduhan yang dicatat,
            // dan itu dicatat rinci oleh controller-nya.
            '#^admin-gudang/konversi-master/(baca-excel|baca-foto|pratinjau|unduh)$#',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    private static function describePermintaan(Request $request, string $path): string
    {
        $jumlah = $request->input('jumlah');
        $satuan = $request->input('satuan');
        $amount = $jumlah ? ' sebanyak ' . $jumlah . ($satuan ? ' ' . $satuan : '') : '';

        return match ($path) {
            'permintaan-bahan' => 'Mengajukan permintaan bahan'
                . self::named(Bahan::find($request->input('bahan_id'))?->nama_bahan) . $amount,
            'permintaan-perlengkapan' => 'Mengajukan permintaan perlengkapan'
                . self::named(PerlengkapanPelatihan::find($request->input('perlengkapan_pelatihan_id'))?->nama_perlengkapan) . $amount,
            default => 'Mengajukan permintaan persediaan'
                . self::named(BarangPersediaan::find($request->input('barang_id'))?->nama_barang) . $amount,
        };
    }

    private static function named(?string $name): string
    {
        return $name ? ': ' . $name : '';
    }

    private static function input(Request $request, string $key): string
    {
        $value = trim((string) $request->input($key, ''));

        return $value !== '' ? $value : 'tanpa nama';
    }
}
