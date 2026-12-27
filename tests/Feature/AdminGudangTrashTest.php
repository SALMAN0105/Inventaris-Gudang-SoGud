<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\TransaksiBahanMasuk;
use App\Models\BarangPersediaan;
use App\Models\BarangPersediaanMasuk;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Support\ActivityDescription;
use Tests\TestCase;

/**
 * Fitur Log Aktivitas + Data Terhapus khusus Admin Gudang.
 * Skema dibuat manual karena database production tidak dibangun
 * dari file migration di repo ini.
 */
class AdminGudangTrashTest extends TestCase
{
    private User $adminGudang;
    private User $adminBiasa;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->adminGudang = $this->makeUser('ADMIN GUDANG', 'admin');
        $this->adminBiasa = $this->makeUser('Admin Biasa', 'admin');
        $this->superAdmin = $this->makeUser('Administrator', 'super_admin');

        // Jalankan migration fitur: menandai akun ADMIN GUDANG dan
        // menambah kolom soft delete ke semua tabel data.
        $migration = require database_path('migrations/2026_12_28_180000_add_admin_gudang_flag_and_soft_deletes.php');
        $migration->up();

        $this->adminGudang->refresh();
        $this->adminBiasa->refresh();
        $this->superAdmin->refresh();
    }

    public function test_migration_only_flags_admin_gudang_account(): void
    {
        $this->assertTrue($this->adminGudang->isAdminGudang());
        $this->assertFalse($this->adminBiasa->isAdminGudang());
        $this->assertFalse($this->superAdmin->isAdminGudang());
        $this->assertTrue(Schema::hasColumn('bahan', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('bahan', 'deleted_by'));
    }

    public function test_only_admin_gudang_can_open_log_and_trash(): void
    {
        $this->actingAs($this->adminGudang)->get('/admin-gudang/log-aktivitas')->assertOk();
        $this->actingAs($this->adminGudang)->get('/admin-gudang/data-terhapus')->assertOk();

        // Admin biasa dan super_admin tidak bisa masuk menu Admin Gudang.
        $this->actingAs($this->adminBiasa)->get('/admin-gudang/log-aktivitas')->assertForbidden();
        $this->actingAs($this->adminBiasa)->get('/admin-gudang/data-terhapus')->assertForbidden();
        $this->actingAs($this->superAdmin)->get('/admin-gudang/data-terhapus')->assertForbidden();
    }

    public function test_deleted_data_can_be_restored_within_30_days(): void
    {
        $bahan = Bahan::create(['nama_bahan' => 'Bahan Uji Restore']);

        $this->actingAs($this->adminBiasa);
        $bahan->delete();

        $this->assertSoftDeleted('bahan', ['id' => $bahan->id]);
        $this->assertSame($this->adminBiasa->id, (int) DB::table('bahan')->where('id', $bahan->id)->value('deleted_by'));

        $this->actingAs($this->adminGudang)
            ->get('/admin-gudang/data-terhapus')
            ->assertOk()
            ->assertSee('Bahan Uji Restore')
            ->assertSee('Admin Biasa');

        $this->actingAs($this->adminGudang)
            ->post("/admin-gudang/data-terhapus/bahan/{$bahan->id}/restore")
            ->assertRedirect();

        $this->assertNotSoftDeleted('bahan', ['id' => $bahan->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminGudang->id,
            'activity' => 'Memulihkan data terhapus: Data Bahan - Bahan Uji Restore',
        ]);
    }

    public function test_expired_data_cannot_be_restored_and_is_purged(): void
    {
        $lama = Bahan::create(['nama_bahan' => 'Bahan Lewat 30 Hari']);
        $baru = Bahan::create(['nama_bahan' => 'Bahan Baru Dihapus']);

        $lama->delete();
        DB::table('bahan')->where('id', $lama->id)
            ->update(['deleted_at' => now()->subDays(31)]);
        $baru->delete();

        $this->actingAs($this->adminGudang)
            ->post("/admin-gudang/data-terhapus/bahan/{$lama->id}/restore")
            ->assertSessionHas('error');

        $this->artisan('trash:purge-expired')->assertSuccessful();

        $this->assertDatabaseMissing('bahan', ['id' => $lama->id]);
        $this->assertSoftDeleted('bahan', ['id' => $baru->id]);
    }

    public function test_restoring_persediaan_masuk_returns_stock(): void
    {
        $barang = BarangPersediaan::create(['nama_barang' => 'Kertas Uji', 'jumlah' => 10]);
        $masuk = BarangPersediaanMasuk::create([
            'barang_id' => $barang->id,
            'nama_barang' => 'Kertas Uji',
            'jumlah' => 5,
        ]);

        // Seperti controller saat menghapus: stok dikurangi dulu.
        $barang->decrement('jumlah', 5);
        $masuk->delete();
        $this->assertSame(5, (int) $barang->fresh()->jumlah);

        $this->actingAs($this->adminGudang)
            ->post("/admin-gudang/data-terhapus/persediaan-masuk/{$masuk->id}/restore")
            ->assertRedirect();

        $this->assertSame(10, (int) $barang->fresh()->jumlah);
        $this->assertNotSoftDeleted('barang_persediaan_masuk', ['id' => $masuk->id]);
    }

    public function test_legacy_activity_log_is_shown_in_human_language(): void
    {
        $this->assertSame('Membuka halaman Data Bahan', ActivityDescription::humanize('GET ke bahan'));
        $this->assertSame('Mengimpor data di Import Bahan dari Excel', ActivityDescription::humanize('POST ke bahan/import'));
        $this->assertSame('Menghapus data di Data Bahan', ActivityDescription::humanize('DELETE ke bahan/12'));
        $this->assertSame('Menghapus data di Bahan Masuk', ActivityDescription::humanize('Menghapus data: DELETE ke bahan-masuk/3'));
        $this->assertSame('Membuka halaman Record Masuk Bahan', ActivityDescription::humanize('Mengakses halaman: GET ke bahan-masuk-transaksi'));
        $this->assertSame('Menghapus record bahan masuk BM-001', ActivityDescription::humanize('Menghapus Transaksi Bahan Masuk Batch: BM-001'));
    }

    public function test_activity_log_uses_human_language_and_skips_page_views(): void
    {
        $before = DB::table('activity_logs')->count();

        // Membuka halaman log tidak dicatat.
        $this->actingAs($this->adminGudang)->get('/admin-gudang/log-aktivitas')->assertOk();
        $this->assertSame($before, DB::table('activity_logs')->count());

        // Menambah kejuruan dicatat sebagai kalimat manusia, bukan POST.
        $this->actingAs($this->adminGudang)->post('/kejuruan', [
            'kode_kejuruan' => 'UJI-LOG',
            'nama_kejuruan' => 'Kejuruan Uji Log',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminGudang->id,
            'activity' => 'Menambahkan kejuruan Kejuruan Uji Log ke Struktur Pelatihan',
        ]);
        $this->assertSame(0, DB::table('activity_logs')->where('activity', 'like', 'POST ke %')->count());
        $this->assertSame(0, DB::table('activity_logs')->where('activity', 'like', 'GET ke %')->count());
    }

    public function test_admin_gudang_can_see_detail_of_deleted_data(): void
    {
        $bahan = Bahan::create([
            'kode_bahan' => 'UJI-DETAIL',
            'nama_bahan' => 'Bahan Uji Detail',
            'satuan' => 'Pcs',
            'jumlah' => 7,
        ]);
        $this->actingAs($this->adminGudang);
        $bahan->delete();

        $this->get('/admin-gudang/data-terhapus/bahan/' . $bahan->id)
            ->assertOk()
            ->assertSee('Detail Data Terhapus')
            ->assertSee('Bahan Uji Detail')
            ->assertSee('UJI-DETAIL')
            ->assertSee('ADMIN GUDANG');

        // Admin biasa tetap tidak boleh melihat detailnya.
        $this->actingAs($this->adminBiasa)
            ->get('/admin-gudang/data-terhapus/bahan/' . $bahan->id)
            ->assertForbidden();
    }

    public function test_deleted_record_detail_shows_its_items(): void
    {
        $record = TransaksiBahanMasuk::create([
            'kode_transaksi' => 'BM-UJI-DETAIL',
            'supplier' => 'Supplier Uji',
            'tanggal_transaksi' => now()->toDateString(),
        ]);
        $item = BahanMasuk::create([
            'transaksi_bahan_id' => $record->id,
            'kode_transaksi' => 'BM-UJI-DETAIL',
            'nama_bahan' => 'Item Uji Detail',
            'jumlah' => 3,
            'satuan' => 'Box',
            'tanggal_masuk' => now()->toDateString(),
        ]);

        $this->actingAs($this->adminGudang);
        $item->delete();
        $record->delete();

        $this->get('/admin-gudang/data-terhapus/transaksi-bahan-masuk/' . $record->id)
            ->assertOk()
            ->assertSee('BM-UJI-DETAIL')
            ->assertSee('Supplier Uji')
            ->assertSee('Isi Record Ini')
            ->assertSee('Item Uji Detail')
            ->assertSee('Ikut terhapus');
    }

    public function test_admin_gudang_can_permanently_delete_checked_trash(): void
    {
        $satu = Bahan::create(['nama_bahan' => 'Sampah Satu']);
        $dua = Bahan::create(['nama_bahan' => 'Sampah Dua']);
        $tetap = Bahan::create(['nama_bahan' => 'Sampah Tetap']);
        $aktif = Bahan::create(['nama_bahan' => 'Bahan Aktif']);

        $this->actingAs($this->adminGudang);
        $satu->delete();
        $dua->delete();
        $tetap->delete();

        // Halaman Data Terhapus punya centang semua + centang per data.
        $this->get('/admin-gudang/data-terhapus')
            ->assertOk()
            ->assertSee('check-all', false)
            ->assertSee('Hapus Permanen Terpilih');

        $this->post('/admin-gudang/data-terhapus/hapus-permanen', [
            'selected' => ['bahan:' . $satu->id, 'bahan:' . $dua->id, 'bahan:' . $aktif->id],
        ])->assertRedirect()->assertSessionHas('success');

        // Yang dicentang hilang permanen, yang tidak dicentang tetap di tong sampah,
        // data aktif tidak ikut terhapus walaupun id-nya dikirim.
        $this->assertDatabaseMissing('bahan', ['id' => $satu->id]);
        $this->assertDatabaseMissing('bahan', ['id' => $dua->id]);
        $this->assertSoftDeleted('bahan', ['id' => $tetap->id]);
        $this->assertDatabaseHas('bahan', ['id' => $aktif->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->adminGudang->id,
            'activity' => 'Menghapus permanen 2 data dari Data Terhapus: Data Bahan "Sampah Satu", Data Bahan "Sampah Dua"',
        ]);

        // Admin biasa tidak boleh menghapus permanen.
        $this->actingAs($this->adminBiasa)
            ->post('/admin-gudang/data-terhapus/hapus-permanen', [
                'selected' => ['bahan:' . $tetap->id],
            ])->assertForbidden();
        $this->assertSoftDeleted('bahan', ['id' => $tetap->id]);
    }

    public function test_permanently_deleting_record_also_cleans_its_trashed_items(): void
    {
        $record = TransaksiBahanMasuk::create([
            'kode_transaksi' => 'BM-UJI-HAPUS',
            'tanggal_transaksi' => now()->toDateString(),
        ]);
        $item = BahanMasuk::create([
            'transaksi_bahan_id' => $record->id,
            'kode_transaksi' => 'BM-UJI-HAPUS',
            'nama_bahan' => 'Item Uji Hapus',
            'jumlah' => 1,
            'satuan' => 'Pcs',
            'tanggal_masuk' => now()->toDateString(),
        ]);

        $this->actingAs($this->adminGudang);
        $item->delete();
        $record->delete();

        $this->post('/admin-gudang/data-terhapus/hapus-permanen', [
            'selected' => ['transaksi-bahan-masuk:' . $record->id],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseMissing('transaksi_bahan_masuk', ['id' => $record->id]);
        $this->assertDatabaseMissing('bahan_masuk', ['id' => $item->id]);
    }

    public function test_trash_and_log_pages_show_ten_rows_per_page(): void
    {
        $this->actingAs($this->adminGudang);
        for ($i = 1; $i <= 11; $i++) {
            Bahan::create(['nama_bahan' => 'Sampah Pagination ' . $i])->delete();
        }

        $response = $this->get('/admin-gudang/data-terhapus')->assertOk();
        $items = $response->viewData('items');
        $this->assertSame(10, $items->perPage());
        $this->assertSame(10, $items->count());
        $this->assertSame(11, $items->total());

        $response = $this->get('/admin-gudang/data-terhapus?page=2')->assertOk();
        $this->assertSame(1, $response->viewData('items')->count());
    }

    public function test_check_all_permanently_deletes_trash_on_every_page(): void
    {
        $this->actingAs($this->adminGudang);
        for ($i = 1; $i <= 12; $i++) {
            Bahan::create(['nama_bahan' => 'Sampah Semua ' . $i])->delete();
        }
        $aktif = Bahan::create(['nama_bahan' => 'Bahan Aktif Semua']);

        // Tanpa mengirim selected sama sekali, select_all menghapus
        // semua 12 data terhapus, bukan hanya 10 di halaman pertama.
        $this->post('/admin-gudang/data-terhapus/hapus-permanen', [
            'select_all' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(0, Bahan::onlyTrashed()->count());
        $this->assertDatabaseHas('bahan', ['id' => $aktif->id, 'deleted_at' => null]);
    }

    public function test_check_all_respects_type_filter(): void
    {
        $this->actingAs($this->adminGudang);
        Bahan::create(['nama_bahan' => 'Sampah Bahan Filter'])->delete();
        \App\Models\Kejuruan::create(['nama_kejuruan' => 'Kejuruan Filter'])->delete();

        $this->post('/admin-gudang/data-terhapus/hapus-permanen', [
            'select_all' => '1',
            'jenis' => 'bahan',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(0, Bahan::onlyTrashed()->count());
        $this->assertSame(1, \App\Models\Kejuruan::onlyTrashed()->count());
    }

    public function test_add_filter_does_not_include_login_activity(): void
    {
        foreach (['POST ke login', 'POST ke logout', 'Masuk ke sistem', 'POST ke bahan', 'Menambah Bahan: Uji Filter'] as $activity) {
            DB::table('activity_logs')->insert([
                'user_id' => $this->adminGudang->id,
                'activity' => $activity,
                'created_at' => now(),
            ]);
        }

        $this->actingAs($this->adminGudang)
            ->get('/admin-gudang/log-aktivitas?jenis=tambah')
            ->assertOk()
            ->assertSee('Menambahkan bahan Uji Filter')
            ->assertDontSee('Masuk ke sistem')
            ->assertDontSee('Keluar dari sistem');

        $this->actingAs($this->adminGudang)
            ->get('/admin-gudang/log-aktivitas?jenis=masuk')
            ->assertOk()
            ->assertSee('Masuk ke sistem')
            ->assertSee('Keluar dari sistem')
            ->assertDontSee('Menambahkan bahan Uji Filter');
    }

    public function test_program_and_paket_filters(): void
    {
        $pariwisata = \App\Models\Kejuruan::create(['nama_kejuruan' => 'Pariwisata Uji']);
        $listrik = \App\Models\Kejuruan::create(['nama_kejuruan' => 'Listrik Uji']);
        $barista = \App\Models\ProgramPelatihan::create([
            'kejuruan_id' => $pariwisata->id,
            'kode_program' => 'PROG-BARISTA-UJI',
            'nama_program' => 'Program Barista Uji',
        ]);
        $ac = \App\Models\ProgramPelatihan::create([
            'kejuruan_id' => $listrik->id,
            'kode_program' => 'PROG-AC-UJI',
            'nama_program' => 'Program AC Uji',
        ]);
        \App\Models\Paket::create([
            'program_pelatihan_id' => $barista->id,
            'kode_paket' => 'PKT-BARISTA-UJI',
            'nama_paket' => 'Paket Barista Uji',
        ]);
        \App\Models\Paket::create([
            'program_pelatihan_id' => $ac->id,
            'kode_paket' => 'PKT-AC-UJI',
            'nama_paket' => 'Paket AC Uji',
        ]);

        // Filter program berdasarkan kejuruan dan nama program.
        $this->actingAs($this->adminGudang)
            ->get('/program-pelatihan?kejuruan_id=' . $pariwisata->id)
            ->assertOk()
            ->assertSee('Program Barista Uji')
            ->assertDontSee('Program AC Uji');
        $this->actingAs($this->adminGudang)
            ->get('/program-pelatihan?cari=AC+Uji')
            ->assertOk()
            ->assertSee('Program AC Uji')
            ->assertDontSee('Program Barista Uji');

        // Filter paket berdasarkan nama paket dan program pelatihan.
        $this->actingAs($this->adminGudang)
            ->get('/paket?cari=Barista+Uji')
            ->assertOk()
            ->assertSee('Paket Barista Uji')
            ->assertDontSee('Paket AC Uji');
        $this->actingAs($this->adminGudang)
            ->get('/paket?program_pelatihan_id=' . $ac->id)
            ->assertOk()
            ->assertSee('Paket AC Uji')
            ->assertDontSee('Paket Barista Uji');
    }

    private function makeUser(string $name, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => str_replace(' ', '.', strtolower($name)) . '@test.local',
            'password' => Hash::make('password-uji'),
            'role' => $role,
            'is_verified' => true,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->nullable();
            $table->string('user_type')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->unsignedBigInteger('kejuruan_id')->nullable();
            $table->unsignedBigInteger('program_pelatihan_id')->nullable();
            $table->string('nip')->nullable();
            $table->string('photo')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken()->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('activity');
            $table->string('url')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('edit_requests', function (Blueprint $table) {
            $table->id();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        $tables = [
            'bahan', 'bahan_masuk', 'bahan_keluar', 'transaksi_bahan_masuk', 'transaksi_bahan_keluar',
            'barangs', 'barang_masuk', 'barang_keluar',
            'barang_persediaans', 'barang_persediaan_masuk', 'barang_persediaan_keluar',
            'perlengkapan_pelatihans', 'perlengkapan_pelatihan_masuk', 'perlengkapan_pelatihan_keluar',
            'kejuruan', 'program_pelatihan', 'paket', 'gudang',
            'permintaan_bahans', 'permintaan_perlengkapan', 'permintaan_persediaan',
        ];

        foreach ($tables as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                foreach ([
                    'nama_bahan', 'nama_barang', 'nama_perlengkapan', 'nama_paket', 'nama_program',
                    'nama_kejuruan', 'nama_gudang', 'kode_bahan', 'kode_barang', 'kode_paket',
                    'kode_program', 'kode_kejuruan', 'kode_gudang', 'kode_transaksi', 'batch_code',
                    'status', 'gambar', 'satuan', 'supplier',
                    'tanggal_masuk', 'tanggal_keluar', 'tanggal_transaksi',
                ] as $column) {
                    $table->string($column)->nullable();
                }
                $table->unsignedBigInteger('transaksi_bahan_id')->nullable();
                $table->unsignedBigInteger('kejuruan_id')->nullable();
                $table->unsignedBigInteger('program_pelatihan_id')->nullable();
                $table->unsignedBigInteger('barang_id')->nullable();
                $table->unsignedBigInteger('perlengkapan_pelatihan_id')->nullable();
                $table->integer('jumlah')->default(0);
                $table->timestamps();
            });
        }
    }
}
