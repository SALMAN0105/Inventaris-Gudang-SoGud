<?php

namespace App\Http\Controllers;

use App\Models\PermintaanBahan;
use App\Models\Bahan;
use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PermintaanBahanController extends Controller
{
    public function index()
    {
        $permintaanBahan = PermintaanBahan::with(['bahan', 'user'])
            ->when(Auth::user()->role !== 'admin', function ($query) {
                return $query->where('user_id', Auth::user()->id);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('permintaan-bahan.index', compact('permintaanBahan'));
    }

    public function create()
    {
        // Only employees can create requests
        if (auth()->user()->role !== 'instruktur') {
            abort(403, 'Unauthorized');
        }
        
        $user = auth()->user();
        
        $query = Bahan::query();
        
        // Filter by user's kejuruan and program pelatihan if available
        if($user->kejuruan_id) {
            $query->where('kejuruan_id', $user->kejuruan_id);
        }
        
        if($user->program_pelatihan_id) {
            $query->where('program_pelatihan_id', $user->program_pelatihan_id);
        }
        
        // If user has specific paket assigned, filter by that too
        if($user->paket_id) {
            $query->where('paket_id', $user->paket_id);
        }
        
        $bahans = $query->get();
        
        // Get kejuruan list for the filters
        $kejuruanList = \App\Models\Kejuruan::all();
        
        return view('permintaan-bahan.create', compact('bahans', 'kejuruanList'));
    }

    public function store(Request $request)
    {
        // Only employees can create requests
        if (Auth::user()->role !== 'instruktur') {
            abort(403, 'Unauthorized');
        }
        
        $request->validate([
            'keterangan' => 'nullable|string|max:255',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'required|string|max:255',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $materials = $request->input('materials');
        
        if (empty($materials)) {
            return redirect()->back()->withErrors(['materials' => 'Silakan pilih setidaknya satu bahan.']);
        }

        $user = Auth::user();
        $successCount = 0;

        // Handle image upload
        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambar->storeAs('public/permintaan_bahan', $gambarName);
            $gambarPath = 'permintaan_bahan/' . $gambarName;
        }

        foreach ($materials as $materialData) {
            if (isset($materialData['bahan_id']) && isset($materialData['jumlah'])) {
                $request->validate([
                    'materials.*.jumlah' => 'required|integer|min:1',
                ]);

                $bahan = Bahan::findOrFail($materialData['bahan_id']);
                
                // Dapatkan satuan dari bahan
                $satuan = $bahan->satuan;

                PermintaanBahan::create([
                    'user_id' => $user->id,
                    'bahan_id' => $materialData['bahan_id'],
                    'jumlah' => $materialData['jumlah'],
                    'satuan' => $satuan,
                    'keterangan' => $request->keterangan,
                    'status' => 'menunggu',
                    'tanggal_keluar' => $request->tanggal_keluar,
                    'instruktur' => $request->instruktur,
                    'gambar' => $gambarPath,
                ]);
                
                $successCount++;
            }
        }

        if ($successCount > 0) {
            return redirect()->route('permintaan-bahan.index')->with('success', 'Permintaan bahan berhasil diajukan (' . $successCount . ' item). Mohon tunggu persetujuan dari administrator.');
        } else {
            return redirect()->back()->withErrors(['materials' => 'Gagal membuat permintaan bahan.']);
        }
    }

    public function show(PermintaanBahan $permintaanBahan)
    {
        // Hanya pemilik permintaan atau admin yang bisa melihat
        if (Auth::user()->role !== 'admin' && $permintaanBahan->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized');
        }

        return view('permintaan-bahan.show', compact('permintaanBahan'));
    }

    // Fungsi untuk admin menyetujui atau menolak permintaan
    public function updateStatus(Request $request, PermintaanBahan $permintaanBahan)
    {
        // Only admin can update status
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'status' => 'required|in:disetujui,ditolak',
        ]);

        try {
            return DB::transaction(function () use ($request, $permintaanBahan) {
        // Jika status berubah dari disetujui ke ditolak, update status bahan_keluar terkait
        if ($permintaanBahan->status === 'disetujui' && $request->status === 'ditolak') {
            // Update status entri terkait di bahan_keluar jika ada (berdasarkan permintaan_bahan_id di kolom keterangan)
            $existingBahanKeluar = \App\Models\BahanKeluar::where('keterangan', 'LIKE', '%Permintaan ID: ' . $permintaanBahan->id . '%')
                             ->first();
            
            if ($existingBahanKeluar) {
                $existingBahanKeluar->update([
                    'status' => 'ditolak',
                    'keterangan' => $existingBahanKeluar->keterangan . ' (Related request rejected on ' . now() . ')'
                ]);
            }
        }
        
        // Jika status berubah dari ditolak ke disetujui, buat atau update bahan_keluar terkait
        if ($permintaanBahan->status === 'ditolak' && $request->status === 'disetujui') {
            // Periksa apakah sudah ada bahan_keluar terkait dengan status ditolak
            $existingBahanKeluar = \App\Models\BahanKeluar::where('keterangan', 'LIKE', '%Permintaan ID: ' . $permintaanBahan->id . '%')
                             ->first();
            
            if ($existingBahanKeluar) {
                // Update status menjadi disetujui
                $existingBahanKeluar->update([
                    'status' => 'disetujui',
                    'tanggal_keluar' => now(),
                    'keterangan' => str_replace('(Related request rejected', '(Related request approved', $existingBahanKeluar->keterangan)
                ]);
            } else {
                // Buat entri baru karena sebelumnya mungkin dihapus
                $bahan = $permintaanBahan->bahan;
                StokGuard::pastikanKeluarBahan($bahan, (int) $permintaanBahan->jumlah);
                
                $bahanKeluar = \App\Models\BahanKeluar::create([
                    'gudang_id' => $bahan->gudang_id,
                    'kejuruan_id' => $bahan->kejuruan_id,
                    'bahan_id' => $bahan->id,
                    'paket_id' => $bahan->paket_id,
                    'nama_bahan' => $bahan->nama_bahan,
                    'jumlah' => $permintaanBahan->jumlah,
                    'tanggal_keluar' => now(),
                    'instruktur' => Auth::user()->name,
                    'gambar' => null,
                    'keterangan' => 'Dibuat dari permintaan bahan. Permintaan ID: ' . $permintaanBahan->id . '. ' . $permintaanBahan->keterangan,
                    'status' => 'disetujui',
                ]);
            }
        }

        $permintaanBahan->update([
            'status' => $request->status,
            'approved_by' => Auth::user()->id,
            'tanggal_disetujui' => $request->status === 'disetujui' ? now() : null,
        ]);

        // Jika permintaan disetujui, buat entri di bahan_keluar
        $exportId = null;

        if ($request->status === 'disetujui') {
            // Ambil data bahan yang diminta
            $bahan = $permintaanBahan->bahan;

            $keluarTerkait = \App\Models\BahanKeluar::where('keterangan', 'LIKE', '%Permintaan ID: ' . $permintaanBahan->id . '%')
                             ->first();
            if ($keluarTerkait) {
                // Sudah ada bahan keluar dari persetujuan sebelumnya:
                // hidupkan lagi, jangan buat dobel dan jangan kurangi stok lagi.
                $keluarTerkait->update(['status' => 'disetujui', 'tanggal_keluar' => now()]);
                $exportId = $keluarTerkait->id;
            } else {
            StokGuard::pastikanKeluarBahan($bahan, (int) $permintaanBahan->jumlah);
            
            // Buat entri baru di bahan_keluar
            $bahanKeluar = \App\Models\BahanKeluar::create([
                'gudang_id' => $bahan->gudang_id,
                'kejuruan_id' => $bahan->kejuruan_id,
                'bahan_id' => $bahan->id,
                'paket_id' => $bahan->paket_id, // Gunakan paket dari bahan
                'nama_bahan' => $bahan->nama_bahan,
                'jumlah' => $permintaanBahan->jumlah,
                'tanggal_keluar' => now(),
                'instruktur' => Auth::user()->name, // Administrator yang menyetujui
                'gambar' => null, // Tidak ada gambar untuk permintaan otomatis
                'keterangan' => 'Dibuat dari permintaan bahan. Permintaan ID: ' . $permintaanBahan->id . '. ' . $permintaanBahan->keterangan,
                'status' => 'disetujui', // Set status sesuai kebutuhan
            ]);
            $exportId = $bahanKeluar->id;
            
            // Hubungkan permintaan_bahan dengan bahan_keluar yang dibuat
            // Update keterangan untuk mencakup ID bahan_keluar juga
            $permintaanBahan->update([
                'keterangan' => $permintaanBahan->keterangan . ' (Linked to Distribution ID: ' . $bahanKeluar->id . ')'
            ]);
            }
        }
        
        // Jika permintaan ditolak dan sebelumnya disetujui, perbarui status bahan_keluar terkait
        if ($request->status === 'ditolak' && $permintaanBahan->status === 'disetujui') {
            // Update status entri terkait di bahan_keluar jika ada
            $existingBahanKeluar = \App\Models\BahanKeluar::where('keterangan', 'LIKE', '%Permintaan ID: ' . $permintaanBahan->id . '%')
                             ->first();
            
            if ($existingBahanKeluar) {
                $existingBahanKeluar->update([
                    'status' => 'ditolak',
                    'keterangan' => $existingBahanKeluar->keterangan . ' (Related request rejected)'
                ]);
            }
        }

        return redirect()->route('permintaan-bahan.verifikasi')
            ->with('success', 'Status permintaan bahan berhasil diperbarui.')
            ->with('export_docx_id', $exportId);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function verifikasi()
    {
        // Only admin can access this page
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        // Get all pending requests with related data
        $permintaanBahan = PermintaanBahan::with(['user', 'bahan.kejuruan', 'bahan.programPelatihan', 'bahan.paket'])
            ->where('status', 'menunggu')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Group pending requests by instructor for batch actions
        // PERBAIKAN: Gunakan koleksi yang aman
        $pendingItems = PermintaanBahan::with(['bahan.kejuruan', 'bahan.programPelatihan', 'bahan.paket'])
            ->where('status', 'menunggu')
            ->get();
            
        // Pastikan instruktur tidak null saat di group
        $groupsByInstruktur = $pendingItems->groupBy(function ($item) {
            return $item->instruktur ?? 'Tanpa Instruktur';
        });

        // Get statistics for all requests
        $stats =[
            'menunggu' => PermintaanBahan::where('status', 'menunggu')->count(),
            'disetujui' => PermintaanBahan::where('status', 'disetujui')->count(),
            'ditolak' => PermintaanBahan::where('status', 'ditolak')->count(),
            'total' => PermintaanBahan::count(),
        ];

        // History data for deletion
        $riwayat = PermintaanBahan::with(['user', 'bahan.kejuruan', 'bahan.programPelatihan', 'bahan.paket'])
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'riwayat_page');
        
        return view('permintaan-bahan.verifikasi', compact('permintaanBahan', 'stats', 'groupsByInstruktur', 'riwayat'));
    }

    /**
     * Batch update status for all pending Permintaan Bahan.
     */
    public function updateBatchStatus(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'status' => 'required|in:disetujui,ditolak',
        ]);

        $pending = PermintaanBahan::with('bahan')->where('status', 'menunggu')->get();
        $firstExportId = null;
        try {
            return DB::transaction(function () use ($request, $pending, $firstExportId) {
                if ($request->status === 'disetujui') {
                    $this->pastikanStokPermintaanCukup($pending);
                }

        foreach ($pending as $permintaan) {
            $permintaan->update([
                'status' => $request->status,
                'approved_by' => Auth::user()->id,
                'tanggal_disetujui' => $request->status === 'disetujui' ? now() : null,
            ]);

            if ($request->status === 'disetujui') {
                $bahan = $permintaan->bahan;
                if ($bahan) {
                    $created = \App\Models\BahanKeluar::create([
                        'gudang_id' => $bahan->gudang_id,
                        'kejuruan_id' => $bahan->kejuruan_id,
                        'bahan_id' => $bahan->id,
                        'paket_id' => $bahan->paket_id,
                        'nama_bahan' => $bahan->nama_bahan,
                        'jumlah' => $permintaan->jumlah,
                        'tanggal_keluar' => now(),
                        'instruktur' => Auth::user()->name,
                        'gambar' => null,
                        'keterangan' => 'Dibuat dari batch verifikasi permintaan bahan. Permintaan ID: ' . $permintaan->id . '. ' . ($permintaan->keterangan ?? ''),
                        'status' => 'disetujui',
                    ]);
                    if (!$firstExportId) {
                        $firstExportId = $created->id;
                    }
                }
            }
        }

        return redirect()->route('permintaan-bahan.verifikasi')
            ->with('success', 'Semua permintaan menunggu telah diperbarui.')
            ->with('export_docx_id', $firstExportId);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Approve all pending requests for the given instructor and provide export link.
     */
    public function approveByInstruktur(Request $request, string $instruktur)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $pending = PermintaanBahan::with('bahan')
            ->where('status', 'menunggu')
            ->where('instruktur', $instruktur)
            ->get();

        $firstExportId = null;

        try {
            return DB::transaction(function () use ($pending, $instruktur, $firstExportId) {
                $this->pastikanStokPermintaanCukup($pending);

        foreach ($pending as $permintaan) {
            $permintaan->update([
                'status' => 'disetujui',
                'approved_by' => Auth::user()->id,
                'tanggal_disetujui' => now(),
            ]);

            $bahan = $permintaan->bahan;
            if ($bahan) {
                $created = \App\Models\BahanKeluar::create([
                    'gudang_id' => $bahan->gudang_id,
                    'kejuruan_id' => $bahan->kejuruan_id,
                    'bahan_id' => $bahan->id,
                    'paket_id' => $bahan->paket_id,
                    'nama_bahan' => $bahan->nama_bahan,
                    'jumlah' => $permintaan->jumlah,
                    'tanggal_keluar' => now(),
                    'instruktur' => $instruktur,
                    'gambar' => null,
                    'keterangan' => 'Dibuat dari verifikasi instruktur ' . $instruktur . '. Permintaan ID: ' . $permintaan->id . '. ' . ($permintaan->keterangan ?? ''),
                    'status' => 'disetujui',
                ]);
                if (!$firstExportId) {
                    $firstExportId = $created->id;
                }
            }
        }

        return redirect()->route('permintaan-bahan.verifikasi')
            ->with('success', 'Semua permintaan oleh instruktur ' . $instruktur . ' telah disetujui.')
            ->with('export_docx_id', $firstExportId);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** Tolak persetujuan batch bila total permintaan per bahan melebihi stok. */
    private function pastikanStokPermintaanCukup($pending): void
    {
        $perBahan = [];
        foreach ($pending as $permintaan) {
            if ($permintaan->bahan) {
                $perBahan[$permintaan->bahan->id] = ($perBahan[$permintaan->bahan->id] ?? 0) + (int) $permintaan->jumlah;
            }
        }
        foreach ($pending as $permintaan) {
            if ($permintaan->bahan && isset($perBahan[$permintaan->bahan->id])) {
                StokGuard::pastikanKeluarBahan($permintaan->bahan, $perBahan[$permintaan->bahan->id]);
                unset($perBahan[$permintaan->bahan->id]);
            }
        }
    }

    public function exportRequestDocxByInstruktur(string $instruktur)
    {
        $items = PermintaanBahan::with(['bahan.kejuruan', 'bahan.programPelatihan', 'user'])
            ->where('instruktur', $instruktur)
            ->where('status', 'menunggu')
            ->orderBy('created_at', 'desc')
            ->get();
            
        if ($items->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada permintaan menunggu untuk instruktur ini.');
        }

        // Filtering logic to group similar requests
        $latestWithTanggalKeluar = $items->filter(function ($i) {
            return !empty($i->tanggal_keluar);
        })->sortByDesc('tanggal_keluar')->first();

        if ($latestWithTanggalKeluar) {
            $targetTanggal = \Carbon\Carbon::parse($latestWithTanggalKeluar->tanggal_keluar)->toDateString();
            $targetKejuruanId = optional($latestWithTanggalKeluar->bahan)->kejuruan_id;
            $items = $items->filter(function ($i) use ($targetTanggal, $targetKejuruanId) {
                $sameDate = $i->tanggal_keluar && \Carbon\Carbon::parse($i->tanggal_keluar)->toDateString() === $targetTanggal;
                $sameKejuruan = optional($i->bahan)->kejuruan_id === $targetKejuruanId;
                return $sameDate && $sameKejuruan;
            });
        }

        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(12);
        
        // F4 / Folio Size
        $section = $phpWord->addSection([
            'pageSizeW' => 12240, 
            'pageSizeH' => 18720, 
            'marginLeft' => 1134,
            'marginRight' => 1134,
            'marginTop' => 800,
            'marginBottom' => 500,
        ]);

        $noSpace = ['spaceAfter' => 0, 'spaceBefore' => 0];
        $centerNoSpace = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER, 'spaceAfter' => 0, 'spaceBefore' => 0];

        // Header
        // --- KOP SURAT (MENGGUNAKAN GAMBAR KOP-NEW.PNG) ---
        $headerTable = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'cellMargin' => 0]);
        $headerTable->addRow();
        
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']);
        
        // Path ke folder: public_html/inventaris/image/kop-new.png
        // public_path() secara default mengarah ke folder public aplikasi Laravel
        // Ganti bagian ini:
        // $kopPath = public_path('inventaris/image/kop-new.png');
        
        // Menjadi ini (path absolut sesuai dengan struktur di server Anda):
        $kopPath = '/home/bpvpkendari/public_html/inventaris/image/kop-new.png';
        
        if(file_exists($kopPath)) {
            $kopCell->addImage($kopPath, [
                'width' => 500, 
                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
            ]);
        } else {
            $kopCell->addText('File tidak ditemukan di: ' . $kopPath, ['color' => 'FF0000']);
        }

        // Title
        $section->addText('SURAT PERMOHONAN PERMINTAAN BAHAN', ['bold' => true, 'underline' => 'single', 'size' => 12], $centerNoSpace);
        

        // Intro
        $section->addText('Sehubungan dengan kebutuhan alat tulis kantor untuk menunjang operasional BPVP KENDARI, kami mengajukan permintaan bahan dengan spesifikasi sebagai berikut:', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);

        // Content Table
        $tableStyle = [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 50,
            'width' => 100 * 50,
            'unit' => 'pct'
        ];
        $phpWord->addTableStyle('MainTable', $tableStyle);
        $contentTable = $section->addTable('MainTable');

        $headerStyle = ['bold' => true, 'size' => 9];
        $headerCellBg = ['bgColor' => 'E7E6E6', 'valign' => 'center']; 
        
        $contentTable->addRow(350, ['exactHeight' => true]);
        $contentTable->addCell(600, $headerCellBg)->addText('NO', $headerStyle, $centerNoSpace);
        $contentTable->addCell(3400, $headerCellBg)->addText('NAMA BAHAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(3000, $headerCellBg)->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('SATUAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('JUMLAH', $headerStyle, $centerNoSpace);

        $rowCount = 0;
        foreach ($items as $index => $item) {
            $contentTable->addRow(300);
            $contentTable->addCell(600, ['valign' => 'center'])->addText((string)($index + 1), [], $centerNoSpace);
            $contentTable->addCell(3400, ['valign' => 'center'])->addText(optional($item->bahan)->nama_bahan ?? '-', [], $noSpace);
            $contentTable->addCell(3000, ['valign' => 'center'])->addText(optional($item->bahan)->spesifikasi ?? '-', [], $noSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText(optional($item->bahan)->satuan ?? '-', [], $centerNoSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText((string)$item->jumlah, [], $centerNoSpace);
            $rowCount++;
        }

        // Fill up to 10 rows
        for ($i = $rowCount; $i < 10; $i++) {
            $contentTable->addRow(300);
            $contentTable->addCell(600)->addText((string)($i + 1), [], $centerNoSpace);
            $contentTable->addCell(3400)->addText('', [], $noSpace);
            $contentTable->addCell(3000)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
        }

        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Demikianlah surat permintaan ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih', [], ['spaceAfter' => 100]);

        // Determine submission date from requests (tanggal permintaan diajukan)
        $submissionCarbon = null;
        if ($items->isNotEmpty()) {
            $latest = $items->sortByDesc('created_at')->first();
            $submissionCarbon = \Carbon\Carbon::parse($latest->created_at);
        }
        if (!$submissionCarbon) {
            $submissionCarbon = \Carbon\Carbon::now();
        }
        $displayDate = $submissionCarbon->locale('id')->translatedFormat('j F Y');
        
        // Determine recipient (instruktur) from items
        $uniqueUsers = $items->pluck('user')->filter()->unique('id');
        $recipientName = '';
        $recipientNip = '';
        if ($uniqueUsers->count() === 1) {
            $recipient = $uniqueUsers->first();
            $recipientName = $recipient->name ?? '';
            $recipientNip = $recipient->nip ?? '';
        }

        // Signatures
        $sigTable = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'cellMargin' => 0]);
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $displayDate", [], $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Bahan', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Subkoordinator Bidang Penyelenggaraan Pelatihan Vokasi Dan Peningkatan Produktivitas', [], $centerNoSpace);

        $sigTable->addRow(700, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText($recipientName !== '' ? $recipientName : '................................', ['bold' => $recipientName !== '' ], $centerNoSpace);
        $sigTable->addCell(5000)->addText('La Ode Muhamad Safrudin, S.Kom.', ['bold' => true], $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText($recipientNip !== '' ? 'NIP. ' . $recipientNip : '', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('NIP. 19880211 201902 1 002', [], $centerNoSpace);

        $filename = 'SURAT_PERMINTAAN_BAHAN_' . date('Y-m-d_H-i-s') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);
    }
    
    /**
     * Export single user's request as DOCX using "Surat Permohonan Permintaan Bahan" template.
     */
    // ====================================================================================
    // FUNGSI 1: MENCETAK SURAT PERMOHONAN PERMINTAAN BAHAN (DAFTAR BARANG)
    // ====================================================================================
    public function exportSuratDocx($id)
    {
        $reference = PermintaanBahan::with(['bahan.kejuruan', 'bahan.programPelatihan', 'user'])->findOrFail($id);
        
        $items = PermintaanBahan::with(['bahan.kejuruan', 'bahan.programPelatihan', 'user'])
            ->where('user_id', $reference->user_id)
            ->where('status', 'menunggu')
            ->whereDate('tanggal_keluar', $reference->tanggal_keluar)
            ->orderBy('created_at', 'desc')
            ->get();
        
        if ($items->isEmpty()) {
            $items = collect([$reference]);
        }
        
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(12);
        
        $section = $phpWord->addSection([
            'pageSizeW' => 12240, 'pageSizeH' => 18720,
            'marginLeft' => 1134, 'marginRight' => 1134,
            'marginTop' => 800, 'marginBottom' => 500,
        ]);
        
        $noSpace = ['spaceAfter' => 0, 'spaceBefore' => 0];
        $centerNoSpace = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER, 'spaceAfter' => 0, 'spaceBefore' => 0];
        
        // ==========================================
        // DIBUAT STYLE TABEL TANPA BORDER UNTUK KOP & TTD
        // ==========================================
         $noBorderStyle = [
            'borderSize' => 0, 
            'borderTopSize' => 0,
            'borderBottomSize' => 0,
            'borderLeftSize' => 0,
            'borderRightSize' => 0,
            'borderColor' => 'FFFFFF', // Paksa warna putih
            'cellMargin' => 0,
            'borderInsideHSize' => 0, 
            'borderInsideVSize' => 0,
            'width' => 100 * 50, 
            'unit' => 'pct'
        ];
        $phpWord->addTableStyle('TableTanpaGaris', $noBorderStyle);
        
        // --- KOP SURAT MENGGUNAKAN STYLE TANPA GARIS ---
        $headerTable = $section->addTable('TableTanpaGaris');
        $headerTable->addRow();
        
        // HAPUS pengaturan borderSize di dalam addCell agar menggunakan style dari tabel utama
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']); 
        
        $kopPath = '/home/bpvpkendari/public_html/inventaris/image/kop-new.png';
        
        if(file_exists($kopPath)) {
            // Pastikan image tidak membawa pengaturan frame
            $kopCell->addImage($kopPath, [
                'width' => 500, 
                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
            ]);
        } else {
            $kopCell->addText('KOP SURAT TIDAK DITEMUKAN', ['color' => 'FF0000'], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
      
        // --- SELESAI KOP SURAT ---
        
        $section->addText('SURAT PERMOHONAN PERMINTAAN BAHAN', ['bold' => true, 'underline' => 'single', 'size' => 12], $centerNoSpace);
        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Sehubungan dengan kebutuhan alat tulis kantor untuk menunjang operasional BPVP KENDARI, kami mengajukan permintaan bahan dengan spesifikasi sebagai berikut:', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);
        
        // --- TABEL DAFTAR BARANG (YANG INI TETAP ADA GARIS HITAMNYA) ---
        $phpWord->addTableStyle('MainTablePB', ['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50, 'width' => 100 * 50, 'unit' => 'pct']);
        $contentTable = $section->addTable('MainTablePB');
        $headerStyle = ['bold' => true, 'size' => 9];
        $headerCellBg = ['bgColor' => 'E7E6E6', 'valign' => 'center'];
        
        $contentTable->addRow(350, ['exactHeight' => true]);
        $contentTable->addCell(600, $headerCellBg)->addText('NO', $headerStyle, $centerNoSpace);
        $contentTable->addCell(3400, $headerCellBg)->addText('NAMA BAHAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(3000, $headerCellBg)->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('SATUAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('JUMLAH', $headerStyle, $centerNoSpace);
        
        $rowCount = 0;
        foreach ($items as $index => $item) {
            $contentTable->addRow(300);
            $contentTable->addCell(600, ['valign' => 'center'])->addText((string)($index + 1), [], $centerNoSpace);
            $contentTable->addCell(3400, ['valign' => 'center'])->addText(optional($item->bahan)->nama_bahan ?? '-', [], $noSpace);
            $contentTable->addCell(3000, ['valign' => 'center'])->addText(optional($item->bahan)->spesifikasi ?? '-', [], $noSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText(optional($item->bahan)->satuan ?? '-', [], $centerNoSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText((string)$item->jumlah, [], $centerNoSpace);
            $rowCount++;
        }
        for ($i = $rowCount; $i < 10; $i++) {
            $contentTable->addRow(300);
            $contentTable->addCell(600)->addText((string)($i + 1), [], $centerNoSpace);
            $contentTable->addCell(3400)->addText('', [], $noSpace);
            $contentTable->addCell(3000)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
        }
        
        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Demikianlah surat permintaan ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih', [], ['spaceAfter' => 100]);
        
        $dateSource = $reference->tanggal_permintaan ? \Carbon\Carbon::parse($reference->tanggal_permintaan) : \Carbon\Carbon::parse($reference->created_at ?? now());
        $displayDate = $dateSource->locale('id')->translatedFormat('d F Y');
        
        // --- TANDA TANGAN MENGGUNAKAN STYLE TANPA GARIS ---
        $sigTable = $section->addTable('TableTanpaGaris'); // Memanggil style tanpa garis yang dibuat di atas
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $displayDate", [], $centerNoSpace);
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Bahan', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Subkoordinator Bidang Penyelenggaraan Pelatihan Vokasi Dan Peningkatan Produktivitas', [], $centerNoSpace);
        
        $sigTable->addRow(700, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');
        
        $sigTable->addRow();
        $recipientName = optional($reference->user)->name ?? '............................';
        $sigTable->addCell(5000)->addText($recipientName, ['bold' => true], $centerNoSpace);
        $sigTable->addCell(5000)->addText('La Ode Muhamad Safrudin, S.Kom.', ['bold' => true], $centerNoSpace);
        
        $sigTable->addRow();
        $recipientNip = optional($reference->user)->nip ? 'NIP. ' . $reference->user->nip : '';
        $sigTable->addCell(5000)->addText($recipientNip, [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('NIP. 19880211 201902 1 002', [], $centerNoSpace);
        
        $filename = 'SURAT_PERMINTAAN_BAHAN_' . date('Y-m-d_H-i-s') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }

    // ====================================================================================
    // FUNGSI 2: MENCETAK BUKTI PERMINTAAN BAHAN (DETAIL 1 BARANG)
    // ====================================================================================
    public function exportBuktiDocx($id)
    {
        $permintaanBahan = PermintaanBahan::with(['user', 'bahan', 'bahan.kejuruan', 'bahan.programPelatihan', 'bahan.paket'])->findOrFail($id);
        
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(11);
        
        $section = $phpWord->addSection([
            'pageSizeW' => 12240, 'pageSizeH' => 18720,
            'marginLeft' => 1134, 'marginRight' => 1134,
            'marginTop' => 800, 'marginBottom' => 500,
        ]);

        // ==========================================
        // 1. STYLE TABEL TANPA BORDER (PENTING!)
        // ==========================================
        $noBorderStyle = [
            'borderSize' => 0, 
            'borderColor' => 'FFFFFF', // Paksa warna putih agar hilang
            'cellMargin' => 0,
            'borderInsideHSize' => 0, 
            'borderInsideVSize' => 0
        ];
        $phpWord->addTableStyle('NoBorderTable', $noBorderStyle);

        // ==========================================
        // 2. KOP SURAT
        // ==========================================
        $headerTable = $section->addTable('NoBorderTable');
        $headerTable->addRow();
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']);
        
        $kopPath = '/home/bpvpkendari/public_html/inventaris/image/kop-new.png';
        if (file_exists($kopPath)) {
            $kopCell->addImage($kopPath, ['width' => 500, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        } else {
            $kopCell->addText('KOP SURAT TIDAK DITEMUKAN', ['color' => 'FF0000'], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
       

        // ==========================================
        // 3. JUDUL SURAT
        // ==========================================
        $section->addText('BUKTI PERMINTAAN BAHAN', ['bold' => true, 'size' => 12, 'underline' => 'single'], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
      

        // ==========================================
        // 4. INFO PERMINTAAN (TIDAK ADA GARIS)
        // ==========================================
        $phpWord->addTableStyle('InfoTable', [
            'borderSize' => 0, 'borderColor' => 'FFFFFF', 
            'cellMargin' => 30, 'borderInsideHSize' => 0, 'borderInsideVSize' => 0,
            'width' => 100 * 50, 'unit' => 'pct'
        ]);
        $info = $section->addTable('InfoTable');
        
        $fields = [
            ['ID Permintaan', $permintaanBahan->id, 'Tanggal', \Carbon\Carbon::parse($permintaanBahan->tanggal_permintaan)->translatedFormat('d F Y')],
            ['Nama Pegawai', $permintaanBahan->user->name ?? '-', 'Status', ucfirst($permintaanBahan->status)],
            ['Nama Bahan', $permintaanBahan->bahan->nama_bahan ?? '-', 'Jumlah', $permintaanBahan->jumlah . ' ' . $permintaanBahan->satuan],
            ['Kejuruan', $permintaanBahan->bahan->kejuruan->nama_kejuruan ?? '-', 'Program', $permintaanBahan->bahan->programPelatihan->nama_program ?? '-'],
            ['Paket', $permintaanBahan->bahan->paket->nama_paket ?? '-', 'Tgl Keluar', $permintaanBahan->tanggal_keluar ? \Carbon\Carbon::parse($permintaanBahan->tanggal_keluar)->translatedFormat('d F Y') : '-']
        ];

        // Pengaturan lebar kolom agar titik dua (:) sejajar rapi
        foreach ($fields as $f) {
            $info->addRow();
            $info->addCell(2000)->addText($f[0], ['bold' => true]); // Label Kiri
            $info->addCell(200)->addText(':');                      // Titik dua
            $info->addCell(3500)->addText($f[1]);                   // Isi Kiri
            $info->addCell(1500)->addText($f[2], ['bold' => true]); // Label Kanan
            $info->addCell(200)->addText(':');                      // Titik dua
            $info->addCell(2600)->addText($f[3]);                   // Isi Kanan
        }

        $section->addTextBreak(1);
        
        // ==========================================
        // 5. TABEL DETAIL BARANG (INI ADA GARISNYA)
        // ==========================================
        $tableStyle = [
            'borderSize' => 6, 
            'borderColor' => '000000', 
            'cellMargin' => 80,
            'width' => 100 * 50, 
            'unit' => 'pct'
        ];
        $phpWord->addTableStyle('DetailTable', $tableStyle);
        $table = $section->addTable('DetailTable');
        
        $table->addRow();
        $headers = [
            ['text' => 'NO', 'width' => 1000],
            ['text' => 'NAMA BAHAN', 'width' => 3500],
            ['text' => 'JUMLAH', 'width' => 2000],
            ['text' => 'SATUAN', 'width' => 2000],
            ['text' => 'KEJURUAN', 'width' => 2000],
            ['text' => 'PROGRAM', 'width' => 2000],
        ];

        foreach ($headers as $h) {
            $table->addCell($h['width'], ['bgColor' => 'F2F2F2'])->addText($h['text'], ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
        
        $table->addRow();
        $table->addCell(500)->addText('1', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $table->addCell(3500)->addText($permintaanBahan->bahan->nama_bahan ?? '-');
        $table->addCell(1000)->addText((string)$permintaanBahan->jumlah, [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $table->addCell(1000)->addText($permintaanBahan->satuan, [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $table->addCell(2000)->addText($permintaanBahan->bahan->kejuruan->nama_kejuruan ?? '-');
        $table->addCell(2000)->addText($permintaanBahan->bahan->programPelatihan->nama_program ?? '-');

        $section->addTextBreak(1);
        $section->addText('Keterangan: ' . ($permintaanBahan->keterangan ?? '-'));
        $section->addTextBreak(1);

        // ==========================================
        // 6. TANDA TANGAN (TIDAK ADA GARIS)
        // ==========================================
        $sigTable = $section->addTable('NoBorderTable');
        
        // Baris Atas (Dibuat di & Jabatan)
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Dibuat di: Kendari');
        $sigTable->addCell(5000)->addText('instruktur,', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        
        // Baris Tanggal
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Tanggal: ' . \Carbon\Carbon::parse($permintaanBahan->tanggal_permintaan)->translatedFormat('d F Y'));
        $sigTable->addCell(5000)->addText('');
        
        // Jarak Kosong untuk Tanda Tangan (Tinggi Fix)
        $sigTable->addRow(800, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');
        
        // Baris Nama
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $pegawaiName = $permintaanBahan->user->name ?? '.........................';
        $sigTable->addCell(5000)->addText('(' . $pegawaiName . ')', ['bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);

        // ==========================================
        // 7. OUTPUT FILE
        // ==========================================
        $filename = 'BUKTI_PERMINTAAN_' . $permintaanBahan->id . '_' . date('Ymd_His') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }
    /**
     * Update the specified resource in storage.
     * This method is intentionally restricted for employees to prevent editing their requests after submission.
     */
    public function update(Request $request, PermintaanBahan $permintaanBahan)
    {
        // Prevent employees from updating their requests after creation
        abort(403, 'Updating requests is not allowed');
    }

    /**
     * Remove the specified resource from storage.
     * This method is intentionally restricted for employees to prevent deletion of requests.
     */
    public function destroy(Request $request, PermintaanBahan $permintaanBahan)
    {
        // Only admin can delete requests if needed (rare scenario)
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $permintaanBahan->delete();

        $redirect = $request->input('redirect');
        if ($redirect === 'verifikasi') {
            return redirect()->route('permintaan-bahan.verifikasi')->with('success', 'Permintaan bahan berhasil dihapus.');
        }
        if ($redirect === 'riwayat') {
            return redirect()->route('permintaan-bahan.riwayat')->with('success', 'Permintaan bahan berhasil dihapus.');
        }

        return redirect()->route('permintaan-bahan.index')->with('success', 'Permintaan bahan berhasil dihapus.');
    }
    
    /**
     * Export request as PDF
     */
    public function exportPdf($id)
    {
        $permintaanBahan = PermintaanBahan::with(['user', 'bahan', 'bahan.kejuruan', 'bahan.programPelatihan', 'bahan.paket'])->findOrFail($id);
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('permintaan-bahan.pdf', compact('permintaanBahan'));
        return $pdf->download('permintaan_bahan_' . $permintaanBahan->id . '_' . date('Y-m-d_H-i-s') . '.pdf');
    }
    

    /**
     * Get the count of pending verification requests
     */
    public function getPendingVerificationCount()
    {
        return PermintaanBahan::where('status', 'menunggu')->count();
    }

    /**
     * Delete all requests (admin only) to reset statistics.
     */
    public function deleteAll()
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }
        $jumlahDihapus = 0;
        PermintaanBahan::query()->chunkById(200, function ($rows) use (&$jumlahDihapus) {
            foreach ($rows as $row) {
                $row->delete();
                $jumlahDihapus++;
            }
        });
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id' => auth()->user()->getKey(),
            'activity' => 'Menghapus semua permintaan bahan (' . $jumlahDihapus . ' data)',
            'url' => request()->url(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Semua permintaan bahan telah dihapus. Statistik kembali 0.');
    }

    /**
     * Show all request history (admin only) with delete actions.
     */
    public function riwayat()
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }
        $riwayat = PermintaanBahan::with(['user', 'bahan.kejuruan', 'bahan.programPelatihan', 'bahan.paket'])
    ->whereIn('status', ['disetujui', 'ditolak']) // Tambahkan baris ini
    ->orderBy('created_at', 'desc')
    ->paginate(10, ['*'], 'riwayat_page');
    
    return view('permintaan-bahan.riwayat', compact('riwayat'));

    }
}
