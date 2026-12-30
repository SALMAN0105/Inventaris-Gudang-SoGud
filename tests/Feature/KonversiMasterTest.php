<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Fitur Konversi ke Format Master khusus Admin Gudang.
 * Skema dibuat manual karena database production tidak dibangun
 * dari file migration di repo ini.
 */
class KonversiMasterTest extends TestCase
{
    private User $adminGudang;
    private User $adminBiasa;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->seedStruktur();

        $this->adminGudang = $this->makeUser('ADMIN GUDANG', 'admin', true);
        $this->adminBiasa = $this->makeUser('Admin Biasa', 'admin', false);
        $this->superAdmin = $this->makeUser('Administrator', 'super_admin', false);
    }

    public function test_only_admin_gudang_can_open_konversi(): void
    {
        $this->actingAs($this->adminGudang)->get('/admin-gudang/konversi-master')
            ->assertOk()->assertSee('Konversi ke Format Master');

        $this->actingAs($this->adminBiasa)->get('/admin-gudang/konversi-master')->assertForbidden();
        $this->actingAs($this->superAdmin)->get('/admin-gudang/konversi-master')->assertForbidden();
    }

    public function test_convert_two_sheets_to_master_bahan_and_download(): void
    {
        $file = $this->makeSuratJalanFile();

        $this->actingAs($this->adminGudang)
            ->post('/admin-gudang/konversi-master/baca-excel', ['file_excel' => $file])
            ->assertRedirect(route('admin-gudang.konversi.pilih-sheet'));

        // Sheet rekap ditandai tidak ada tabel bahan, dua sheet bahan terdeteksi.
        // Kejuruan/program dari kop cocok otomatis ke struktur terdaftar dan
        // dropdown berantai memuat data strukturnya.
        $this->get('/admin-gudang/konversi-master/pilih-sheet')
            ->assertOk()
            ->assertSee('REKAP INVOICE')
            ->assertSee('tidak ada tabel bahan')
            ->assertSee('DAILY MAKE UP 1')
            ->assertSee('MENJAHIT 1')
            ->assertSee('chain-kejuruan', false)
            ->assertSee('chain-program', false)
            ->assertSee('chain-paket', false)
            ->assertSee('data-terpilih="Tata Kecantikan"', false)
            ->assertSee('data-terpilih="Daily Make Up"', false)
            ->assertSee('data-terpilih="Tata Busana"', false)
            ->assertSee('data-terpilih="Menjahit Dasar"', false)
            ->assertSee('TEST-KODE-1');

        // Rantai tidak valid (kode paket bukan milik program) ditolak.
        $this->post('/admin-gudang/konversi-master/pratinjau', [
            'format' => 'bahan',
            'sheet' => [
                1 => ['dipilih' => 1, 'kejuruan' => 'Tata Kecantikan', 'program' => 'Daily Make Up', 'kode_paket' => 'TEST-KODE-2'],
            ],
        ])->assertSessionHas('error', fn ($error) => str_contains($error, 'tidak terdaftar di bawah program'));

        // Sheet tanpa tabel tidak bisa dipilih.
        $this->post('/admin-gudang/konversi-master/pratinjau', [
            'format' => 'bahan',
            'sheet' => [0 => ['dipilih' => 1, 'kejuruan' => 'X', 'program' => 'Y', 'kode_paket' => 'Z']],
        ])->assertSessionHas('error');

        $pratinjau = $this->post('/admin-gudang/konversi-master/pratinjau', [
            'format' => 'bahan',
            'sheet' => [
                1 => ['dipilih' => 1, 'kejuruan' => 'Tata Kecantikan', 'program' => 'Daily Make Up', 'kode_paket' => 'TEST-KODE-1', 'deskripsi' => 'Daily Make Up'],
                2 => ['dipilih' => 1, 'kejuruan' => 'Tata Busana', 'program' => 'Menjahit Dasar', 'kode_paket' => 'TEST-KODE-2', 'deskripsi' => 'Menjahit Dasar'],
            ],
        ]);
        $pratinjau->assertOk()->assertSee('Kain Katun')->assertSee('Benang Jahit');

        $unduh = $this->post('/admin-gudang/konversi-master/unduh', [
            'format' => 'bahan',
            'sumber' => 'surat-jalan-test.xlsx',
            'groups' => [
                [
                    'meta' => ['nama_sheet' => 'DAILY MAKE UP 1', 'kejuruan' => 'Tata Kecantikan', 'program' => 'Daily Make Up', 'kode_paket' => 'TEST-KODE-1', 'deskripsi' => 'Daily Make Up'],
                    'items' => [
                        ['nama' => 'Bedak Tabur', 'spesifikasi' => '568', 'jumlah' => 10, 'satuan' => 'Pcs'],
                        ['nama' => 'Kuas Make Up', 'spesifikasi' => 'Set 12', 'jumlah' => 2, 'satuan' => 'Set'],
                    ],
                ],
                [
                    'meta' => ['nama_sheet' => 'MENJAHIT 1', 'kejuruan' => 'Tata Busana', 'program' => 'Menjahit Dasar', 'kode_paket' => 'TEST-KODE-2', 'deskripsi' => 'Menjahit Dasar'],
                    'items' => [
                        ['nama' => 'Kain Katun', 'spesifikasi' => 'Warna Putih', 'jumlah' => 5, 'satuan' => 'Meter'],
                        ['nama' => 'Benang Jahit', 'spesifikasi' => 'Hitam', 'jumlah' => 20, 'satuan' => 'Roll'],
                    ],
                ],
            ],
        ]);

        $unduh->assertOk();
        $rows = $this->readDownloadedRows($unduh);

        $this->assertSame(
            ['kejuruan', 'program_pelatihan', 'kode_paket', 'nama_bahan', 'spesifikasi', 'satuan', 'deskripsi', 'jumlah'],
            $rows[0]
        );
        $this->assertCount(5, $rows);
        // Kode paket per sheet berbeda, jumlah master bahan 0,
        // spesifikasi numerik tetap teks "568".
        $this->assertSame(['Tata Kecantikan', 'Daily Make Up', 'TEST-KODE-1', 'Bedak Tabur', '568', 'Pcs', 'Daily Make Up', 0], $rows[1]);
        $this->assertSame('TEST-KODE-2', $rows[3][2]);
        $this->assertSame('Kain Katun', $rows[3][3]);

        // Log bahasa manusia tercatat sekali (tidak dobel middleware).
        $this->assertSame(1, DB::table('activity_logs')->count());
        $this->assertStringContainsString('Mengonversi file surat-jalan-test.xlsx (2 sheet, 4 baris)', DB::table('activity_logs')->value('activity'));
    }

    public function test_convert_to_bahan_masuk_keeps_volume_as_jumlah(): void
    {
        $this->actingAs($this->adminGudang)
            ->post('/admin-gudang/konversi-master/baca-excel', ['file_excel' => $this->makeSuratJalanFile()])
            ->assertRedirect(route('admin-gudang.konversi.pilih-sheet'));

        $this->post('/admin-gudang/konversi-master/pratinjau', [
            'format' => 'bahan_masuk',
            'sheet' => [
                1 => ['dipilih' => 1, 'kejuruan' => 'Tata Kecantikan', 'program' => 'Daily Make Up', 'kode_paket' => 'TEST-KODE-1'],
            ],
        ])->assertOk();

        $unduh = $this->post('/admin-gudang/konversi-master/unduh', [
            'format' => 'bahan_masuk',
            'sumber' => 'surat-jalan-test.xlsx',
            'groups' => [[
                'meta' => ['nama_sheet' => 'DAILY MAKE UP 1', 'kejuruan' => 'Tata Kecantikan', 'program' => 'Daily Make Up', 'kode_paket' => 'TEST-KODE-1'],
                'items' => [
                    ['nama' => 'Bedak Tabur', 'spesifikasi' => '568', 'jumlah' => 10, 'satuan' => 'Pcs'],
                    ['nama' => 'Kuas Make Up', 'spesifikasi' => 'Set 12', 'jumlah' => 2, 'satuan' => 'Set'],
                ],
            ]],
        ]);

        $rows = $this->readDownloadedRows($unduh);
        $this->assertSame(['kejuruan', 'program_pelatihan', 'kode_paket', 'nama_bahan', 'spesifikasi', 'jumlah', 'satuan'], $rows[0]);
        $this->assertSame(10, $rows[1][5]);
        $this->assertSame(2, $rows[2][5]);
    }

    public function test_photo_without_api_key_shows_clear_message(): void
    {
        config(['konversi.gemini_api_key' => null, 'konversi.openai_api_key' => null]);

        $foto = UploadedFile::fake()->image('surat-jalan.jpg', 800, 1000);

        $this->actingAs($this->adminGudang)
            ->post('/admin-gudang/konversi-master/baca-foto', ['file_foto' => $foto])
            ->assertRedirect()
            ->assertSessionHas('error', fn ($error) => str_contains($error, 'API key AI belum diisi'));

        $this->get('/admin-gudang/konversi-master')
            ->assertOk()
            ->assertSee('Fitur baca foto belum aktif');
    }

    /** File surat jalan contoh: 1 sheet rekap + 2 sheet bahan berkop. */
    private function makeSuratJalanFile(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;

        $rekap = $spreadsheet->getActiveSheet();
        $rekap->setTitle('REKAP INVOICE');
        $rekap->fromArray([
            ['INVOICE', 'INV-001'],
            ['TOTAL', 1500000],
        ]);

        $makeUp = $spreadsheet->createSheet();
        $makeUp->setTitle('DAILY MAKE UP 1');
        $makeUp->fromArray([
            ['LAMPIRAN SURAT JALAN'],
            ['KEJURAN', ': Tata Kecantikan'],
            ['PROGRAM', ': Daily Make Up'],
            ['TAHUN', ': 2026'],
            ['NO', 'NAMA BAHAN', 'SPESIFIKASI BAHAN', 'VOLUME', 'SATUAN', 'CEKLIS', 'KET'],
            [1, 'Bedak Tabur', 568, 10, 'Pcs', '', ''],
            [2, 'Kuas Make Up', 'Set 12', 2, 'Set', '', ''],
            ['', 'TOTAL', '', 12, '', '', ''],
        ]);

        $menjahit = $spreadsheet->createSheet();
        $menjahit->setTitle('MENJAHIT 1');
        $menjahit->fromArray([
            ['KEJURUAN', 'Tata Busana'],
            ['PROGRAM PELATIHAN', 'Menjahit Dasar'],
            ['NO', 'NAMA BAHAN', 'SPESIFIKASI', 'JUMLAH', 'SATUAN'],
            [1, 'Kain Katun', 'Warna Putih', 5, 'Meter'],
            [2, 'Benang Jahit', 'Hitam', 20, 'Roll'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'surat-jalan-test-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile($path, 'surat-jalan-test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function readDownloadedRows($response): array
    {
        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        $spreadsheet->disconnectWorksheets();

        return $rows;
    }

    /** Struktur TEST yang selaras dengan kop file surat jalan contoh. */
    private function seedStruktur(): void
    {
        $struktur = [
            ['Tata Kecantikan', 'Daily Make Up', 'TEST-KODE-1', 'Paket Make Up 1'],
            ['Tata Busana', 'Menjahit Dasar', 'TEST-KODE-2', 'Paket Menjahit 1'],
        ];
        foreach ($struktur as [$kejuruan, $program, $kode, $namaPaket]) {
            $kejuruanId = DB::table('kejuruan')->insertGetId([
                'nama_kejuruan' => $kejuruan, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $programId = DB::table('program_pelatihan')->insertGetId([
                'kejuruan_id' => $kejuruanId, 'nama_program' => $program,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('paket')->insert([
                'program_pelatihan_id' => $programId, 'kode_paket' => $kode,
                'nama_paket' => $namaPaket, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function makeUser(string $name, string $role, bool $isAdminGudang): User
    {
        return User::create([
            'name' => $name,
            'email' => str_replace(' ', '.', strtolower($name)).'@test.local',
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
            $table->string('activity');
            $table->string('url')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('kejuruan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kejuruan')->nullable();
            $table->string('nama_kejuruan');
            $table->text('deskripsi')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('program_pelatihan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kejuruan_id')->nullable();
            $table->string('kode_program')->nullable();
            $table->string('nama_program');
            $table->text('deskripsi')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('program_pelatihan_id')->nullable();
            $table->string('kode_paket')->nullable();
            $table->string('nama_paket')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
        });

        // Dibutuhkan view composer layout/sidebar.
        foreach (['permintaan_bahans', 'permintaan_perlengkapan', 'permintaan_persediaan', 'edit_requests'] as $table) {
            Schema::create($table, function (Blueprint $blueprint) {
                $blueprint->id();
                $blueprint->string('status')->nullable();
                $blueprint->timestamp('deleted_at')->nullable();
                $blueprint->unsignedBigInteger('deleted_by')->nullable();
                $blueprint->timestamps();
            });
        }
    }
}
