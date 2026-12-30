<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Peringatan stok habis/minus dan stok tidak boleh minus khusus
 * Admin Gudang. Panel peringatan hanya di dashboard; tidak ada
 * menu sidebar Peringatan Stok dan tidak ada notifikasi permintaan. Skema dibuat manual karena
 * database production tidak dibangun dari migration di repo ini.
 * Semua data berlabel TEST dan hidup di sqlite in-memory.
 */
class StokHabisMinusTest extends TestCase
{
    private User $adminGudang;
    private User $adminBiasa;
    private User $superAdmin;
    private int $kejuruanId;
    private int $programId;
    private int $paketId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->kejuruanId = DB::table('kejuruan')->insertGetId(['nama_kejuruan' => 'TEST Kejuruan', 'created_at' => now(), 'updated_at' => now()]);
        $this->programId = DB::table('program_pelatihan')->insertGetId(['kejuruan_id' => $this->kejuruanId, 'nama_program' => 'TEST Program', 'created_at' => now(), 'updated_at' => now()]);
        $this->paketId = DB::table('paket')->insertGetId(['program_pelatihan_id' => $this->programId, 'kode_paket' => 'TEST-PKT', 'nama_paket' => 'TEST Paket', 'created_at' => now(), 'updated_at' => now()]);

        $this->adminGudang = $this->makeUser('ADMIN GUDANG', 'admin', true);
        $this->adminBiasa = $this->makeUser('Admin Biasa', 'admin', false);
        $this->superAdmin = $this->makeUser('Administrator', 'super_admin', false);
    }

    public function test_keluar_melebihi_stok_ditolak_bahan_dan_persediaan(): void
    {
        $bahanId = $this->buatBahan('TEST Bahan Keluar', masuk: 5);
        $permintaanId = DB::table('permintaan_bahans')->insertGetId([
            'bahan_id' => $bahanId, 'jumlah' => 9, 'satuan' => 'Pcs', 'status' => 'menunggu',
            'instruktur' => 'TEST Instruktur', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Persetujuan permintaan bahan melebihi stok ditolak, status tetap menunggu.
        $this->actingAs($this->adminGudang)
            ->patch("/permintaan-bahan/{$permintaanId}/status", ['status' => 'disetujui'])
            ->assertSessionHas('error', fn ($e) => str_contains($e, 'Stok tidak mencukupi')
                && str_contains($e, 'Stok tersedia: 5') && str_contains($e, 'jumlah diminta: 9'));
        $this->assertSame('menunggu', DB::table('permintaan_bahans')->where('id', $permintaanId)->value('status'));
        $this->assertSame(0, DB::table('bahan_keluar')->count());

        // Transaksi keluar persediaan melebihi stok ditolak, stok tidak berubah.
        $barangId = DB::table('barang_persediaans')->insertGetId([
            'nama_barang' => 'TEST Sabun', 'jumlah' => 3, 'satuan' => 'Botol',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post('/barang-persediaan-transactions/keluar', [
            'barangs' => [['barang_id' => $barangId, 'jumlah' => 4]],
            'tanggal_keluar' => now()->toDateString(), 'instruktur' => 'TEST',
        ])->assertSessionHasErrors('error');
        $this->assertSame(3, (int) DB::table('barang_persediaans')->where('id', $barangId)->value('jumlah'));
        $this->assertSame(0, DB::table('barang_persediaan_keluar')->count());
    }

    public function test_persetujuan_permintaan_perlengkapan_melebihi_stok_ditolak(): void
    {
        $perlengkapanId = DB::table('perlengkapan_pelatihans')->insertGetId([
            'nama_perlengkapan' => 'TEST Gunting', 'jumlah' => 2, 'satuan' => 'Pcs',
            'kejuruan_id' => $this->kejuruanId, 'program_pelatihan_id' => $this->programId, 'paket_id' => $this->paketId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $permintaanId = DB::table('permintaan_perlengkapan')->insertGetId([
            'perlengkapan_pelatihan_id' => $perlengkapanId, 'jumlah' => 5, 'satuan' => 'Pcs',
            'status' => 'menunggu', 'instruktur' => 'TEST Instruktur',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->adminGudang)
            ->patch("/permintaan-perlengkapan/{$permintaanId}/status", ['status' => 'disetujui'])
            ->assertSessionHas('error', fn ($e) => str_contains($e, 'Stok tersedia: 2'));
        $this->assertSame('menunggu', DB::table('permintaan_perlengkapan')->where('id', $permintaanId)->value('status'));
        $this->assertSame(2, (int) DB::table('perlengkapan_pelatihans')->where('id', $perlengkapanId)->value('jumlah'));
    }

    public function test_hapus_record_masuk_yang_membuat_minus_ditolak(): void
    {
        $bahanId = $this->buatBahan('TEST Bahan Record', masuk: 10, keluar: 8);
        $transaksiId = DB::table('transaksi_bahan_masuk')->insertGetId([
            'kode_transaksi' => 'TEST-RM-1', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('bahan_masuk')->where('bahan_id', $bahanId)
            ->update(['transaksi_bahan_id' => $transaksiId]);

        $this->actingAs($this->adminGudang)
            ->delete("/bahan-masuk-transaksi/{$transaksiId}")
            ->assertSessionHas('error', fn ($e) => str_contains($e, 'menjadi minus'));
        $this->assertSame(1, DB::table('bahan_masuk')->whereNull('deleted_at')->count());
        $this->assertSame(1, DB::table('transaksi_bahan_masuk')->whereNull('deleted_at')->count());
    }

    public function test_peringatan_stok_hanya_habis_dan_minus(): void
    {
        // Stok kecil yang masih positif itu normal (instruktur biasa
        // pesan sedikit-sedikit), jadi tidak boleh muncul.
        $this->buatBahan('TEST Bahan Kecil', masuk: 2);
        $this->buatBahan('TEST Bahan Habis', masuk: 0);
        $this->buatBahan('TEST Bahan Minus', masuk: 2, keluar: 5);
        $this->buatBahan('TEST Bahan Aman', masuk: 50);
        DB::table('barang_persediaans')->insert([
            'nama_barang' => 'TEST Tisu Habis', 'jumlah' => 0, 'satuan' => 'Pack',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('barang_persediaans')->insert([
            'nama_barang' => 'TEST Sabun Kecil', 'jumlah' => 2, 'satuan' => 'Botol',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->adminGudang)->get('/admin-gudang/peringatan-stok')
            ->assertOk()
            ->assertSee('TEST Bahan Habis')
            ->assertSee('TEST Bahan Minus')->assertSee('TEST Tisu Habis')
            ->assertDontSee('TEST Bahan Kecil')->assertDontSee('TEST Sabun Kecil')
            ->assertDontSee('TEST Bahan Aman')
            // Tidak ada kategori/isian menipis maupun ambang batas.
            ->assertDontSee('Menipis')->assertDontSee('Ubah Ambang');

        // Filter jenis + status.
        $this->get('/admin-gudang/peringatan-stok?jenis=persediaan&status=habis')
            ->assertOk()->assertSee('TEST Tisu Habis')->assertDontSee('TEST Bahan Habis');

        // Route ambang batas sudah dihapus.
        $this->post('/admin-gudang/peringatan-stok/ambang', ['ambang' => 2])->assertNotFound();

        // Role lain tidak boleh membuka halaman Admin Gudang ini.
        $this->actingAs($this->adminBiasa)->get('/admin-gudang/peringatan-stok')->assertForbidden();
        $this->actingAs($this->superAdmin)->get('/admin-gudang/peringatan-stok')->assertForbidden();
    }

    public function test_panel_dashboard_tanpa_menu_sidebar_dan_tanpa_notifikasi(): void
    {
        $this->buatBahan('TEST Bahan Panel', masuk: 0);
        $this->buatBahan('TEST Bahan Panel Kecil', masuk: 2);

        // Panel peringatan tampil di dashboard Admin Gudang dengan
        // tombol Lihat Semua ke daftar lengkap.
        $this->actingAs($this->adminGudang)->get('/home')
            ->assertOk()
            ->assertSee('Peringatan Stok')
            ->assertSee('Lihat Semua')
            ->assertSee('TEST Bahan Panel')
            ->assertSee('Minus: 0')->assertSee('Habis: 1')
            ->assertDontSee('Menipis')
            // Tidak ada menu Notifikasi Permintaan di sidebar.
            ->assertDontSee('Notifikasi Permintaan')
            ->assertDontSee('notifikasi-permintaan');

        // Halaman daftar lengkap tetap bisa dibuka Admin Gudang,
        // dan sidebar di sana juga tidak memuat kedua menu itu.
        $this->get('/admin-gudang/peringatan-stok')
            ->assertOk()
            ->assertDontSee('Notifikasi Permintaan')
            ->assertDontSee('notifikasi-permintaan');

        // Sidebar tidak memuat menu Peringatan Stok maupun Notifikasi.
        $sidebar = file_get_contents(resource_path('views/components/sidebar.blade.php'));
        $this->assertStringNotContainsString('Peringatan Stok', $sidebar);
        $this->assertStringNotContainsString('Notifikasi Permintaan', $sidebar);

        // Route notifikasi permintaan sudah dihapus seluruhnya.
        $this->get('/admin-gudang/notifikasi-permintaan')->assertNotFound();
        $this->actingAs($this->adminBiasa)->get('/admin-gudang/notifikasi-permintaan')->assertNotFound();
    }

    private function buatBahan(string $nama, int $masuk, int $keluar = 0): int
    {
        $bahanId = DB::table('bahan')->insertGetId([
            'nama_bahan' => $nama, 'satuan' => 'Pcs',
            'kejuruan_id' => $this->kejuruanId, 'program_pelatihan_id' => $this->programId,
            'paket_id' => $this->paketId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($masuk > 0) {
            DB::table('bahan_masuk')->insert([
                'bahan_id' => $bahanId, 'paket_id' => $this->paketId, 'kejuruan_id' => $this->kejuruanId,
                'nama_bahan' => $nama, 'jumlah' => $masuk, 'satuan' => 'Pcs',
                'tanggal_masuk' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if ($keluar > 0) {
            DB::table('bahan_keluar')->insert([
                'bahan_id' => $bahanId, 'paket_id' => $this->paketId, 'kejuruan_id' => $this->kejuruanId,
                'nama_bahan' => $nama, 'jumlah' => $keluar, 'satuan' => 'Pcs',
                'tanggal_keluar' => now()->toDateString(), 'status' => 'disetujui',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $bahanId;
    }

    private function makeUser(string $name, string $role, bool $isAdminGudang): User
    {
        return User::create([
            'name' => $name,
            'email' => str_replace(' ', '.', strtolower($name)) . '@test.local',
            'password' => Hash::make('password-uji'),
            'role' => $role,
            'is_verified' => true,
            'is_admin_gudang' => $isAdminGudang,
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
            $table->boolean('is_admin_gudang')->default(false);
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
            $table->text('activity');
            $table->string('url')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('kejuruan', function (Blueprint $table) {
            $table->id(); $table->string('nama_kejuruan');
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('program_pelatihan', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('kejuruan_id')->nullable();
            $table->string('nama_program');
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('paket', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('program_pelatihan_id')->nullable();
            $table->string('kode_paket')->nullable(); $table->string('nama_paket')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('gudang', function (Blueprint $table) {
            $table->id(); $table->string('nama_gudang')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('bahan', function (Blueprint $table) {
            $table->id(); $table->string('nama_bahan'); $table->string('satuan')->nullable();
            $table->string('spesifikasi')->nullable(); $table->string('kode_bahan')->nullable();
            $table->unsignedBigInteger('gudang_id')->nullable();
            $table->unsignedBigInteger('kejuruan_id')->nullable();
            $table->unsignedBigInteger('program_pelatihan_id')->nullable();
            $table->unsignedBigInteger('paket_id')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        foreach (['bahan_masuk', 'bahan_keluar'] as $nama) {
            Schema::create($nama, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bahan_id')->nullable();
                $table->unsignedBigInteger('paket_id')->nullable();
                $table->unsignedBigInteger('kejuruan_id')->nullable();
                $table->unsignedBigInteger('gudang_id')->nullable();
                $table->unsignedBigInteger('transaksi_bahan_id')->nullable();
                $table->string('kode_transaksi')->nullable();
                $table->string('nama_bahan')->nullable();
                $table->integer('jumlah')->default(0);
                $table->integer('sisa_peralihan')->nullable();
                $table->string('satuan')->nullable();
                $table->date('tanggal_masuk')->nullable();
                $table->date('tanggal_keluar')->nullable();
                $table->string('status')->nullable();
                $table->string('instruktur')->nullable();
                $table->string('supplier')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('gambar')->nullable();
                $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('barangs', function (Blueprint $table) {
            $table->id(); $table->string('nama_barang')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        foreach (['transaksi_bahan_masuk', 'transaksi_bahan_keluar'] as $nama) {
            Schema::create($nama, function (Blueprint $table) {
                $table->id(); $table->string('kode_transaksi')->nullable();
                $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('perlengkapan_pelatihans', function (Blueprint $table) {
            $table->id(); $table->string('nama_perlengkapan');
            $table->integer('jumlah')->default(0); $table->string('satuan')->nullable();
            $table->unsignedBigInteger('kejuruan_id')->nullable();
            $table->unsignedBigInteger('program_pelatihan_id')->nullable();
            $table->unsignedBigInteger('paket_id')->nullable();
            $table->unsignedBigInteger('gudang_id')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('barang_persediaans', function (Blueprint $table) {
            $table->id(); $table->string('nama_barang');
            $table->integer('jumlah')->default(0); $table->string('satuan')->nullable();
            $table->string('kategori')->nullable(); $table->string('lokasi')->nullable();
            $table->unsignedBigInteger('kejuruan_id')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        foreach (['perlengkapan_pelatihan_masuk', 'perlengkapan_pelatihan_keluar',
                  'barang_persediaan_masuk', 'barang_persediaan_keluar'] as $nama) {
            Schema::create($nama, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('perlengkapan_pelatihan_id')->nullable();
                $table->unsignedBigInteger('barang_id')->nullable();
                $table->unsignedBigInteger('kejuruan_id')->nullable();
                $table->unsignedBigInteger('gudang_id')->nullable();
                $table->string('nama_perlengkapan')->nullable();
                $table->string('nama_barang')->nullable();
                $table->integer('jumlah')->default(0);
                $table->string('satuan')->nullable();
                $table->string('status')->nullable();
                $table->string('instruktur')->nullable();
                $table->text('keterangan')->nullable();
                $table->date('tanggal_masuk')->nullable();
                $table->date('tanggal_keluar')->nullable();
                $table->string('gambar')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('tanggal_disetujui')->nullable();
                $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('permintaan_bahans', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('bahan_id')->nullable();
            $table->integer('jumlah')->default(0); $table->string('satuan')->nullable();
            $table->text('keterangan')->nullable(); $table->string('status')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('tanggal_disetujui')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->string('instruktur')->nullable(); $table->string('gambar')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('permintaan_perlengkapan', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('perlengkapan_pelatihan_id')->nullable();
            $table->integer('jumlah')->default(0); $table->string('satuan')->nullable();
            $table->text('keterangan')->nullable(); $table->string('status')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('tanggal_disetujui')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->string('instruktur')->nullable(); $table->string('gambar')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('permintaan_persediaan', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id')->nullable();
            $table->string('batch_code')->nullable();
            $table->unsignedBigInteger('barang_id')->nullable();
            $table->integer('jumlah')->default(0); $table->integer('jumlah_disetujui')->nullable();
            $table->string('satuan')->nullable();
            $table->text('keterangan')->nullable(); $table->text('keterangan_admin')->nullable();
            $table->string('status')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('tanggal_disetujui')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->string('instruktur')->nullable(); $table->string('gambar')->nullable();
            $table->timestamp('deleted_at')->nullable(); $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('edit_requests', function (Blueprint $table) {
            $table->id(); $table->string('status')->nullable(); $table->timestamps();
        });
    }
}
