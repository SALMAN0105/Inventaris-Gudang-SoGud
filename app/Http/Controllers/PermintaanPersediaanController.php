<?php

namespace App\Http\Controllers;

use App\Models\PermintaanPersediaan;
use App\Models\BarangPersediaan;
use App\Models\BarangPersediaanMasuk;
use App\Models\BarangPersediaanKeluar;
use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PermintaanPersediaanController extends Controller
{
    public function index()
    {
        $permintaan = PermintaanPersediaan::with(['barang', 'user'])
            ->when(Auth::user()->role !== 'admin', fn($q) => $q->where('user_id', Auth::user()->id))
            ->latest()->paginate(10);

        return view('permintaan-persediaan.index', compact('permintaan'));
    }

    public function create()
    {
       if (!auth()->user()->isInstruktur() && !auth()->user()->isSuperAdmin() && !auth()->user()->isAdmin()) {
        abort(403, 'Unauthorized');
    }

        $user = auth()->user();
        $query = BarangPersediaan::query();
        if ($user->kejuruan_id) {
            $query->where(function($q) use ($user) {
                $q->where('kejuruan_id', $user->kejuruan_id)
                  ->orWhereNull('kejuruan_id');
            });
        }

        $barangs = $query->get();
        if ($barangs->isEmpty()) {
            $barangs = BarangPersediaan::all();
        }

        $barangs = $barangs->map(function ($item) {
            $incoming = BarangPersediaanMasuk::where('barang_id', $item->id)->sum('jumlah');
            $outgoing = BarangPersediaanKeluar::where('barang_id', $item->id)->sum('jumlah');
            $item->current_stock = $incoming - $outgoing;
            return $item;
        });

        return view('permintaan-persediaan.create', compact('barangs'));
    }

    public function show(PermintaanPersediaan $permintaanPersediaan)
    {
         if (!auth()->user()->isInstruktur() && !auth()->user()->isSuperAdmin() && !auth()->user()->isAdmin()) {
        abort(403, 'Unauthorized');
    }

        return view('permintaan-persediaan.show', compact('permintaanPersediaan'));
    }

    public function store(Request $request)
    {
         if (!auth()->user()->isInstruktur() && !auth()->user()->isSuperAdmin() && !auth()->user()->isAdmin()) {
        abort(403, 'Unauthorized');
    }

        $request->validate([
            'keterangan' => 'nullable|string|max:255',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'required|string|max:255',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barang_persediaans,id',
            'items.*.jumlah' => 'nullable|integer|min:1',
        ]);

        $batchCode = 'PP-' . time() . '-' . Auth::user()->id . '-' . \Illuminate\Support\Str::random(5);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $name = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('public/permintaan_persediaan', $name);
            $gambarPath = 'permintaan_persediaan/' . $name;
        }

        $count = 0;
        foreach ($request->items as $item) {
            if (empty($item['jumlah']) || (int) $item['jumlah'] < 1) {
                continue;
            }
            $barang = BarangPersediaan::findOrFail($item['barang_id']);
            PermintaanPersediaan::create([
                'user_id' => Auth::user()->id,
                'batch_code' => $batchCode,
                'barang_id' => $barang->id,
                'jumlah' => $item['jumlah'],
                'satuan' => $barang->satuan ?? '-',
                'keterangan' => $request->keterangan,
                'status' => 'menunggu',
                'tanggal_keluar' => $request->tanggal_keluar,
                'instruktur' => $request->instruktur,
                'gambar' => $gambarPath,
            ]);
            $count++;
        }

        if ($count === 0) {
            return redirect()
                ->back()
                ->withErrors(['items' => 'Silakan pilih minimal satu barang dengan jumlah yang valid.'])
                ->withInput();
        }

        return redirect()->route('permintaan-persediaan.index')
            ->with('success', "Permintaan persediaan berhasil diajukan ($count item).")
            ->with('export_batch_code', $batchCode);
    }

   public function updateStatus(Request $request, PermintaanPersediaan $permintaan)
{
    // Tambahkan log untuk debug apakah request masuk ke sini
    // \Log::info('Update status dipanggil untuk ID: ' . $permintaan->id);

     if (!auth()->user()->isInstruktur() && !auth()->user()->isSuperAdmin() && !auth()->user()->isAdmin()) {
        abort(403, 'Unauthorized');
    }

    $request->validate([
        'status' => 'required|in:disetujui,ditolak',
        'jumlah_disetujui' => 'nullable|integer|min:0',
        'keterangan_admin' => 'nullable|string'
    ]);

    try {
        return DB::transaction(function () use ($request, $permintaan) {
    // Pastikan status diperbarui
    $jumlahDisetujui = $request->jumlah_disetujui ?? $permintaan->jumlah;
    $statusLama = $permintaan->status;

    $permintaan->update([
        'status' => $request->status,
        'approved_by' => Auth::user()->id,
        'tanggal_disetujui' => now(),
        'jumlah_disetujui' => $request->status === 'disetujui' ? $jumlahDisetujui : null,
        'keterangan_admin' => $request->keterangan_admin
    ]);

    // Logika Barang Keluar: stok master berkurang tepat sekali saat
    // permintaan berpindah menjadi disetujui, dan kembali bila dibatalkan.
    $barang = $permintaan->barang;
    $keluarTerkait = BarangPersediaanKeluar::where('keterangan', 'like', '%permintaan persediaan ID: ' . $permintaan->id . '%')
        ->latest('id')->first();

    if ($request->status === 'disetujui' && $statusLama !== 'disetujui' && $barang) {
        if (! $keluarTerkait) {
            BarangPersediaanKeluar::create([
                'barang_id' => $barang->id,
                'nama_barang' => $barang->nama_barang,
                'jumlah' => $jumlahDisetujui,
                'tanggal_keluar' => $permintaan->tanggal_keluar ?? now(),
                'instruktur' => $permintaan->instruktur,
                'keterangan' => 'Dibuat dari permintaan persediaan ID: ' . $permintaan->id . '. Disetujui: ' . ($permintaan->keterangan_admin ?? '-'),
                'kejuruan_id' => $barang->kejuruan_id ?? null,
            ]);
        }
        StokGuard::kurangiMaster($barang, (int) $jumlahDisetujui, $barang->nama_barang);
    } elseif ($request->status === 'ditolak' && $statusLama === 'disetujui' && $barang && $keluarTerkait) {
        $barang->increment('jumlah', $keluarTerkait->jumlah);
        $keluarTerkait->delete();
    }

    return redirect()->back()->with('success', 'Status berhasil diperbarui!');
        });
    } catch (StokTidakCukupException $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }
}

    public function verifikasi()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $items = PermintaanPersediaan::with(['user', 'barang'])
            ->where('status', 'menunggu')
            ->orderBy('created_at', 'desc')
            ->get();
        $groups = $items->groupBy(function($i) {
            return $i->batch_code ?: 'single';
        });

        $stats = [
            'menunggu' => PermintaanPersediaan::where('status', 'menunggu')->count(),
            'disetujui' => PermintaanPersediaan::where('status', 'disetujui')->count(),
            'ditolak' => PermintaanPersediaan::where('status', 'ditolak')->count(),
            'total' => PermintaanPersediaan::count(),
        ];

        $riwayat = PermintaanPersediaan::with(['user', 'barang'])
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'riwayat_page');

        return view('permintaan-persediaan.verifikasi', [
            'groups' => $groups,
            'stats' => $stats,
            'riwayat' => $riwayat,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $permintaan = PermintaanPersediaan::findOrFail($id);
        $permintaan->delete();

        $redirect = $request->input('redirect');
        if ($redirect === 'verifikasi') {
            return redirect()->route('permintaan-persediaan.verifikasi')->with('success', 'Permintaan persediaan berhasil dihapus.');
        }

        return redirect()->route('permintaan-persediaan.index')->with('success', 'Permintaan persediaan berhasil dihapus.');
    }

    public function updateBatchStatus(Request $request, string $batch)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }
        $request->validate(['status' => 'required|in:disetujui,ditolak']);
        $items = PermintaanPersediaan::with('barang')->where('batch_code', $batch)->where('status', 'menunggu')->get();
        $firstExportId = null;
        try {
            return DB::transaction(function () use ($request, $items, $firstExportId) {
        foreach ($items as $permintaan) {
            $permintaan->update([
                'status' => $request->status,
                'approved_by' => Auth::user()->id,
                'tanggal_disetujui' => $request->status === 'disetujui' ? now() : null,
                'jumlah_disetujui' => $request->status === 'disetujui' ? $permintaan->jumlah : null,
                'keterangan_admin' => null
            ]);
            if ($request->status === 'disetujui') {
                $barang = $permintaan->barang;
                if ($barang) {
                    $created = BarangPersediaanKeluar::create([
                        'barang_id' => $barang->id,
                        'nama_barang' => $barang->nama_barang,
                        'jumlah' => $permintaan->jumlah,
                        'tanggal_keluar' => $permintaan->tanggal_keluar ?? now(),
                        'instruktur' => $permintaan->instruktur,
                        'gambar' => null,
                        'keterangan' => 'Dibuat dari batch verifikasi permintaan persediaan ID: ' . $permintaan->id . '. ' . ($permintaan->keterangan ?? ''),
                        'gudang_id' => null,
                        'kejuruan_id' => $barang->kejuruan_id ?? null,
                    ]);
                    StokGuard::kurangiMaster($barang, (int) $permintaan->jumlah, $barang->nama_barang);
                    if (!$firstExportId) {
                        $firstExportId = $created->id;
                    }
                }
            }
        }
        return redirect()->back()->with('success', 'Status batch permintaan persediaan diperbarui.')
            ->with('export_docx_id', $firstExportId);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function exportBatchRequestDocx(string $batch)
    {
        $items = PermintaanPersediaan::with(['barang', 'user'])->where('batch_code', $batch)->get();
        if ($items->isEmpty()) {
            return redirect()->back()->with('error', 'Batch tidak ditemukan atau kosong.');
        }

        $first = $items->first();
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

        // =========================================================
        // 1. DEKLARASI STYLE TABEL TANPA GARIS (SANGAT PENTING)
        // =========================================================
        $styleTanpaGaris = [
            'borderSize' => 0, 
            'borderColor' => 'FFFFFF', // Paksa warna putih
            'cellMargin' => 0,
            'borderInsideHSize' => 0, 
            'borderInsideVSize' => 0
        ];
        $phpWord->addTableStyle('TableTanpaGaris', $styleTanpaGaris);

        // =========================================================
        // 2. KOP SURAT (MENGGUNAKAN STYLE TANPA GARIS)
        // =========================================================
        $headerTable = $section->addTable('TableTanpaGaris');
        $headerTable->addRow();
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']);
        
        $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
        if (file_exists($kopPath)) {
            $kopCell->addImage($kopPath, ['width' => 500, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        } else {
            $kopCell->addText('KOP SURAT TIDAK DITEMUKAN', ['color' => 'FF0000'], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
        $section->addTextBreak(1);

        // Judul + intro
        $section->addText('SURAT PERMOHONAN PERMINTAAN BAHAN', ['bold' => true, 'underline' => 'single', 'size' => 12], $centerNoSpace);
        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Sehubungan dengan kebutuhan alat tulis kantor untuk menunjang operasional BPVP KENDARI, kami mengajukan permintaan bahan dengan spesifikasi sebagai berikut:', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);

        // =========================================================
        // 3. TABEL DATA BARANG (DENGAN GARIS HITAM)
        // =========================================================
        $phpWord->addTableStyle('MainTablePB', [
            'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50,
            'width' => 100 * 50, 'unit' => 'pct'
        ]);
        $contentTable = $section->addTable('MainTablePB');
        $headerStyle = ['bold' => true, 'size' => 9];
        $headerCellBg = ['bgColor' => 'E7E6E6', 'valign' => 'center'];
        
        $contentTable->addRow(350, ['exactHeight' => true]);
        $contentTable->addCell(600, $headerCellBg)->addText('NO', $headerStyle, $centerNoSpace);
        $contentTable->addCell(4000, $headerCellBg)->addText('NAMA BAHAN DAN ALAT', $headerStyle, $centerNoSpace);
        $contentTable->addCell(2500, $headerCellBg)->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('SATUAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('JUMLAH', $headerStyle, $centerNoSpace);

        $rowCount = 0;
        foreach ($items as $index => $i) {
            $contentTable->addRow(300);
            $contentTable->addCell(600, ['valign' => 'center'])->addText((string)($index + 1), [], $centerNoSpace);
            $contentTable->addCell(4000, ['valign' => 'center'])->addText(optional($i->barang)->nama_barang ?? '-', [], $noSpace);
            $contentTable->addCell(2500, ['valign' => 'center'])->addText(optional($i->barang)->spesifikasi ?? '-', [], $noSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText($i->satuan ?? '-', [], $centerNoSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText((string)($i->jumlah_disetujui ?? $i->jumlah), [], $centerNoSpace);
            $rowCount++;
        }
        for ($i = $rowCount; $i < 10; $i++) {
            $contentTable->addRow(300);
            $contentTable->addCell(600)->addText((string)($i + 1), [], $centerNoSpace);
            $contentTable->addCell(4000)->addText('', [], $noSpace);
            $contentTable->addCell(2500)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
        }

        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Demikianlah surat permintaan ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih', [], ['spaceAfter' => 100]);

        // =========================================================
        // 4. TANDA TANGAN (MENGGUNAKAN STYLE TANPA GARIS)
        // =========================================================
        $displayDate = \Carbon\Carbon::parse($first->tanggal_keluar ?? $first->created_at ?? now())->locale('id')->translatedFormat('d F Y');
        
        $sigTable = $section->addTable('TableTanpaGaris');
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $displayDate", [], $centerNoSpace);
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Bahan', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Operator Persediaan', [], $centerNoSpace);
        
        $sigTable->addRow(700, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');
        
        $sigTable->addRow();
        $recipientName = optional($first->user)->name ?? '................................';
        $recipientNip = optional($first->user)->nip ? 'NIP. ' . $first->user->nip : '';
        
        $sigTable->addCell(5000)->addText($recipientName, ['bold' => true], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Selfiani', ['bold' => true], $centerNoSpace);
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText($recipientNip, [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('NIP. 20010529 202505 2 005', [], $centerNoSpace);

        $filename = 'permintaan_persediaan_' . ($batch ?: 'single') . '_' . date('Y-m-d_H-i-s') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);
    }

    public function exportSingle($id)
    {
        $permintaan = PermintaanPersediaan::with(['barang', 'user'])->findOrFail($id);

        if (Auth::user()->role !== 'admin' && $permintaan->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized');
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

        // =========================================================
        // 1. DEKLARASI STYLE TABEL TANPA GARIS
        // =========================================================
        $styleTanpaGaris = [
            'borderSize' => 0, 
            'borderColor' => 'FFFFFF',
            'cellMargin' => 0,
            'borderInsideHSize' => 0, 
            'borderInsideVSize' => 0
        ];
        $phpWord->addTableStyle('TableTanpaGaris', $styleTanpaGaris);

        // =========================================================
        // 2. KOP SURAT
        // =========================================================
        $headerTable = $section->addTable('TableTanpaGaris');
        $headerTable->addRow();
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']);
        
        $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
        if (file_exists($kopPath)) {
            $kopCell->addImage($kopPath, ['width' => 500, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        } else {
            $kopCell->addText('KOP SURAT TIDAK DITEMUKAN', ['color' => 'FF0000'], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
        $section->addTextBreak(1);

        // Judul + intro
        $section->addText('SURAT PERMOHONAN PERMINTAAN BAHAN', ['bold' => true, 'underline' => 'single', 'size' => 12], $centerNoSpace);
        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Sehubungan dengan kebutuhan alat tulis kantor untuk menunjang operasional BPVP KENDARI, kami mengajukan permintaan bahan dengan spesifikasi sebagai berikut:', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);

        // =========================================================
        // 3. TABEL DATA BARANG
        // =========================================================
        $phpWord->addTableStyle('MainTablePB', [
            'borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 50,
            'width' => 100 * 50, 'unit' => 'pct'
        ]);
        $contentTable = $section->addTable('MainTablePB');
        $headerStyle = ['bold' => true, 'size' => 9];
        $headerCellBg = ['bgColor' => 'E7E6E6', 'valign' => 'center'];
        
        $contentTable->addRow(350, ['exactHeight' => true]);
        $contentTable->addCell(600, $headerCellBg)->addText('NO', $headerStyle, $centerNoSpace);
        $contentTable->addCell(4000, $headerCellBg)->addText('NAMA BAHAN DAN ALAT', $headerStyle, $centerNoSpace);
        $contentTable->addCell(2500, $headerCellBg)->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('SATUAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('JUMLAH', $headerStyle, $centerNoSpace);

        $contentTable->addRow(300);
        $contentTable->addCell(600, ['valign' => 'center'])->addText('1', [], $centerNoSpace);
        $contentTable->addCell(4000, ['valign' => 'center'])->addText(optional($permintaan->barang)->nama_barang ?? '-', [], $noSpace);
        $contentTable->addCell(2500, ['valign' => 'center'])->addText(optional($permintaan->barang)->spesifikasi ?? '-', [], $noSpace);
        $contentTable->addCell(1500, ['valign' => 'center'])->addText($permintaan->satuan ?? '-', [], $centerNoSpace);
        $contentTable->addCell(1500, ['valign' => 'center'])->addText((string)($permintaan->jumlah_disetujui ?? $permintaan->jumlah), [], $centerNoSpace);
        
        for ($i = 1; $i < 10; $i++) {
            $contentTable->addRow(300);
            $contentTable->addCell(600)->addText((string)($i + 1), [], $centerNoSpace);
            $contentTable->addCell(4000)->addText('', [], $noSpace);
            $contentTable->addCell(2500)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
            $contentTable->addCell(1500)->addText('', [], $noSpace);
        }

        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Demikianlah surat permintaan ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih', [], ['spaceAfter' => 100]);

        // =========================================================
        // 4. TANDA TANGAN
        // =========================================================
        $displayDate = \Carbon\Carbon::parse($permintaan->tanggal_keluar ?? $permintaan->created_at ?? now())->locale('id')->translatedFormat('d F Y');
        
        $sigTable = $section->addTable('TableTanpaGaris');
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $displayDate", [], $centerNoSpace);
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Bahan', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Operator Persediaan', [], $centerNoSpace);
        
        $sigTable->addRow(700, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');
        
        $sigTable->addRow();
        $recipientName = optional($permintaan->user)->name ?? '................................';
        $recipientNip = optional($permintaan->user)->nip ? 'NIP. ' . $permintaan->user->nip : '';
        
        $sigTable->addCell(5000)->addText($recipientName, ['bold' => true], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Selfiani', ['bold' => true], $centerNoSpace);
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText($recipientNip, [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('NIP. 20010529 202505 2 005', [], $centerNoSpace);

        $filename = 'permintaan_persediaan_' . $id . '_' . date('Y-m-d_H-i-s') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);
    }


}
