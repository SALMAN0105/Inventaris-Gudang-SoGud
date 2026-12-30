<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminGudangKonversiController;
use App\Http\Controllers\AdminGudangStokController;
use App\Http\Controllers\AdminGudangTrashController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\BahanKeluarController;
use App\Http\Controllers\BahanMasukController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangPersediaanController;
use App\Http\Controllers\BarangPersediaanTransactionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\KejuruanController;
use App\Http\Controllers\LaporanStokController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\PegawaiDashboardController;
use App\Http\Controllers\PerlengkapanPelatihanController;
use App\Http\Controllers\PerlengkapanPelatihanTransactionController;
use App\Http\Controllers\PermintaanBahanController;
use App\Http\Controllers\PermintaanController;
use App\Http\Controllers\PermintaanPerlengkapanController;
use App\Http\Controllers\PermintaanPersediaanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramPelatihanController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\TrainingStructureController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isInstruktur() || $user->role == 'pegawai_biasa') {
            return redirect()->route('pegawai.dashboard');
        }

        return redirect()->route('home');
    }

    return redirect('/login');
});

Auth::routes();

// ================== PUBLIC / GUEST ==================
Route::get('pegawai/register', [RegisterController::class, 'showPegawaiRegistrationForm'])->name('pegawai.register');
Route::post('pegawai/register', [RegisterController::class, 'registerPegawai'])->name('pegawai.register.submit');
Route::get('registration/success', [RegisterController::class, 'showRegistrationSuccess'])->name('registration.success');

Route::get('/images/{path}', [ImageController::class, 'show'])->where('path', '.*')->name('image.show');
Route::get('/storage/barang_persediaan_transaksi_keluar/{filename}', function ($filename) {
    $path = storage_path('app/public/barang_persediaan_transaksi_keluar/'.$filename);
    if (! file_exists($path)) {
        abort(404);
    }

    return response()->file($path, ['Content-Type' => mime_content_type($path)]);
})->name('storage.barang-persediaan-keluar');

// ================== AUTHENTICATED ROUTES ==================
Route::middleware('auth')->group(function () {

    // --- 1. AKSES SEMUA ROLE (super_admin, admin, instruktur) ---
    Route::middleware('role:super_admin,admin,instruktur,pegawai_biasa')->group(function () {
        Route::get('/home', [HomeController::class, 'index'])->name('home')->middleware('log.activity');

        Route::get('/pegawai/dashboard', [PegawaiDashboardController::class, 'index'])->name('pegawai.dashboard');
        Route::get('/pegawai/activity', [PermintaanController::class, 'activity'])->name('pegawai.activity');

        Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update-password');

        // Permintaan Umum
        Route::resource('permintaan-bahan', PermintaanBahanController::class);
        Route::resource('permintaan-perlengkapan', PermintaanPerlengkapanController::class);
        Route::resource('permintaan-persediaan', PermintaanPersediaanController::class);
        Route::get('/permintaan-bahan-riwayat', [PermintaanBahanController::class, 'riwayat'])->name('permintaan-bahan.riwayat');

        // Export Permintaan
        Route::get('/permintaan-bahan/export-surat/{id}', [PermintaanBahanController::class, 'exportSuratDocx'])->name('permintaan-bahan.export-surat');
        Route::get('/permintaan-bahan/export-bukti/{id}', [PermintaanBahanController::class, 'exportBuktiDocx'])->name('permintaan-bahan.export-bukti');
        Route::get('/permintaan-bahan/{id}/docx', [PermintaanBahanController::class, 'exportSuratDocx'])->name('permintaan-bahan.docx');
        Route::get('/permintaan-bahan/{id}/export-pdf', [PermintaanBahanController::class, 'exportPdf'])->name('permintaan-bahan.export-pdf');
        Route::get('/permintaan-perlengkapan/docx/{ids}', [PermintaanPerlengkapanController::class, 'exportRequestDocx'])->name('permintaan-perlengkapan.docx');
        Route::get('/permintaan-persediaan/{id}/export-single', [PermintaanPersediaanController::class, 'exportSingle'])->name('permintaan-persediaan.export.single');
        Route::get('/permintaan-persediaan/export-single/{id}', [PermintaanPersediaanController::class, 'exportSingle'])->name('permintaan-persediaan.export-single');

        // API Dropdown
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('program-pelatihan-by-kejuruan/{kejuruanId}', [PerlengkapanPelatihanTransactionController::class, 'getProgramByKejuruan'])->name('program-pelatihan-by-kejuruan');
            Route::get('paket-by-program/{programId}', [PerlengkapanPelatihanTransactionController::class, 'getPaketByProgram'])->name('paket-by-program');
            Route::get('perlengkapan-filtered', [PerlengkapanPelatihanTransactionController::class, 'getPerlengkapanFiltered'])->name('perlengkapan-filtered');
            Route::get('perlengkapan-by-paket/{paket_id}', [TrainingStructureController::class, 'getPerlengkapanByPaket'])->name('perlengkapan-by-paket');
            Route::get('bahan-by-gudang/{gudang_id}', [BahanController::class, 'getByGudang'])->name('bahan-by-gudang');
            Route::get('bahan', [BahanController::class, 'getAllBahan'])->name('bahan');
            Route::get('bahan-by-filters', [BahanController::class, 'getBahanByFilters'])->name('bahan-by-filters');
            Route::get('bahan/{id}/stock', [BahanController::class, 'getStockForBahanAndPaket'])->name('bahan.stock');
        });
        Route::get('api/program-pelatihan-by-kejuruan/{id}', [PerlengkapanPelatihanController::class, 'getProgramByKejuruan']);
        Route::get('api/paket-by-program/{id}', [PerlengkapanPelatihanController::class, 'getPaketByProgram']);
    });

    // --- 2. AKSES INSTRUKTUR & SUPER ADMIN (Approval Instruktur) ---
    Route::middleware('role:instruktur,super_admin,pegawai_biasa')->group(function () {
        Route::patch('/permintaan-bahan/approve-by-instruktur/{instruktur}', [PermintaanBahanController::class, 'approveByInstruktur'])->name('permintaan-bahan.approve-by-instruktur');
        Route::get('/permintaan-bahan/request/instruktur/{instruktur}/docx', [PermintaanBahanController::class, 'exportRequestDocxByInstruktur'])->name('permintaan-bahan.request-by-instruktur.docx');
    });

    // --- 3. AKSES ADMIN & SUPER ADMIN (Operasional, Verifikasi, Master Data) ---
    Route::middleware('role:admin,super_admin')->group(function () {

        // Verifikasi Status
        Route::patch('/permintaan-bahan/{permintaanBahan}/status', [PermintaanBahanController::class, 'updateStatus'])->name('permintaan-bahan.update-status');
        Route::get('/permintaan-bahan-verifikasi', [PermintaanBahanController::class, 'verifikasi'])->name('permintaan-bahan.verifikasi');
        Route::patch('/permintaan-bahan/batch/status', [PermintaanBahanController::class, 'updateBatchStatus'])->name('permintaan-bahan.update-batch-status');
        Route::delete('/permintaan-bahan/delete-all', [PermintaanBahanController::class, 'deleteAll'])->name('permintaan-bahan.delete-all');
        Route::get('/permintaan-bahan/actions/delete-all', [PermintaanBahanController::class, 'deleteAll'])->name('permintaan-bahan.delete-all.get');

        Route::patch('/permintaan-perlengkapan/{permintaan}/status', [PermintaanPerlengkapanController::class, 'updateStatus'])->name('permintaan-perlengkapan.update-status');
        Route::get('/permintaan-perlengkapan-verifikasi', [PermintaanPerlengkapanController::class, 'verifikasi'])->name('permintaan-perlengkapan.verifikasi');

        Route::patch('/permintaan-persediaan/{permintaan}/status', [PermintaanPersediaanController::class, 'updateStatus'])->name('permintaan-persediaan.update-status');
        Route::get('/permintaan-persediaan-verifikasi', [PermintaanPersediaanController::class, 'verifikasi'])->name('permintaan-persediaan.verifikasi');
        Route::patch('/permintaan-persediaan/batch/{batch}/status', [PermintaanPersediaanController::class, 'updateBatchStatus'])->name('permintaan-persediaan.update-batch-status');
        Route::get('/permintaan-persediaan/batch/{batch}/docx', [PermintaanPersediaanController::class, 'exportBatchRequestDocx'])->name('permintaan-persediaan.batch.docx');

        // Master Data
        Route::resource('barang', BarangController::class);
        Route::resource('bahan', BahanController::class);
        Route::resource('kejuruan', KejuruanController::class);
        Route::resource('program-pelatihan', ProgramPelatihanController::class);
        Route::resource('paket', PaketController::class);
        Route::resource('perlengkapan-pelatihan', PerlengkapanPelatihanController::class);
        Route::resource('barang-persediaan', BarangPersediaanController::class);

        Route::post('barang-persediaan/import', [BarangPersediaanController::class, 'import'])->name('barang-persediaan.import');
        Route::post('/perlengkapan-pelatihan/import', [PerlengkapanPelatihanController::class, 'import'])->name('perlengkapan-pelatihan.import');
        Route::post('/bahan/import', [BahanController::class, 'import'])->name('bahan.import');

        // Transaksi Bahan
        Route::get('/bahan-masuk-transaksi', [BahanMasukController::class, 'transaksiIndex'])->name('bahan-masuk.transaksi.index');
        Route::get('/bahan-masuk-transaksi/{id}', [BahanMasukController::class, 'show'])->name('bahan-masuk.transaksi.show');
        Route::delete('/bahan-masuk-transaksi/{id}', [BahanMasukController::class, 'transaksiDestroy'])->name('bahan-masuk.transaksi.destroy');
        Route::get('/bahan-masuk/bertahap/{id}', [BahanMasukController::class, 'bertahap'])->name('bahan-masuk.bertahap');
        Route::post('/bahan-masuk/bertahap/{id}', [BahanMasukController::class, 'storeBertahap'])->name('bahan-masuk.bertahap.store');
        Route::post('/bahan-masuk/import', [BahanMasukController::class, 'import'])->name('bahan-masuk.import');
        Route::post('/bahan-masuk/import-confirm', [BahanMasukController::class, 'importConfirm'])->name('bahan-masuk.import.confirm');
        Route::put('/bahan-masuk/{id}/jumlah', [BahanMasukController::class, 'updateJumlah'])->name('bahan-masuk.update-jumlah');
        Route::resource('bahan-masuk', BahanMasukController::class);
        Route::get('bahan-masuk/{id}/pdf', [BahanMasukController::class, 'exportPdf'])->name('bahan-masuk.pdf');
        Route::get('/bahan-masuk/export-word/{id}', [BahanMasukController::class, 'exportWord'])->name('bahan-masuk.word');
        Route::get('bahan-masuk/{id}/docx', [BahanMasukController::class, 'exportDocx'])->name('bahan-masuk.docx');
        Route::get('/bahan-keluar-transaksi', [BahanKeluarController::class, 'transaksiIndex'])->name('bahan-keluar.transaksi.index');
        Route::get('/bahan-keluar-transaksi/{id}', [BahanKeluarController::class, 'show'])->name('bahan-keluar.transaksi.show');
        Route::delete('/bahan-keluar-transaksi/{id}', [BahanKeluarController::class, 'transaksiDestroy'])->name('bahan-keluar.transaksi.destroy');
        Route::post('bahan-keluar/import', [BahanKeluarController::class, 'import'])->name('bahan-keluar.import');
        Route::post('bahan-keluar/import-confirm', [BahanKeluarController::class, 'importConfirm'])->name('bahan-keluar.import.confirm');
        Route::put('/bahan-keluar/{id}/jumlah', [BahanKeluarController::class, 'updateJumlah'])->name('bahan-keluar.update-jumlah');
        Route::get('bahan-keluar/verifikasi', [BahanKeluarController::class, 'verifikasiIndex'])->name('bahan-keluar.verifikasi.index');
        Route::patch('bahan-keluar/{bahanKeluar}/verifikasi', [BahanKeluarController::class, 'updateStatus'])->name('bahan-keluar.verifikasi.update');
        Route::resource('bahan-keluar', BahanKeluarController::class);
        Route::get('bahan-keluar/{id}/docx', [BahanKeluarController::class, 'exportDocx'])->name('bahan-keluar.docx');
        Route::get('bahan-keluar/{id}/pdf', [BahanKeluarController::class, 'exportPdf'])->name('bahan-keluar.pdf');

        // Laporan
        Route::get('laporan-stok', [LaporanStokController::class, 'index'])->name('laporan-stok.index');
        Route::get('/reports/stock/export', [App\Http\Controllers\StockReportController::class, 'exportExcel'])->name('reports.stock.export');

        Route::prefix('reports')->group(function () {
            Route::prefix('stock')->group(function () {
                Route::get('/', [StockReportController::class, 'index'])->name('reports.stock.index');
                Route::get('/{type}', [StockReportController::class, 'show'])->name('reports.stock.show');
            });
        });

        // Transaksi Perlengkapan
        Route::prefix('perlengkapan-transactions')->name('perlengkapan-transactions.')->group(function () {
            Route::prefix('masuk')->name('masuk.')->group(function () {
                Route::get('/', [PerlengkapanPelatihanTransactionController::class, 'indexMasuk'])->name('index');
                Route::get('/create', [PerlengkapanPelatihanTransactionController::class, 'createMasuk'])->name('create');
                Route::post('/', [PerlengkapanPelatihanTransactionController::class, 'storeMasuk'])->name('store');
                Route::get('/{id}/edit', [PerlengkapanPelatihanTransactionController::class, 'editMasuk'])->name('edit');
                Route::put('/{id}', [PerlengkapanPelatihanTransactionController::class, 'updateMasuk'])->name('update');
                Route::delete('/{id}', [PerlengkapanPelatihanTransactionController::class, 'destroyMasuk'])->name('destroy');
            });
            Route::prefix('keluar')->name('keluar.')->group(function () {
                Route::get('/', [PerlengkapanPelatihanTransactionController::class, 'indexKeluar'])->name('index');
                Route::get('/create', [PerlengkapanPelatihanTransactionController::class, 'createKeluar'])->name('create');
                Route::post('/', [PerlengkapanPelatihanTransactionController::class, 'storeKeluar'])->name('store');
                Route::get('/{id}/edit', [PerlengkapanPelatihanTransactionController::class, 'editKeluar'])->name('edit');
                Route::put('/{id}', [PerlengkapanPelatihanTransactionController::class, 'updateKeluar'])->name('update');
                Route::delete('/{id}', [PerlengkapanPelatihanTransactionController::class, 'destroyKeluar'])->name('destroy');
                Route::get('/{id}/docx', [PerlengkapanPelatihanTransactionController::class, 'exportDocx'])->name('docx');
                Route::get('/verifikasi', [PerlengkapanPelatihanTransactionController::class, 'verifikasiIndex'])->name('verifikasi.index');
                Route::patch('/{id}/verifikasi', [PerlengkapanPelatihanTransactionController::class, 'updateVerifikasiStatus'])->name('verifikasi.update');
            });
        });

        // Transaksi Persediaan
        Route::prefix('barang-persediaan-transactions')->name('barang-persediaan-transactions.')->group(function () {
            Route::prefix('masuk')->name('masuk.')->group(function () {
                Route::get('/', [BarangPersediaanTransactionController::class, 'indexMasuk'])->name('index');
                Route::get('/create', [BarangPersediaanTransactionController::class, 'createMasuk'])->name('create');
                Route::post('/', [BarangPersediaanTransactionController::class, 'storeMasuk'])->name('store');
                Route::get('/{id}/edit', [BarangPersediaanTransactionController::class, 'editMasuk'])->name('edit');
                Route::put('/{id}', [BarangPersediaanTransactionController::class, 'updateMasuk'])->name('update');
                Route::delete('/{id}', [BarangPersediaanTransactionController::class, 'destroyMasuk'])->name('destroy');
            });
            Route::prefix('keluar')->name('keluar.')->group(function () {
                Route::get('/', [BarangPersediaanTransactionController::class, 'indexKeluar'])->name('index');
                Route::get('/create', [BarangPersediaanTransactionController::class, 'createKeluar'])->name('create');
                Route::post('/', [BarangPersediaanTransactionController::class, 'storeKeluar'])->name('store');
                Route::get('/{id}/edit', [BarangPersediaanTransactionController::class, 'editKeluar'])->name('edit');
                Route::put('/{id}', [BarangPersediaanTransactionController::class, 'updateKeluar'])->name('update');
                Route::delete('/{id}', [BarangPersediaanTransactionController::class, 'destroyKeluar'])->name('destroy');
                Route::get('/{id}/docx', [BarangPersediaanTransactionController::class, 'exportDocx'])->name('docx');
            });
        });
    });

    // --- 4. AKSES KHUSUS ADMIN GUDANG (bukan admin biasa) ---
    // Log aktivitas (siapa menambah/menghapus, IP, nama akun, tanggal/jam)
    // dan Data Terhapus yang bisa dipulihkan maksimal 30 hari.
    Route::middleware('admin.gudang')->group(function () {
        Route::get('/admin-gudang/log-aktivitas', [ActivityLogController::class, 'adminGudang'])->name('admin-gudang.activity-logs');
        Route::get('/admin-gudang/data-terhapus', [AdminGudangTrashController::class, 'index'])->name('admin-gudang.trash.index');
        Route::post('/admin-gudang/data-terhapus/hapus-permanen', [AdminGudangTrashController::class, 'bulkForceDelete'])->name('admin-gudang.trash.bulk-force-delete');
        Route::get('/admin-gudang/data-terhapus/{type}/{id}', [AdminGudangTrashController::class, 'show'])->name('admin-gudang.trash.show');
        Route::post('/admin-gudang/data-terhapus/{type}/{id}/hapus-permanen', [AdminGudangTrashController::class, 'forceDelete'])->name('admin-gudang.trash.force-delete');
        Route::post('/admin-gudang/data-terhapus/{type}/{id}/restore', [AdminGudangTrashController::class, 'restore'])->name('admin-gudang.trash.restore');

        // Konversi Excel/foto surat jalan ke format master siap impor.
        Route::get('/admin-gudang/konversi-master', [AdminGudangKonversiController::class, 'index'])->name('admin-gudang.konversi.index');
        Route::post('/admin-gudang/konversi-master/baca-excel', [AdminGudangKonversiController::class, 'bacaExcel'])->name('admin-gudang.konversi.baca-excel');
        Route::post('/admin-gudang/konversi-master/baca-foto', [AdminGudangKonversiController::class, 'bacaFoto'])->name('admin-gudang.konversi.baca-foto');
        Route::get('/admin-gudang/konversi-master/pilih-sheet', [AdminGudangKonversiController::class, 'pilihSheet'])->name('admin-gudang.konversi.pilih-sheet');
        Route::post('/admin-gudang/konversi-master/pratinjau', [AdminGudangKonversiController::class, 'pratinjau'])->name('admin-gudang.konversi.pratinjau');
        Route::post('/admin-gudang/konversi-master/unduh', [AdminGudangKonversiController::class, 'unduh'])->name('admin-gudang.konversi.unduh');

        // Peringatan stok habis/minus (panel dashboard, daftar lengkap via tombol).
        Route::get('/admin-gudang/peringatan-stok', [AdminGudangStokController::class, 'peringatan'])->name('admin-gudang.peringatan-stok.index');
    });

    // --- 5. AKSES KHUSUS SUPER ADMIN ---
    Route::middleware(['role:super_admin', 'log.activity'])->group(function () {
        Route::resource('user-management', UserManagementController::class);
        Route::patch('/user-management/{id}/verify', [UserManagementController::class, 'verify'])->name('user-management.verify');
        Route::patch('/user-management/{id}/unverify', [UserManagementController::class, 'unverify'])->name('user-management.unverify');
        Route::get('/activity-logs', [App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity.logs');
        Route::delete('/activity-logs/clear', [App\Http\Controllers\ActivityLogController::class, 'destroy'])->name('activity.logs.clear');
        Route::get('/verifikasi-edit', [App\Http\Controllers\EditRequestController::class, 'index'])->name('edit-requests.index');
        Route::patch('/verifikasi-edit/{id}/approve', [App\Http\Controllers\EditRequestController::class, 'approve'])->name('edit-requests.approve');
        Route::patch('/verifikasi-edit/{id}/reject', [App\Http\Controllers\EditRequestController::class, 'reject'])->name('edit-requests.reject');
    });

});
