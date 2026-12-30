<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\BahanKeluar;
use App\Models\Barang;
use App\Models\Gudang;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\PerlengkapanPelatihan as PerlengkapanMaster;
use App\Models\ProgramPelatihan;
use App\Models\BahanMasuk;
use App\Models\BarangPersediaan;
use App\Models\PerlengkapanPelatihan;
use App\Models\TransaksiBahanKeluar;
use App\Models\TransaksiBahanMasuk;
use App\Models\User;
use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use App\Support\TrashPurger;
use App\Support\TrashRegistry;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Menu Data Terhapus khusus Admin Gudang.
 *
 * Data yang dihapus masuk ke sini (soft delete) dan bisa dipulihkan
 * maksimal 30 hari. Lewat dari itu sistem menghapusnya permanen
 * (perintah trash:purge-expired, terjadwal harian + dicek saat halaman
 * ini dibuka).
 */
class AdminGudangTrashController extends Controller
{
    public function index(Request $request)
    {
        // Hapus permanen yang sudah lewat 30 hari, supaya batasnya
        // tetap jalan walaupun scheduler server belum dipasang.
        try {
            Artisan::call('trash:purge-expired');
        } catch (\Throwable $e) {
            report($e);
        }

        $typeFilter = $request->query('jenis');
        $items = collect();

        foreach (TrashRegistry::types() as $key => [$modelClass, $label]) {
            if ($typeFilter && $typeFilter !== $key) {
                continue;
            }

            $modelClass::onlyTrashed()
                ->orderByDesc('deleted_at')
                ->chunk(200, function ($rows) use ($items, $key, $label) {
                    foreach ($rows as $row) {
                        $items->push((object) [
                            'type' => $key,
                            'label' => $label,
                            'id' => $row->getKey(),
                            'name' => TrashRegistry::displayName($key, $row),
                            'deleted_at' => $row->deleted_at,
                            'deleted_by' => $row->deleted_by,
                            'expires_at' => $row->deleted_at?->copy()->addDays(TrashRegistry::RETENTION_DAYS),
                        ]);
                    }
                });
        }

        $userNames = User::whereIn('id', $items->pluck('deleted_by')->filter()->unique())
            ->pluck('name', 'id');

        $items = $items
            ->map(function ($item) use ($userNames) {
                $item->deleted_by_name = $item->deleted_by
                    ? ($userNames[$item->deleted_by] ?? 'Akun #' . $item->deleted_by)
                    : '-';
                $item->days_left = $item->expires_at
                    ? max(0, (int) ceil(now()->diffInHours($item->expires_at, false) / 24))
                    : 0;
                $item->expired = $item->expires_at && $item->expires_at->isPast();

                return $item;
            })
            ->sortByDesc('deleted_at')
            ->values();

        $perPage = 10; // 10 data per halaman, supaya ringan
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin_gudang.data_terhapus', [
            'items' => $paginator,
            'types' => TrashRegistry::types(),
            'typeFilter' => $typeFilter,
            'retentionDays' => TrashRegistry::RETENTION_DAYS,
            'totalTrashed' => $items->count(),
        ]);
    }


    /**
     * Lihat detail data yang terhapus, supaya Admin Gudang tahu persis
     * data apa ini sebelum memutuskan memulihkannya.
     */
    public function show(string $type, int $id)
    {
        $definition = TrashRegistry::get($type);
        abort_if(! $definition, 404);

        [$modelClass, $label] = $definition;
        $model = $modelClass::onlyTrashed()->findOrFail($id);

        $expiresAt = $model->deleted_at?->copy()->addDays(TrashRegistry::RETENTION_DAYS);

        return view('admin_gudang.data_terhapus_detail', [
            'type' => $type,
            'label' => $label,
            'name' => TrashRegistry::displayName($type, $model),
            'model' => $model,
            'fields' => $this->detailFields($type, $model),
            'items' => $this->detailItems($type, $model),
            'deletedByName' => $model->deleted_by
                ? (User::find($model->deleted_by)?->name ?? 'Akun #' . $model->deleted_by)
                : '-',
            'expiresAt' => $expiresAt,
            'daysLeft' => $expiresAt ? max(0, (int) ceil(now()->diffInHours($expiresAt, false) / 24)) : 0,
            'expired' => $expiresAt && $expiresAt->isPast(),
            'retentionDays' => TrashRegistry::RETENTION_DAYS,
        ]);
    }

    /** Isi record sebagai pasangan label => nilai yang enak dibaca. */
    private function detailFields(string $type, $model): array
    {
        $labels = [
            'id' => 'ID Data',
            'kode_bahan' => 'Kode Bahan',
            'nama_bahan' => 'Nama Bahan',
            'kode_barang' => 'Kode Barang',
            'nama_barang' => 'Nama Barang',
            'nama_perlengkapan' => 'Nama Perlengkapan',
            'kode_kejuruan' => 'Kode Kejuruan',
            'nama_kejuruan' => 'Nama Kejuruan',
            'kode_program' => 'Kode Program',
            'nama_program' => 'Nama Program',
            'kode_paket' => 'Kode Paket',
            'nama_paket' => 'Nama Paket',
            'kode_gudang' => 'Kode Gudang',
            'nama_gudang' => 'Nama Gudang',
            'kode_transaksi' => 'Kode Transaksi',
            'batch_code' => 'Kode Batch',
            'jumlah' => 'Jumlah',
            'jumlah_disetujui' => 'Jumlah Disetujui',
            'stok' => 'Stok',
            'satuan' => 'Satuan',
            'spesifikasi' => 'Spesifikasi',
            'merek' => 'Merek',
            'kondisi' => 'Kondisi',
            'lokasi' => 'Lokasi',
            'penanggung_jawab' => 'Penanggung Jawab',
            'supplier' => 'Supplier',
            'penerima_barang' => 'Penerima Barang',
            'nip_penerima' => 'NIP Penerima',
            'pengambil' => 'Pengambil',
            'tujuan' => 'Tujuan',
            'status' => 'Status',
            'keterangan' => 'Keterangan',
            'keterangan_admin' => 'Keterangan Admin',
            'deskripsi' => 'Deskripsi',
            'instruktur' => 'Instruktur',
            'tanggal_masuk' => 'Tanggal Masuk',
            'tanggal_keluar' => 'Tanggal Keluar',
            'tanggal_transaksi' => 'Tanggal Transaksi',
            'tanggal_permintaan' => 'Tanggal Permintaan',
            'tanggal_disetujui' => 'Tanggal Disetujui',
            'created_at' => 'Dibuat Pada',
            'updated_at' => 'Terakhir Diubah',
            'gambar' => 'Gambar',
        ];

        // Kolom *_id ditampilkan sebagai nama, bukan angka.
        $relations = [
            'kejuruan_id' => ['Kejuruan', Kejuruan::class, 'nama_kejuruan'],
            'program_pelatihan_id' => ['Program Pelatihan', ProgramPelatihan::class, 'nama_program'],
            'paket_id' => ['Paket', Paket::class, 'nama_paket'],
            'gudang_id' => ['Gudang', Gudang::class, 'nama_gudang'],
            'bahan_id' => ['Bahan', Bahan::class, 'nama_bahan'],
            'perlengkapan_pelatihan_id' => ['Perlengkapan Pelatihan', PerlengkapanMaster::class, 'nama_perlengkapan'],
            'user_id' => ['Pemohon', User::class, 'name'],
            'approved_by' => ['Disetujui Oleh', User::class, 'name'],
            'transaksi_bahan_id' => ['Record Transaksi', null, null],
        ];

        $fields = [];
        foreach ($model->getAttributes() as $column => $value) {
            if (in_array($column, ['deleted_at', 'deleted_by', 'password', 'remember_token'], true)) {
                continue;
            }

            if ($column === 'barang_id') {
                // barang_id bisa menunjuk master barang atau barang persediaan,
                // tergantung jenis datanya.
                $isPersediaan = str_contains($type, 'persediaan');
                $related = $isPersediaan
                    ? BarangPersediaan::withTrashed()->find($value)
                    : Barang::withTrashed()->find($value);
                $fields[] = [
                    'label' => $isPersediaan ? 'Barang Persediaan' : 'Barang',
                    'value' => $related?->nama_barang ?? ($value ? 'ID ' . $value : '-'),
                    'image' => null,
                ];
                continue;
            }

            if (isset($relations[$column])) {
                [$label, $relatedClass, $nameField] = $relations[$column];
                $relatedName = null;
                if ($relatedClass && $value) {
                    $query = method_exists($relatedClass, 'withTrashed')
                        ? $relatedClass::withTrashed()
                        : $relatedClass::query();
                    $relatedName = $query->find($value)?->{$nameField};
                }
                $fields[] = [
                    'label' => $label,
                    'value' => $relatedName ?? ($value ? 'ID ' . $value : '-'),
                    'image' => null,
                ];
                continue;
            }

            $fields[] = [
                'label' => $labels[$column] ?? ucwords(str_replace('_', ' ', $column)),
                'value' => $this->formatDetailValue($column, $value),
                'image' => $column === 'gambar' && $value ? $value : null,
            ];
        }

        return $fields;
    }

    /** Daftar isi record transaksi bahan, termasuk yang ikut terhapus. */
    private function detailItems(string $type, $model): array
    {
        $itemClass = match ($type) {
            'transaksi-bahan-masuk' => BahanMasuk::class,
            'transaksi-bahan-keluar' => BahanKeluar::class,
            default => null,
        };

        if (! $itemClass) {
            return [];
        }

        return $itemClass::withTrashed()
            ->where('transaksi_bahan_id', $model->getKey())
            ->orderBy('id')
            ->get()
            ->map(fn ($item) => [
                'name' => $item->nama_bahan ?? ('Item #' . $item->getKey()),
                'jumlah' => $item->jumlah,
                'satuan' => $item->satuan,
                'tanggal' => $item->tanggal_masuk ?? $item->tanggal_keluar ?? null,
                'trashed' => $item->trashed(),
            ])
            ->all();
    }

    private function formatDetailValue(string $column, $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (str_contains($column, 'tanggal') || in_array($column, ['created_at', 'updated_at'], true)) {
            try {
                return \Illuminate\Support\Carbon::parse($value)
                    ->setTimezone('Asia/Makassar')
                    ->locale('id')
                    ->translatedFormat('d M Y, H:i');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if (is_numeric($value) && str_contains((string) $value, '.')) {
            return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
        }

        return (string) $value;
    }


    /**
     * Hapus permanen data terhapus yang dicentang, satu-satu atau
     * sekaligus, supaya sampah tidak menumpuk membebani server.
     * Data yang masih dirujuk data aktif ditahan, tidak dipaksa hilang.
     */
    public function bulkForceDelete(Request $request)
    {
        $validated = $request->validate([
            'selected' => ['nullable', 'array', 'max:500'],
            'selected.*' => ['string'],
            'select_all' => ['nullable', 'boolean'],
            'jenis' => ['nullable', 'string'],
        ]);

        // Centang semua = semua data terhapus di semua halaman,
        // mengikuti filter jenis yang sedang aktif.
        if (! empty($validated['select_all'])) {
            $jenis = $validated['jenis'] ?? null;
            $all = [];
            foreach (TrashRegistry::types() as $key => [$modelClass, $label]) {
                if ($jenis && $jenis !== $key) {
                    continue;
                }
                $modelClass::onlyTrashed()->orderBy('id')->chunk(200, function ($rows) use (&$all, $key) {
                    foreach ($rows as $row) {
                        $all[] = $key . ':' . $row->getKey();
                    }
                });
            }
            $validated['selected'] = $all;
        }

        // Urutkan mengikuti TrashRegistry (data anak/transaksi dulu),
        // supaya mencentang record + itemnya, atau master + anaknya,
        // tetap bisa dibersihkan dalam satu kali hapus.
        $order = array_flip(array_keys(TrashRegistry::types()));
        $selected = collect($validated['selected'])
            ->map(function ($value) {
                [$type, $id] = array_pad(explode(':', $value, 2), 2, null);
                return ['type' => $type, 'id' => (int) $id];
            })
            ->filter(fn ($item) => isset($order[$item['type']]) && $item['id'] > 0)
            ->unique(fn ($item) => $item['type'] . ':' . $item['id'])
            ->sortBy(fn ($item) => $order[$item['type']])
            ->values();

        $purger = new TrashPurger();
        $deleted = [];
        $held = [];

        foreach ($selected as $item) {
            [$modelClass, $label] = TrashRegistry::get($item['type']);
            $model = $modelClass::onlyTrashed()->find($item['id']);
            if (! $model) {
                continue;
            }

            $name = $label . ' "' . TrashRegistry::displayName($item['type'], $model) . '"';
            if ($purger->forceDelete($item['type'], $model)) {
                $deleted[] = $name;
            } else {
                $held[] = $name;
            }
        }

        if ($deleted) {
            DB::table('activity_logs')->insert([
                'user_id' => auth()->user()->getKey(),
                'activity' => 'Menghapus permanen ' . count($deleted) . ' data dari Data Terhapus: '
                    . implode(', ', array_slice($deleted, 0, 5))
                    . (count($deleted) > 5 ? ', dan ' . (count($deleted) - 5) . ' data lainnya' : ''),
                'url' => $request->url(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        }

        $response = back();
        if ($deleted) {
            $response->with('success', count($deleted) . ' data berhasil dihapus permanen dan tidak bisa dipulihkan lagi.');
        }
        if ($held) {
            $response->with('error', count($held) . ' data ditahan karena masih dirujuk data aktif, jadi tidak dihapus permanen: '
                . implode(', ', array_slice($held, 0, 5))
                . '. Hapus atau pulihkan dulu data yang merujuknya.');
        }
        if (! $deleted && ! $held) {
            $response->with('error', 'Tidak ada data terhapus yang dipilih.');
        }

        return $response;
    }

    /** Hapus permanen satu data terhapus dari halaman detailnya. */
    public function forceDelete(Request $request, string $type, int $id)
    {
        $definition = TrashRegistry::get($type);
        abort_if(! $definition, 404);

        [$modelClass, $label] = $definition;
        $model = $modelClass::onlyTrashed()->findOrFail($id);
        $name = TrashRegistry::displayName($type, $model);

        if (! (new TrashPurger())->forceDelete($type, $model)) {
            return back()->with('error', 'Data ' . $label . ' "' . $name . '" masih dirujuk data aktif, jadi ditahan dan tidak dihapus permanen.');
        }

        DB::table('activity_logs')->insert([
            'user_id' => auth()->user()->getKey(),
            'activity' => 'Menghapus permanen data dari Data Terhapus: ' . $label . ' "' . $name . '"',
            'url' => $request->url(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('admin-gudang.trash.index')
            ->with('success', 'Data ' . $label . ' "' . $name . '" berhasil dihapus permanen.');
    }

    public function restore(Request $request, string $type, int $id)
    {
        $definition = TrashRegistry::get($type);
        abort_if(! $definition, 404);

        [$modelClass, $label] = $definition;
        $model = $modelClass::onlyTrashed()->findOrFail($id);
        $name = TrashRegistry::displayName($type, $model);

        if ($model->deleted_at && $model->deleted_at->copy()->addDays(TrashRegistry::RETENTION_DAYS)->isPast()) {
            return back()->with('error', 'Data sudah lewat ' . TrashRegistry::RETENTION_DAYS . ' hari dan tidak bisa dipulihkan lagi.');
        }

        try {
            DB::transaction(function () use ($type, $model) {
                $this->restoreWithStockAdjustment($type, $model);
            });
        } catch (StokTidakCukupException $e) {
            return back()->with('error', 'Data tidak dapat dipulihkan. ' . $e->getMessage());
        }

        DB::table('activity_logs')->insert([
            'user_id' => auth()->user()->getKey(),
            'activity' => 'Memulihkan data terhapus: ' . $label . ' - ' . $name,
            'url' => $request->url(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Data ' . $label . ' "' . $name . '" berhasil dipulihkan.');
    }

    /**
     * Pulihkan data, sekalian membalik penyesuaian stok yang dilakukan
     * controller saat data transaksi persediaan/perlengkapan dihapus.
     */
    private function restoreWithStockAdjustment(string $type, $model): void
    {
        switch ($type) {
            case 'persediaan-masuk':
                // Saat dihapus stok master dikurangi, jadi dipulihkan = ditambah lagi.
                BarangPersediaan::withTrashed()->find($model->barang_id)?->increment('jumlah', $model->jumlah);
                break;

            case 'persediaan-keluar':
                $master = BarangPersediaan::withTrashed()->find($model->barang_id);
                if ($master) {
                    StokGuard::kurangiMaster($master, (int) $model->jumlah, $master->nama_barang);
                }
                break;

            case 'perlengkapan-masuk':
                PerlengkapanPelatihan::withTrashed()->find($model->perlengkapan_pelatihan_id)?->increment('jumlah', $model->jumlah);
                break;

            case 'perlengkapan-keluar':
                if (($model->status ?? null) === 'disetujui') {
                    $master = PerlengkapanPelatihan::withTrashed()->find($model->perlengkapan_pelatihan_id);
                    if ($master) {
                        StokGuard::kurangiMaster($master, (int) $model->jumlah, $master->nama_perlengkapan);
                    }
                }
                break;

            case 'transaksi-bahan-masuk':
                $this->restoreTransaksiItems(BahanMasuk::class, $model);
                break;

            case 'transaksi-bahan-keluar':
                $this->pastikanRestoreKeluarCukup($model);
                $this->restoreTransaksiItems(BahanKeluar::class, $model);
                break;

            case 'bahan-masuk':
                $this->restoreTransaksiParent(TransaksiBahanMasuk::class, $model);
                break;

            case 'bahan-keluar':
                $bahan = Bahan::withTrashed()->find($model->bahan_id);
                if ($bahan) {
                    StokGuard::pastikanKeluarBahan($bahan, (int) $model->jumlah);
                }
                $this->restoreTransaksiParent(TransaksiBahanKeluar::class, $model);
                break;
        }

        $model->restore();

        DB::table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->update(['deleted_by' => null]);
    }

    /**
     * Record transaksi dihapus bersama item-itemnya. Saat record
     * dipulihkan, item yang ikut terhapus pada saat yang sama
     * (penghapus sama, waktu berdekatan) ikut dipulihkan.
     * Item yang sudah dihapus lebih dulu secara terpisah tidak ikut.
     */
    private function restoreTransaksiItems(string $itemClass, $transaksi): void
    {
        $itemClass::onlyTrashed()
            ->where('transaksi_bahan_id', $transaksi->getKey())
            ->whereBetween('deleted_at', [
                $transaksi->deleted_at->copy()->subMinutes(2),
                $transaksi->deleted_at->copy()->addMinutes(2),
            ])
            ->when($transaksi->deleted_by, fn ($q) => $q->where('deleted_by', $transaksi->deleted_by))
            ->get()
            ->each(fn ($item) => $item->restore());
    }

    /** Item bahan keluar yang dipulihkan bersama record-nya tidak boleh membuat stok minus. */
    private function pastikanRestoreKeluarCukup($transaksi): void
    {
        $items = BahanKeluar::onlyTrashed()
            ->where('transaksi_bahan_id', $transaksi->getKey())
            ->whereBetween('deleted_at', [
                $transaksi->deleted_at->copy()->subMinutes(2),
                $transaksi->deleted_at->copy()->addMinutes(2),
            ])
            ->when($transaksi->deleted_by, fn ($q) => $q->where('deleted_by', $transaksi->deleted_by))
            ->get();

        foreach ($items->groupBy('bahan_id') as $bahanId => $group) {
            $bahan = Bahan::withTrashed()->find($bahanId);
            if ($bahan) {
                StokGuard::pastikanKeluarBahan($bahan, (int) $group->sum('jumlah'));
            }
        }
    }

    /**
     * Item dipulihkan tapi record transaksinya masih terhapus:
     * record-nya ikut dipulihkan supaya itemnya tampil lagi.
     */
    private function restoreTransaksiParent(string $parentClass, $item): void
    {
        if (! $item->transaksi_bahan_id) {
            return;
        }

        $parentClass::onlyTrashed()->find($item->transaksi_bahan_id)?->restore();
    }
}
