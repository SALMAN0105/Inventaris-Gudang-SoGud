<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BahanKeluar;
use App\Models\TransaksiBahanKeluar;
use App\Models\BahanMasuk;
use App\Models\Gudang;
use App\Models\Bahan;
use App\Models\Kejuruan;
use App\Models\Paket;
use App\Models\BahanQuantityHistory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\RomanHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BahanKeluarController extends Controller
{
    /**
     * Menampilkan daftar record transaksi bahan keluar (batch/per kelompok transaksi)
     */
    public function transaksiIndex(Request $request)
    {
        $query = TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan', 'bahanKeluar']);

        $kejuruanList = Kejuruan::all();
        $programQuery = \App\Models\ProgramPelatihan::query();
        $paketQuery = \App\Models\Paket::query();

        // 1. Filter Kejuruan
        if ($request->filled('kejuruan_id')) {
            $query->where('kejuruan_id', $request->kejuruan_id);
            $programQuery->where('kejuruan_id', $request->kejuruan_id);
        }

        // 2. Filter Program Pelatihan
        if ($request->filled('program_pelatihan_id')) {
            $query->whereHas('paket', function($q) use ($request) {
                $q->where('program_pelatihan_id', $request->program_pelatihan_id);
            });
            $paketQuery->where('program_pelatihan_id', $request->program_pelatihan_id);
        }

        // 3. Filter Paket
        if ($request->filled('paket_id')) {
            $query->where('paket_id', $request->paket_id);
        }

        // 4. Filter Search (kode_transaksi, instruktur)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                  ->orWhere('instruktur', 'like', "%{$search}%");
            });
        }

        $transaksiList = $query->orderByDesc('tanggal_transaksi')->orderByDesc('id')->paginate(10)->withQueryString();
        $programPelatihanList = $programQuery->get();
        $paketList = $paketQuery->get()->unique('nama_paket');

        return view('bahan_keluar.transaksi_index', compact('transaksiList', 'kejuruanList', 'programPelatihanList', 'paketList'));
    }

    public function index(Request $request)
    {
        $query = BahanKeluar::with(['gudang', 'bahan', 'kejuruan', 'paket', 'bahan.programPelatihan']); 
        
        if ($request->has('kejuruan_id') && $request->kejuruan_id != '') {
            $query->where('kejuruan_id', $request->kejuruan_id);
        }
        
        if ($request->has('program_pelatihan_id') && $request->program_pelatihan_id != '') {
            $query->whereHas('bahan', function($q) use ($request) {
                $q->where('program_pelatihan_id', $request->program_pelatihan_id);
            });
        }
        
        if ($request->has('paket_id') && $request->paket_id != '') {
            $query->where('paket_id', $request->paket_id);
        }
        
        $bahanKeluar = $query->latest()->paginate(10);
        
        // PERBAIKAN LOGIKA FILTER DROPDOWN:
        $kejuruanList = Kejuruan::all();
        $programPelatihanList = collect(); // Kosongkan secara default
        $paketList = collect(); // Kosongkan secara default
        
        // Jika Kejuruan dipilih, ambil Program Pelatihan yang SESUAI dengan Kejuruan tersebut
        if ($request->has('kejuruan_id') && $request->kejuruan_id != '') {
            $programPelatihanList = \App\Models\ProgramPelatihan::where('kejuruan_id', $request->kejuruan_id)->get();
        }
        
        // Jika Program Pelatihan dipilih, ambil Paket yang SESUAI dengan Program Pelatihan tersebut
        if ($request->has('program_pelatihan_id') && $request->program_pelatihan_id != '') {
            $paketList = \App\Models\Paket::where('program_pelatihan_id', $request->program_pelatihan_id)->get();
        }
        
        return view('bahan_keluar.index', compact('bahanKeluar', 'kejuruanList', 'programPelatihanList', 'paketList'));
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel'      => 'required|mimes:xls,xlsx',
            'tanggal_keluar'  => 'required|date',
            'instruktur'      => 'required|string',
            'keterangan'      => 'nullable|string',
            'gambar'          => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'allow_zero'      => 'nullable',
            'return_to'       => 'nullable|in:records',
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus .xls atau .xlsx',
        ]);

        $redirectRoute = $request->input('return_to') === 'records'
            ? 'bahan-keluar.transaksi.index'
            : 'bahan-keluar.index';

        $allowZero = filter_var($request->input('allow_zero'), FILTER_VALIDATE_BOOLEAN) || $request->input('allow_zero') === '1';

        try {
            $gambarPath = null;
            if ($request->hasFile('gambar')) {
                $gambarPath = $request->file('gambar')->store('bahan_keluar_images', 'public');
            }

            $import = new \App\Imports\BahanKeluarImport(
                $request->tanggal_keluar,
                $request->instruktur,
                $request->keterangan,
                $gambarPath,
                $allowZero
            );
            
            DB::transaction(function () use ($import, $request) {
                \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file_excel'));
            });

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'   => 'success',
                    'message'  => 'Data bahan keluar berhasil diimpor dan sedang menunggu verifikasi!',
                    'redirect' => route($redirectRoute)
                ]);
            }
            
            return redirect()->route($redirectRoute)->with('success', 'Data bahan keluar berhasil diimpor dan sedang menunggu verifikasi!');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            if (!empty($gambarPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($gambarPath);
            }
            $failuresByRow = [];
            foreach ($e->failures() as $failure) {
                $row = $failure->row();
                foreach ($failure->errors() as $err) {
                    $failuresByRow[$row][] = $err;
                }
            }
            ksort($failuresByRow);

            $errorMessages = [];
            foreach ($failuresByRow as $row => $errs) {
                $errorMessages[] = 'Baris ' . $row . ': ' . implode(' ', array_unique($errs));
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Peringatan Input / File Tidak Valid!',
                    'errors'  => $errorMessages,
                ], 422);
            }

            return redirect()->route($redirectRoute)->withErrors($errorMessages);
        } catch (\Exception $e) {
            if ($e->getMessage() === "HAS_ZERO_QUANTITY") {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status'     => 'has_zero',
                        'message'    => 'File excel yang anda upload terdapt salah satu baris data yang memiliki jumlah 0, apakah lanjutkan ?',
                        'zero_rows'  => $import->zeroQuantityRows,
                        'zero_count' => count($import->zeroQuantityRows),
                    ]);
                }

                // Fallback non-AJAX: simpan file sementara untuk modal konfirmasi
                $file = $request->file('file_excel');
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());

                $targetDir = storage_path('app/public/temp_imports');
                if (!is_dir($targetDir)) {
                    @mkdir($targetDir, 0775, true);
                }
                if (!is_dir($targetDir) || !is_writable($targetDir)) {
                    $targetDir = storage_path('app/temp_imports');
                    if (!is_dir($targetDir)) {
                        @mkdir($targetDir, 0775, true);
                    }
                }
                if (!is_dir($targetDir) || !is_writable($targetDir)) {
                    $targetDir = sys_get_temp_dir();
                }

                $file->move($targetDir, $filename);

                return redirect()->route($redirectRoute)->with([
                    'confirm_zero_quantity' => true,
                    'zero_rows'             => $import->zeroQuantityRows,
                    'zero_count'            => count($import->zeroQuantityRows),
                    'temp_file'             => $filename,
                    'temp_gambar'           => $gambarPath,
                    't_tanggal_keluar'      => $request->tanggal_keluar,
                    't_instruktur'          => $request->instruktur,
                    't_keterangan'          => $request->keterangan,
                    'return_to'             => $request->input('return_to'),
                ]);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan saat impor: ' . $e->getMessage()], 422);
            }

            return redirect()->route($redirectRoute)->with('error', 'Terjadi kesalahan saat impor: ' . $e->getMessage());
        }
    }

    public function importConfirm(Request $request)
    {
        $request->validate([
            'temp_file'      => 'required|string',
            'tanggal_keluar' => 'required|date',
            'instruktur'     => 'required|string',
            'keterangan'     => 'nullable|string',
            'temp_gambar'    => 'nullable|string',
            'return_to'      => 'nullable|in:records',
        ]);

        $redirectRoute = $request->input('return_to') === 'records'
            ? 'bahan-keluar.transaksi.index'
            : 'bahan-keluar.index';

        $filename = basename($request->temp_file);
        $possiblePaths = [
            storage_path('app/public/temp_imports/' . $filename),
            storage_path('app/temp_imports/' . $filename),
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filename,
        ];

        $fullPath = null;
        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                $fullPath = $path;
                break;
            }
        }
        
        if (!$fullPath) {
            return redirect()->route($redirectRoute)->with('error', 'File sementara tidak ditemukan. Silakan upload ulang.');
        }

        try {
            $import = new \App\Imports\BahanKeluarImport(
                $request->tanggal_keluar,
                $request->instruktur,
                $request->keterangan,
                $request->temp_gambar,
                true // allowZero = true
            );
            \Maatwebsite\Excel\Facades\Excel::import($import, $fullPath);
            
            @unlink($fullPath);
            
            return redirect()->route($redirectRoute)->with('success', 'Data bahan keluar berhasil diimpor (termasuk item dengan jumlah 0) dan sedang menunggu verifikasi!');
        } catch (\Exception $e) {
            return redirect()->route($redirectRoute)->with('error', 'Terjadi kesalahan saat konfirmasi impor: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $kejuruanList = Kejuruan::all();
        return view('bahan_keluar.create', compact('kejuruanList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kejuruan_id'        => 'required|exists:kejuruan,id',
            'paket_id'           => 'required|exists:paket,id',
            'tanggal_keluar'     => 'required|date',
            'instruktur'         => 'required|string|max:255',
            'nip_instruktur'     => 'nullable|string|max:100',
            'petugas_gudang'     => 'nullable|string|max:255',
            'nip_petugas_gudang' => 'nullable|string|max:100',
            'keterangan'         => 'nullable|string|max:255',
            'materials'          => 'required|array|min:1',
            'gambar'             => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Validate each selected material individually
        $materials = $request->input('materials', []);
        $validMaterials = [];

        // Filter and validate materials that have both bahan_id and jumlah
        foreach ($materials as $key => $material) {
            if (isset($material['bahan_id']) && isset($material['jumlah'])) {
                $request->validate([
                    "materials.{$key}.bahan_id" => 'required|exists:bahan,id',
                    "materials.{$key}.jumlah" => 'required|integer|min:1',
                ], [
                    "materials.{$key}.bahan_id.exists" => 'Peringatan: Bahan yang dipilih tidak valid atau tidak ditemukan.',
                    "materials.{$key}.jumlah.required" => 'Peringatan: Jumlah bahan keluar wajib diisi.',
                    "materials.{$key}.jumlah.integer" => 'Peringatan: Jumlah bahan keluar harus berupa angka bulat.',
                    "materials.{$key}.jumlah.min" => 'Peringatan: Jumlah bahan keluar minimal 1 (tidak boleh nol atau negatif).',
                ]);

                $validMaterials[] = $material;
            }
        }

        // Check if there are any valid materials to process
        if (empty($validMaterials)) {
            return redirect()->back()
                ->withInput()
                ->with('warning', 'Peringatan: Harap pilih setidaknya satu bahan dan masukkan jumlahnya.')
                ->withErrors(['materials' => 'Peringatan: Harap pilih setidaknya satu bahan dan masukkan jumlahnya.']);
        }

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $request->validate([
                'gambar' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            ], [
                'gambar.image' => 'Peringatan: File yang diunggah harus berupa gambar.',
                'gambar.mimes' => 'Peringatan: Format file gambar harus jpeg, png, jpg, gif, atau webp.',
                'gambar.max' => 'Peringatan: Ukuran file gambar maksimal 2 MB.',
            ]);
            $gambarPath = $request->file('gambar')->store('bahan_keluar_images', 'public');
        }

        $petugasGudang = $request->filled('petugas_gudang') ? $request->petugas_gudang : 'Yuslan, S.T';
        $nipPetugasGudang = $request->filled('nip_petugas_gudang') ? $request->nip_petugas_gudang : '19950408 202505 1 002';
        $mengetahui = 'Anshari, S.Sos., M.Ak';
        $nipMengetahui = '19770731 200312 1 007';

        $stockErrorKey = null;
        $stockErrorMsg = null;
        $transaksi = null;
        $createdEntries = [];

        // Bungkus pengecekan stok dan penyimpanan dalam transaksi dengan row lock untuk mencegah race condition
        DB::transaction(function () use (
            $request, $validMaterials, $gambarPath, $petugasGudang, $nipPetugasGudang,
            $mengetahui, $nipMengetahui, &$stockErrorKey, &$stockErrorMsg, &$transaksi, &$createdEntries
        ) {
            // Re-validate stock atomically with lockForUpdate().
            // Bahan yang sama bisa muncul dua kali: jumlahkan dulu agar
            // totalnya tidak melebihi stok (stok tidak boleh minus).
            $sudahDihitung = [];
            foreach ($validMaterials as $idx => $material) {
                $bahanId = $material['bahan_id'];
                $jumlah = (int) $material['jumlah'] + ($sudahDihitung[$bahanId] ?? 0);
                $sudahDihitung[$bahanId] = $jumlah;

                $stokMasuk = BahanMasuk::where('paket_id', $request->paket_id)
                    ->where('bahan_id', $bahanId)
                    ->lockForUpdate()
                    ->sum(DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
                $stokKeluar = BahanKeluar::where('paket_id', $request->paket_id)
                    ->where('bahan_id', $bahanId)
                    ->lockForUpdate()
                    ->sum('jumlah');
                $stokTersedia = $stokMasuk - $stokKeluar;

                if ($jumlah > $stokTersedia) {
                    $bahanObj = Bahan::find($bahanId);
                    $namaBahan = $bahanObj ? $bahanObj->nama_bahan : "ID {$bahanId}";
                    $stockErrorKey = "materials.{$idx}.jumlah";
                    $stockErrorMsg = "Peringatan: Stok tidak mencukupi untuk {$namaBahan} ({$jumlah} unit). Stok tersedia: {$stokTersedia}.";
                    return;
                }
            }

            $kodeTransaksi = TransaksiBahanKeluar::generateKodeTransaksi($request->tanggal_keluar);
            $transaksi = TransaksiBahanKeluar::create([
                'kode_transaksi'     => $kodeTransaksi,
                'kejuruan_id'        => $request->kejuruan_id,
                'paket_id'           => $request->paket_id,
                'instruktur'         => $request->instruktur,
                'nip_instruktur'     => $request->nip_instruktur,
                'petugas_gudang'     => $petugasGudang,
                'nip_petugas_gudang' => $nipPetugasGudang,
                'mengetahui'         => $mengetahui,
                'nip_mengetahui'     => $nipMengetahui,
                'tanggal_transaksi'  => $request->tanggal_keluar,
                'keterangan'         => $request->keterangan,
                'status'             => 'menunggu',
                'gambar'             => $gambarPath,
            ]);

            foreach ($validMaterials as $material) {
                $bahan = Bahan::findOrFail($material['bahan_id']);

                $createdEntry = BahanKeluar::create([
                    'kode_transaksi'     => $transaksi->kode_transaksi,
                    'transaksi_bahan_id' => $transaksi->id,
                    'gudang_id'          => $bahan->gudang_id !== null ? $bahan->gudang_id : null,
                    'kejuruan_id'        => $request->kejuruan_id,
                    'bahan_id'           => $material['bahan_id'],
                    'paket_id'           => $request->paket_id,
                    'nama_bahan'         => $bahan->nama_bahan,
                    'jumlah'             => (int) $material['jumlah'],
                    'tanggal_keluar'     => $request->tanggal_keluar,
                    'instruktur'         => $request->instruktur,
                    'nip_instruktur'     => $request->nip_instruktur,
                    'petugas_gudang'     => $petugasGudang,
                    'nip_petugas_gudang' => $nipPetugasGudang,
                    'mengetahui'         => $mengetahui,
                    'nip_mengetahui'     => $nipMengetahui,
                    'keterangan'         => $request->keterangan,
                    'status'             => 'menunggu',
                    'gambar'             => $gambarPath,
                ]);

                $createdEntries[] = $createdEntry;

                DB::table('activity_logs')->insert([
                    'user_id'    => auth()->user()->id,
                    'activity'   => 'Mengeluarkan Bahan (' . $transaksi->kode_transaksi . '): ' . $bahan->nama_bahan . ' sebanyak ' . $material['jumlah'],
                    'url'        => $request->fullUrl(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->header('User-Agent'),
                    'created_at' => now(),
                ]);
            }
        });

        if ($stockErrorMsg) {
            if ($gambarPath) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($gambarPath);
            }
            return redirect()->back()
                ->withInput()
                ->with('error', $stockErrorMsg)
                ->withErrors([$stockErrorKey => $stockErrorMsg]);
        }

        return redirect()->route('bahan-keluar.index')
            ->with('success', 'Transaksi Bahan Keluar (' . $transaksi->kode_transaksi . ') berhasil ditambahkan')
            ->with('export_confirmation_id', $transaksi->id);
    }

    public function show(string $id)
    {
        $transaksi = null;

        // Record routes use transaction IDs, which can overlap with item IDs.
        $item = request()->routeIs('bahan-keluar.transaksi.show')
            ? null
            : BahanKeluar::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket', 'transaksi.kejuruan', 'transaksi.paket.programPelatihan'])->find($id);

        if ($item) {
            if ($item->transaksi_bahan_id) {
                $transaksi = $item->transaksi ?? TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan'])->find($item->transaksi_bahan_id);
                $relatedEntries = BahanKeluar::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                    ->where('transaksi_bahan_id', $item->transaksi_bahan_id)
                    ->orderBy('id', 'asc')
                    ->get();
            } elseif ($item->kode_transaksi) {
                $relatedEntries = BahanKeluar::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                    ->where('kode_transaksi', $item->kode_transaksi)
                    ->orderBy('id', 'asc')
                    ->get();
            } else {
                $relatedEntries = BahanKeluar::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                    ->where('tanggal_keluar', $item->tanggal_keluar)
                    ->where('instruktur', $item->instruktur)
                    ->where('kejuruan_id', $item->kejuruan_id)
                    ->orderBy('id', 'asc')
                    ->get();
            }
            $referenceEntry = $item;
        } else {
            // Jika $id adalah ID dari TransaksiBahanKeluar
            $transaksi = TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan'])->findOrFail($id);
            $relatedEntries = BahanKeluar::with(['gudang', 'bahan.programPelatihan', 'kejuruan', 'paket'])
                ->where('transaksi_bahan_id', $transaksi->id)
                ->orderBy('id', 'asc')
                ->get();
            $referenceEntry = $relatedEntries->first() ?? new BahanKeluar([
                'kejuruan_id'        => $transaksi->kejuruan_id,
                'paket_id'           => $transaksi->paket_id,
                'instruktur'         => $transaksi->instruktur,
                'tanggal_keluar'     => $transaksi->tanggal_transaksi,
                'keterangan'         => $transaksi->keterangan,
                'status'             => $transaksi->status,
                'kode_transaksi'     => $transaksi->kode_transaksi,
            ]);
        }

        // --- HITUNG SISA BAHAN ---
        foreach ($relatedEntries as $entry) {
            $stokMasuk = BahanMasuk::where('paket_id', $entry->paket_id)
                ->where('bahan_id', $entry->bahan_id)
                ->sum(DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));

            $stokKeluar = BahanKeluar::where('paket_id', $entry->paket_id)
                ->where('bahan_id', $entry->bahan_id)
                ->sum('jumlah');

            $entry->sisa_bahan = $stokMasuk - $stokKeluar;
        }

        $quantityHistoryByEntry = BahanQuantityHistory::with('user')
            ->where('entry_type', 'keluar')
            ->whereIn('entry_id', $relatedEntries->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('entry_id');

        return view('bahan_keluar.show', compact('relatedEntries', 'referenceEntry', 'transaksi', 'quantityHistoryByEntry'));
    }

    /**
     * Hapus seluruh batch transaksi bahan keluar beserta seluruh item di dalamnya
     */
    public function transaksiDestroy(string $id)
    {
        $transaksi = TransaksiBahanKeluar::findOrFail($id);
        $kode = $transaksi->kode_transaksi;

        // Hapus item bahan keluar terkait
        BahanKeluar::where('transaksi_bahan_id', $transaksi->id)->get()->each->delete();
        $transaksi->delete();

        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Transaksi Bahan Keluar Batch: ' . $kode,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('bahan-keluar.transaksi.index')
            ->with('success', 'Transaksi Bahan Keluar (' . $kode . ') beserta seluruh item di dalamnya berhasil dihapus');
    }

    public function edit(string $id)
    {
        $bahanKeluar = BahanKeluar::with(['paket', 'bahan', 'kejuruan'])->findOrFail($id);
        $kejuruanList = Kejuruan::all();
        return view('bahan_keluar.edit', compact('bahanKeluar', 'kejuruanList'));
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'paket_id'           => 'required|exists:paket,id',
            'bahan_id'           => 'required|exists:bahan,id',
            'kejuruan_id'        => 'required|exists:kejuruan,id',
            'jumlah'             => 'required|integer|min:0',
            'tanggal_keluar'     => 'required|date',
            'instruktur'         => 'required|string|max:255',
            'nip_instruktur'     => 'nullable|string|max:100',
            'petugas_gudang'     => 'nullable|string|max:255',
            'nip_petugas_gudang' => 'nullable|string|max:100',
            'keterangan'         => 'nullable|string|max:255',
        ]);

        $bahan = Bahan::findOrFail($request->bahan_id);
        $bahanKeluar = BahanKeluar::findOrFail($id);
        $oldQuantity = (int) $bahanKeluar->jumlah;
        
        $stokMasuk = BahanMasuk::where('paket_id', $request->paket_id)
            ->where('bahan_id', $request->bahan_id)
            ->sum('jumlah');
        $stokKeluarLain = BahanKeluar::where('paket_id', $request->paket_id)
            ->where('bahan_id', $request->bahan_id)
            ->where('id', '!=', $id)
            ->sum('jumlah');
        $stokTersedia = $stokMasuk - $stokKeluarLain;
        
        if ($request->jumlah > 0 && $request->jumlah > $stokTersedia) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['jumlah' => "Stok tidak mencukupi. Stok tersedia: {$stokTersedia}"]);
        }
        
        $petugasGudang = $request->filled('petugas_gudang') ? $request->petugas_gudang : ($bahanKeluar->petugas_gudang ?? 'Yuslan, S.T');
        $nipPetugasGudang = $request->filled('nip_petugas_gudang') ? $request->nip_petugas_gudang : ($bahanKeluar->nip_petugas_gudang ?? '19950408 202505 1 002');

        $bahanKeluar->update([
            'gudang_id'          => $bahan->gudang_id !== null ? $bahan->gudang_id : null,
            'kejuruan_id'        => $request->kejuruan_id,
            'bahan_id'           => $request->bahan_id,
            'paket_id'           => $request->paket_id,
            'nama_bahan'         => $bahan->nama_bahan,
            'jumlah'             => $request->jumlah,
            'tanggal_keluar'     => $request->tanggal_keluar,
            'instruktur'         => $request->instruktur,
            'nip_instruktur'     => $request->nip_instruktur,
            'petugas_gudang'     => $petugasGudang,
            'nip_petugas_gudang' => $nipPetugasGudang,
            'keterangan'         => $request->keterangan,
        ]);

        if ($oldQuantity !== (int) $request->jumlah) {
            BahanQuantityHistory::create([
                'entry_type' => 'keluar',
                'entry_id' => $bahanKeluar->id,
                'old_quantity' => $oldQuantity,
                'new_quantity' => (int) $request->jumlah,
                'user_id' => auth()->user()->getKey(),
            ]);
        }

        if ($bahanKeluar->transaksi_bahan_id) {
            TransaksiBahanKeluar::where('id', $bahanKeluar->transaksi_bahan_id)->update([
                'instruktur'         => $request->instruktur,
                'nip_instruktur'     => $request->nip_instruktur,
                'petugas_gudang'     => $petugasGudang,
                'nip_petugas_gudang' => $nipPetugasGudang,
            ]);
        }
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengupdate Data Keluar Bahan: ' . $bahan->nama_bahan . ' (ID: ' . $id . ')',
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('bahan-keluar.index')
            ->with('success', 'Data bahan keluar berhasil diupdate');
    }

    public function updateJumlah(Request $request, string $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:0',
        ]);

        $bahanKeluar = BahanKeluar::findOrFail($id);
        $newQuantity = (int) $request->jumlah;

        if ((int) $bahanKeluar->jumlah === $newQuantity) {
            return back()->with('success', 'Jumlah bahan keluar tidak berubah.');
        }

        $stokMasuk = BahanMasuk::where('paket_id', $bahanKeluar->paket_id)
            ->where('bahan_id', $bahanKeluar->bahan_id)
            ->sum(DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));
        $stokKeluarLain = BahanKeluar::where('paket_id', $bahanKeluar->paket_id)
            ->where('bahan_id', $bahanKeluar->bahan_id)
            ->where('id', '!=', $id)
            ->sum('jumlah');
        $stokTersedia = $stokMasuk - $stokKeluarLain;

        if ($newQuantity > $stokTersedia) {
            return back()
                ->withInput()
                ->withErrors(['jumlah' => "Stok tidak mencukupi. Stok tersedia: {$stokTersedia}"]);
        }

        DB::transaction(function () use ($id, $newQuantity) {
            $entry = BahanKeluar::whereKey($id)->lockForUpdate()->firstOrFail();
            $oldQuantity = (int) $entry->jumlah;

            if ($oldQuantity !== $newQuantity) {
                $entry->update(['jumlah' => $newQuantity]);
                BahanQuantityHistory::create([
                    'entry_type' => 'keluar',
                    'entry_id' => $entry->id,
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $newQuantity,
                    'user_id' => auth()->user()->getKey(),
                ]);
            }
        });

        return back()->with('success', 'Jumlah bahan keluar berhasil diperbarui dan riwayatnya tersimpan.');
    }

    public function destroy(string $id)
    {
        $bahanKeluar = BahanKeluar::findOrFail($id);
        $nama_bahan = $bahanKeluar->nama_bahan;
        
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Data Keluar Bahan: ' . $nama_bahan,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);    
        
        $bahanKeluar->delete();
        
        

        return redirect()->route('bahan-keluar.index')
            ->with('success', 'Data bahan keluar berhasil dihapus');
    }
    
    // FUNGSI EXPORT DOCX YANG SUDAH DISESUAIKAN DENGAN KERTAS F4 DAN 1 HALAMAN
    public function exportDocx(string $id)
{
    \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);

    $transaksi = TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan'])->find($id);

    if ($transaksi) {
        $relatedEntries = BahanKeluar::with([
            'gudang',
            'bahan.programPelatihan',
            'kejuruan',
            'paket'
        ])
            ->where('transaksi_bahan_id', $transaksi->id)
            ->get();

        $referenceEntry = $relatedEntries->first() ?? new BahanKeluar([
            'kode_transaksi'     => $transaksi->kode_transaksi,
            'tanggal_keluar'     => $transaksi->tanggal_transaksi,
            'instruktur'         => $transaksi->instruktur,
            'nip_instruktur'     => $transaksi->nip_instruktur,
            'petugas_gudang'     => $transaksi->petugas_gudang,
            'nip_petugas_gudang' => $transaksi->nip_petugas_gudang,
            'mengetahui'         => $transaksi->mengetahui,
            'nip_mengetahui'     => $transaksi->nip_mengetahui,
            'kejuruan_id'        => $transaksi->kejuruan_id,
            'paket_id'           => $transaksi->paket_id,
            'status'             => $transaksi->status,
            'keterangan'         => $transaksi->keterangan,
        ]);
    } else {
        $referenceEntry = BahanKeluar::with([
            'gudang',
            'bahan.programPelatihan',
            'kejuruan',
            'paket'
        ])->findOrFail($id);

        if ($referenceEntry->transaksi_bahan_id) {
            $transaksi = TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan'])->find($referenceEntry->transaksi_bahan_id);
            $relatedEntries = BahanKeluar::with([
                'gudang',
                'bahan.programPelatihan',
                'kejuruan',
                'paket'
            ])
                ->where('transaksi_bahan_id', $referenceEntry->transaksi_bahan_id)
                ->get();
        } else {
            $relatedEntries = BahanKeluar::with([
                'gudang',
                'bahan.programPelatihan',
                'kejuruan',
                'paket'
            ])
                ->where('tanggal_keluar', $referenceEntry->tanggal_keluar)
                ->where('instruktur', $referenceEntry->instruktur)
                ->where('kejuruan_id', $referenceEntry->kejuruan_id)
                ->get();
        }
    }

    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $phpWord->setDefaultFontName('Arial');
    $phpWord->setDefaultFontSize(12);

    // --- PENGATURAN KERTAS F4 & MARGIN ---
    $section = $phpWord->addSection([
        'pageSizeW' => 12240,
        'pageSizeH' => 18720,
        'marginLeft' => 1134,
        'marginRight' => 1134,
        'marginTop' => 250,
        'marginBottom' => 200,
    ]);

    $noSpace = [
        'spaceAfter' => 0,
        'spaceBefore' => 0
    ];

    $centerNoSpace = [
        'alignment' => Jc::CENTER,
        'spaceAfter' => 0,
        'spaceBefore' => 0
    ];

    // --- KOP SURAT ---
    $headerTable = $section->addTable([
        'width' => 100 * 50,
        'unit' => 'pct',
        'cellMargin' => 0
    ]);

    $headerTable->addRow();

    $kopCell = $headerTable->addCell(10000, [
        'valign' => 'center'
    ]);

    $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
    if (!file_exists($kopPath)) {
        $kopPath = public_path('image/kop-new.png');
    }

    if (file_exists($kopPath)) {
        $kopCell->addImage($kopPath, [
            'width' => 500,
            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
        ]);
    } else {
        $kopCell->addText('File tidak ditemukan di: ' . $kopPath, [
            'color' => 'FF0000'
        ]);
    }

    // --- JUDUL SURAT ---
    $section->addText(
        'SURAT PENGELUARAN BAHAN',
        [
            'bold' => true,
            'underline' => 'single',
            'size' => 12
        ],
        [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
            'spaceBefore' => 0
        ]
    );

    // Nomor sejajar dengan awal tulisan SURAT PENGELUARAN BAHAN
    // Kalau masih kurang pas, ubah angka left: 3200 / 3300 / 3400
    $section->addText(
        'Nomor :',
        [
            'size' => 12
        ],
        [
            'alignment' => 'left',
            'spaceAfter' => 0,
            'spaceBefore' => 0,
            'indentation' => [
                'left' => 3350
            ]
        ]
    );

    $monthRoman = $referenceEntry->tanggal_keluar
        ? \App\Helpers\RomanHelper::toRoman(\Carbon\Carbon::parse($referenceEntry->tanggal_keluar)->month)
        : 'III';

    $year = $referenceEntry->tanggal_keluar
        ? \Carbon\Carbon::parse($referenceEntry->tanggal_keluar)->year
        : date('Y');

    $section->addTextBreak(1, [
        'size' => 10
    ]);

    // --- PARAGRAF PEMBUKA ---
    $section->addText(
        'Sehubungan akan dilaksanakan pelatihan PBK/PBL di BPVP Kendari, dengan ini kami Mengeluarkan barang digudang sebagai berikut :',
        [],
        [
            'alignment' => Jc::BOTH,
            'spaceAfter' => 100
        ]
    );

    // --- INFO PELATIHAN ---
    $infoTable = $section->addTable([
        'cellMargin' => 0
    ]);

    $infoTable->addRow();
    $infoTable->addCell(2500)->addText('KEJURUAN', [], $noSpace);
    $infoTable->addCell(200)->addText(':', [], $noSpace);
    $infoTable->addCell(7300)->addText($referenceEntry->kejuruan->nama_kejuruan ?? '-', [], $noSpace);

    $infoTable->addRow();
    $infoTable->addCell(2500)->addText('PROGRAM PELATIHAN', [], $noSpace);
    $infoTable->addCell(200)->addText(':', [], $noSpace);
    $infoTable->addCell(7300)->addText(optional(optional($relatedEntries->first())->bahan)->programPelatihan->nama_program ?? '-', [], $noSpace);

    $infoTable->addRow();
    $infoTable->addCell(2500)->addText('PAKET / TAHAP', [], $noSpace);
    $infoTable->addCell(200)->addText(':', [], $noSpace);
    $infoTable->addCell(7300)->addText($referenceEntry->paket->nama_paket ?? '-', [], $noSpace);

    $infoTable->addRow();
    $infoTable->addCell(2500)->addText('TAHUN', [], $noSpace);
    $infoTable->addCell(200)->addText(':', [], $noSpace);
    $infoTable->addCell(7300)->addText((string) $year, [], $noSpace);

    $section->addTextBreak(1, [
        'size' => 10
    ]);

    // --- TABEL DATA BARANG ---
    $tableStyle = [
        'borderSize' => 6,
        'borderColor' => '000000',
        'cellMargin' => 45,
        'width' => 100 * 50,
        'unit' => 'pct'
    ];

    $phpWord->addTableStyle('MainTable', $tableStyle);

    $contentTable = $section->addTable('MainTable');

    $headerStyle = [
        'bold' => true,
        'size' => 8
    ];

    $dataStyle = [
        'size' => 9
    ];

    $headerCellBg = [
        'bgColor' => '5DADE2',
        'valign' => 'center'
    ];

    $contentTable->addRow(450);

    $contentTable->addCell(600, $headerCellBg)
        ->addText('NO', $headerStyle, $centerNoSpace);

    $contentTable->addCell(3200, $headerCellBg)
        ->addText('NAMA BARANG', $headerStyle, $centerNoSpace);

    $contentTable->addCell(2100, $headerCellBg)
        ->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);

    $contentTable->addCell(900, $headerCellBg)
        ->addText('JUMLAH', $headerStyle, $centerNoSpace);

    $contentTable->addCell(1500, $headerCellBg)
        ->addText('SISA BAHAN', $headerStyle, $centerNoSpace);

    $contentTable->addCell(1700, $headerCellBg)
        ->addText('KETERANGAN', $headerStyle, $centerNoSpace);

    foreach ($relatedEntries as $index => $entry) {
        $stokMasuk = BahanMasuk::where('paket_id', $entry->paket_id)
            ->where('bahan_id', $entry->bahan_id)
            ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));

        $stokKeluar = BahanKeluar::where('paket_id', $entry->paket_id)
            ->where('bahan_id', $entry->bahan_id)
            ->sum('jumlah');

        $sisaBahan = $stokMasuk - $stokKeluar;

        $contentTable->addRow(320);

        $contentTable->addCell(600, [
            'valign' => 'center'
        ])->addText((string) ($index + 1), $dataStyle, $centerNoSpace);

        $contentTable->addCell(3200, [
            'valign' => 'center'
        ])->addText($entry->nama_bahan ?? '-', $dataStyle, $noSpace);

        $contentTable->addCell(2100, [
            'valign' => 'center'
        ])->addText(optional($entry->bahan)->spesifikasi ?? '-', $dataStyle, $noSpace);

        $contentTable->addCell(900, [
            'valign' => 'center'
        ])->addText((string) $entry->jumlah, $dataStyle, $centerNoSpace);

        $contentTable->addCell(1500, [
            'valign' => 'center'
        ])->addText((string) $sisaBahan, $dataStyle, $centerNoSpace);

        $contentTable->addCell(1700, [
            'valign' => 'center'
        ])->addText('', $dataStyle, $noSpace);
    }

    $section->addTextBreak(1, [
        'size' => 10
    ]);

    $section->addText(
        'Demikianlah surat permintaan ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih',
        [],
        [
            'spaceAfter' => 100
        ]
    );

    $requestDate = null;

    foreach ($relatedEntries as $entry) {
        if (!empty($entry->keterangan)) {
            if (preg_match('/Permintaan ID:\s*(\d+)/', $entry->keterangan, $m)) {
                $req = \App\Models\PermintaanBahan::find($m[1]);

                if ($req) {
                    $requestDate = $req->created_at;
                    break;
                }
            }
        }
    }

    $signatureDate = \Carbon\Carbon::parse($requestDate ?? $referenceEntry->tanggal_keluar ?? now())
        ->locale('id')
        ->translatedFormat('d F Y');

    $namaPenerima = $referenceEntry->instruktur ?: ($transaksi->instruktur ?? 'xxxx');
    $rawNipPenerima = $referenceEntry->nip_instruktur ?: ($transaksi->nip_instruktur ?? '19910122 202012 2 016');
    $nipPenerimaText = !empty($rawNipPenerima)
        ? (str_starts_with(strtoupper(trim($rawNipPenerima)), 'NIP') ? trim($rawNipPenerima) : 'NIP ' . trim($rawNipPenerima))
        : 'NIP 19910122 202012 2 016';

    $namaPetugas = $referenceEntry->petugas_gudang ?: ($transaksi->petugas_gudang ?? 'Yuslan, S.T');
    $rawNipPetugas = $referenceEntry->nip_petugas_gudang ?: ($transaksi->nip_petugas_gudang ?? '19950408 202505 1 002');
    $nipPetugasText = !empty($rawNipPetugas)
        ? (str_starts_with(strtoupper(trim($rawNipPetugas)), 'NIP') ? trim($rawNipPetugas) : 'NIP. ' . trim($rawNipPetugas))
        : 'NIP. 19950408 202505 1 002';

    $namaMengetahui = $referenceEntry->mengetahui ?: ($transaksi->mengetahui ?? 'Anshari, S.Sos., M.Ak');
    $rawNipMengetahui = $referenceEntry->nip_mengetahui ?: ($transaksi->nip_mengetahui ?? '19770731 200312 1 007');
    $nipMengetahuiText = !empty($rawNipMengetahui)
        ? (str_starts_with(strtoupper(trim($rawNipMengetahui)), 'NIP') ? trim($rawNipMengetahui) : 'NIP. ' . trim($rawNipMengetahui))
        : 'NIP. 19770731 200312 1 007';

    // --- BAGIAN TANDA TANGAN (3 TEMPAT TTD & TEMPLATE TTD) ---
    // Menggunakan 1 tabel terpadu dengan cantSplit & keepNext agar tidak terpotong terpisah halaman dan dinamis mengikuti ke atas
    $section->addTextBreak(1, [
        'size' => 10
    ]);

    $sigTable = $section->addTable([
        'width' => 100 * 50,
        'unit' => 'pct',
        'cellMargin' => 0
    ]);

    $keepCenterNoSpace = [
        'alignment' => Jc::CENTER,
        'spaceAfter' => 0,
        'spaceBefore' => 0,
        'keepNext' => true,
    ];

    $rowOpt = ['cantSplit' => true];

    // Baris 1: Tanggal Kendari
    $sigTable->addRow(null, $rowOpt);
    $sigTable->addCell(5000)->addText('', [], $keepCenterNoSpace);
    $sigTable->addCell(5000)->addText("Kendari, $signatureDate", ['size' => 12], $keepCenterNoSpace);

    // Baris 2: Jabatan
    $sigTable->addRow(null, $rowOpt);
    $sigTable->addCell(5000)->addText('Penerima Barang', ['size' => 12], $keepCenterNoSpace);
    $sigTable->addCell(5000)->addText('Petugas Gudang', ['size' => 12], $keepCenterNoSpace);

    // Style Paragraph TTE / Posisi Tanda Tangan Digital
    // Pengaturan indentasi & alignment agar posisi TTE bisa digeser sesuai kebutuhan:
    $pStyleTtdPenerima = [
        'alignment'   => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
        'indentation' => ['left' => 900], // Ubah nilai 'left' jika ingin menggeser ke kanan
        'keepNext'    => true,
    ];

    $pStyleTTE = [
        'alignment'   => \PhpOffice\PhpWord\SimpleType\Jc::CENTER, 
        'indentation' => ['left' => 900], // Geser ke kanan (700 twip = ~1.2 cm)
        'keepNext'    => true,
        // 'spaceAfter'  => 120, // Spasi bawah paragraf TTE (120 twip = ~6pt)
        // 'spaceBefore' => 120, // Spasi atas paragraf TTE
    ];

    $pStyleTtdMengetahui = [
        'alignment'   => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
        'indentation' => ['left' => 900], // Ubah nilai 'left' jika ingin menggeser ke kanan
        'keepNext'    => true,
    ];
    

    // Baris 3: Placeholder TTD Digital (${ttd_pengirim2} & ${ttd_pengirim1})
    // Menggunakan tinggi fleksibel (atLeast 1200 twip) agar tidak terpotong saat diberi addTextBreak
    $sigTable->addRow(1200, ['cantSplit' => true]);
    $cellTtdPenerima = $sigTable->addCell(5000, ['valign' => 'center']);
    $cellTtdPenerima->addTextBreak(2, [], ['spaceAfter' => 50]);
    $cellTtdPenerima->addText('${ttd_pengirim2}', ['size' => 11], $pStyleTtdPenerima);
    $cellTtdPenerima->addTextBreak(2, [], ['spaceAfter' => 50]);

    $cellTtdPetugas = $sigTable->addCell(5000, ['valign' => 'center']);
    $cellTtdPetugas->addTextBreak(2, [], ['spaceAfter' => 50]);
    $cellTtdPetugas->addText('${ttd_pengirim1}', ['size' => 11], $pStyleTTE);
    $cellTtdPetugas->addTextBreak(2, [], ['spaceAfter' => 50]);

    // Baris 4: Nama & NIP
    $sigTable->addRow(null, $rowOpt);
    $cellNamaPenerima = $sigTable->addCell(5000);
    $cellNamaPenerima->addText($namaPenerima, ['size' => 12], $keepCenterNoSpace);
    $cellNamaPenerima->addText($nipPenerimaText, ['size' => 12], $keepCenterNoSpace);

    $cellNamaPetugas = $sigTable->addCell(5000);
    $cellNamaPetugas->addText($namaPetugas, ['size' => 12], $keepCenterNoSpace);
    $cellNamaPetugas->addText($nipPetugasText, ['size' => 12], $keepCenterNoSpace);

    // Baris 5: Spasi vertikal sebelum Mengetahui
    $sigTable->addRow(300, ['exactHeight' => true, 'cantSplit' => true]);
    $cellGap = $sigTable->addCell(10000, ['gridSpan' => 2]);
    $cellGap->addText('', [], $keepCenterNoSpace);

    // Baris 6: Mengetahui
    $sigTable->addRow(null, $rowOpt);
    $cellMeng = $sigTable->addCell(10000, ['gridSpan' => 2]);
    $cellMeng->addText('Mengetahui,', ['size' => 12], $keepCenterNoSpace);

    // Baris 7: Placeholder TTD Mengetahui (${ttd_pengirim3})
    $sigTable->addRow(1200, ['cantSplit' => true]);
    $cellTtd3 = $sigTable->addCell(10000, ['gridSpan' => 2, 'valign' => 'center']);
    $cellTtd3->addTextBreak(2, [], ['spaceAfter' => 50]);
    $cellTtd3->addText('${ttd_pengirim3}', ['size' => 11], $pStyleTtdMengetahui);
    $cellTtd3->addTextBreak(2, [], ['spaceAfter' => 50]);

    // Baris 8: Nama & NIP Mengetahui
    $sigTable->addRow(null, $rowOpt);
    $cellBawahMeng = $sigTable->addCell(10000, ['gridSpan' => 2]);
    $cellBawahMeng->addText($namaMengetahui, ['size' => 12], $keepCenterNoSpace);
    $cellBawahMeng->addText($nipMengetahuiText, ['size' => 12], $centerNoSpace);

    // --- OUTPUT KE BROWSER ---
    $filename = 'Surat_Pengeluaran_Barang_' . date('Y-m-d_H-i-s') . '.docx';

    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');

    return response()->streamDownload(function () use ($writer) {
        $writer->save('php://output');
    }, $filename, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ]);
}


    public function exportPdf(string $id)
{
    $transaksi = TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan'])->find($id);

    if ($transaksi) {
        $relatedEntries = BahanKeluar::with([
            'gudang',
            'bahan.programPelatihan',
            'kejuruan',
            'paket'
        ])
            ->where('transaksi_bahan_id', $transaksi->id)
            ->get();

        $referenceEntry = $relatedEntries->first() ?? new BahanKeluar([
            'kode_transaksi'     => $transaksi->kode_transaksi,
            'tanggal_keluar'     => $transaksi->tanggal_transaksi,
            'instruktur'         => $transaksi->instruktur,
            'nip_instruktur'     => $transaksi->nip_instruktur,
            'petugas_gudang'     => $transaksi->petugas_gudang,
            'nip_petugas_gudang' => $transaksi->nip_petugas_gudang,
            'mengetahui'         => $transaksi->mengetahui,
            'nip_mengetahui'     => $transaksi->nip_mengetahui,
            'kejuruan_id'        => $transaksi->kejuruan_id,
            'paket_id'           => $transaksi->paket_id,
            'status'             => $transaksi->status,
            'keterangan'         => $transaksi->keterangan,
        ]);
    } else {
        $referenceEntry = BahanKeluar::with([
            'gudang',
            'bahan.programPelatihan',
            'kejuruan',
            'paket'
        ])->findOrFail($id);

        if ($referenceEntry->transaksi_bahan_id) {
            $transaksi = TransaksiBahanKeluar::with(['kejuruan', 'paket.programPelatihan'])->find($referenceEntry->transaksi_bahan_id);
            $relatedEntries = BahanKeluar::with([
                'gudang',
                'bahan.programPelatihan',
                'kejuruan',
                'paket'
            ])
                ->where('transaksi_bahan_id', $referenceEntry->transaksi_bahan_id)
                ->get();
        } else {
            $relatedEntries = BahanKeluar::with([
                'gudang',
                'bahan.programPelatihan',
                'kejuruan',
                'paket'
            ])
                ->where('tanggal_keluar', $referenceEntry->tanggal_keluar)
                ->where('instruktur', $referenceEntry->instruktur)
                ->where('kejuruan_id', $referenceEntry->kejuruan_id)
                ->get();
        }
    }

    // --- KOP SAMA DENGAN WORD ---
    $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
    if (!file_exists($kopPath)) {
        $kopPath = public_path('image/kop-new.png');
    }

    $kopBase64 = null;

    if (file_exists($kopPath)) {
        $type = pathinfo($kopPath, PATHINFO_EXTENSION);
        $data = file_get_contents($kopPath);
        $kopBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    }

    // --- TTD SAMA DENGAN WORD ---
    $ttdPath = '/home/bpvpkendari/public_html/inventaris-update/image/TTD.png';
    if (!file_exists($ttdPath)) {
        $ttdPath = public_path('image/TTD.png');
    }

    $ttdBase64 = null;

    if (file_exists($ttdPath)) {
        $typeTtd = pathinfo($ttdPath, PATHINFO_EXTENSION);
        $dataTtd = file_get_contents($ttdPath);
        $ttdBase64 = 'data:image/' . $typeTtd . ';base64,' . base64_encode($dataTtd);
    }

    // --- TAHUN ---
    $year = $referenceEntry->tanggal_keluar
        ? \Carbon\Carbon::parse($referenceEntry->tanggal_keluar)->year
        : date('Y');

    // --- TANGGAL TANDA TANGAN ---
    $requestDate = null;

    foreach ($relatedEntries as $entry) {
        if (!empty($entry->keterangan)) {
            if (preg_match('/Permintaan ID:\s*(\d+)/', $entry->keterangan, $m)) {
                $req = \App\Models\PermintaanBahan::find($m[1]);

                if ($req) {
                    $requestDate = $req->created_at;
                    break;
                }
            }
        }
    }

    $signatureDate = \Carbon\Carbon::parse($requestDate ?? $referenceEntry->tanggal_keluar ?? now())
        ->locale('id')
        ->translatedFormat('d F Y');

    // --- HITUNG SISA BAHAN ---
    foreach ($relatedEntries as $entry) {
        $stokMasuk = BahanMasuk::where('paket_id', $entry->paket_id)
            ->where('bahan_id', $entry->bahan_id)
            ->sum(\Illuminate\Support\Facades\DB::raw('jumlah + COALESCE(sisa_peralihan, 0)'));

        $stokKeluar = BahanKeluar::where('paket_id', $entry->paket_id)
            ->where('bahan_id', $entry->bahan_id)
            ->sum('jumlah');

        $entry->sisa_bahan = $stokMasuk - $stokKeluar;
    }

    $pdf = Pdf::loadView('bahan_keluar.pdf', compact(
        'relatedEntries',
        'referenceEntry',
        'transaksi',
        'kopBase64',
        'ttdBase64',
        'year',
        'signatureDate'
    ));

    // Ukuran F4/Folio: 8.5 x 13 inch
    $pdf->setPaper([0, 0, 612, 936], 'portrait');

    return $pdf->download('surat_pengeluaran_barang_' . date('Y-m-d_H-i-s') . '.pdf');
}

    /**
     * Display a listing of BahanKeluar transactions awaiting verification.
     */
    public function verifikasiIndex(Request $request)
    {
        $query = BahanKeluar::with(['gudang', 'bahan', 'kejuruan', 'paket', 'bahan.programPelatihan'])
            ->where('status', 'menunggu'); // Filter for pending status

        // Optional: Add filtering options similar to the main index if needed
        if ($request->has('kejuruan_id') && $request->kejuruan_id != '') {
            $query->where('kejuruan_id', $request->kejuruan_id);
        }
        // ... (other filters if desired, e.g., program_pelatihan_id, paket_id) ...

        $bahanKeluarUntukVerifikasi = $query->latest()->paginate(10);
        $kejuruanList = Kejuruan::all(); // Needed for filters in the view

        return view('bahan_keluar.verifikasi', compact('bahanKeluarUntukVerifikasi', 'kejuruanList'));
    }

    /**
     * Update the status of a specific BahanKeluar transaction.
     */
    public function updateStatus(Request $request, BahanKeluar $bahanKeluar)
    {
        $request->validate([
            'status' => 'required|in:disetujui,ditolak', // Only allow these two statuses
        ]);

        // Check if the current status is 'menunggu' before updating
        if ($bahanKeluar->status !== 'menunggu') {
            return redirect()->back()->withErrors(['status' => 'Status tidak dapat diubah karena bukan "menunggu".']);
        }

        $bahanKeluar->status = $request->status;
        $bahanKeluar->save();
        
         \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Verifikasi Bahan Keluar (' . $request->status . '): ' . $bahanKeluar->nama_bahan,
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('bahan-keluar.verifikasi.index')
            ->with('success', 'Status transaksi bahan keluar berhasil diperbarui.');
    }
}
