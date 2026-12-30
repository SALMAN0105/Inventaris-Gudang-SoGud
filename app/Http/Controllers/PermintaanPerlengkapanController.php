<?php

namespace App\Http\Controllers;

use App\Models\PermintaanPerlengkapan;
use App\Models\PerlengkapanPelatihan;
use App\Models\PerlengkapanPelatihanKeluar;
use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PermintaanPerlengkapanController extends Controller
{
    public function index()
    {
        $permintaan = PermintaanPerlengkapan::with(['perlengkapan', 'user'])
            ->when(Auth::user()->role !== 'admin', fn($q) => $q->where('user_id', Auth::user()->id))
            ->latest()->paginate(10);

        return view('permintaan-perlengkapan.index', compact('permintaan'));
    }

  public function create()
    {
        if (auth()->user()->role !== 'pegawai') {
            abort(403, 'Unauthorized');
        }

        // AMBIL SEMUA DATA PERLENGKAPAN TANPA FILTER KEJURUAN
        $perlengkapans = PerlengkapanPelatihan::all();

        // JIKA TETAP INGIN DIFILTER HANYA BARANG YANG STOKNYA ADA (> 0), gunakan ini:
        // $perlengkapans = PerlengkapanPelatihan::where('sisa_stok', '>', 0)->get();

        return view('permintaan-perlengkapan.create', compact('perlengkapans'));
    }

    public function store(Request $request)
    {
        // Validasi Field
        $request->validate([
            'keterangan' => 'nullable|string|max:255',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'required|string|max:255',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'perlengkapan' => 'required|array|min:1', // HARUS SAMA DENGAN NAME DI BLADE
            'perlengkapan.*.perlengkapan_pelatihan_id' => 'required',
            'perlengkapan.*.jumlah' => 'required|integer|min:1',
        ]);
    
        // Handle upload
        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $name = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('public/permintaan_perlengkapan', $name);
            $gambarPath = 'permintaan_perlengkapan/' . $name;
        }
    
        $materials = $request->input('perlengkapan');
    
        foreach ($materials as $item) {
            $perlengkapan = PerlengkapanPelatihan::findOrFail($item['perlengkapan_pelatihan_id']);
            
            \App\Models\PermintaanPerlengkapan::create([
                'user_id' => Auth::user()->id,
                'perlengkapan_pelatihan_id' => $perlengkapan->id,
                'jumlah' => $item['jumlah'],
                'satuan' => $perlengkapan->satuan ?? '-',
                'keterangan' => $request->keterangan,
                'status' => 'menunggu',
                'tanggal_keluar' => $request->tanggal_keluar,
                'instruktur' => $request->instruktur,
                'gambar' => $gambarPath,
            ]);
        }
    
        return redirect()->route('permintaan-perlengkapan.index')->with('success', 'Permintaan berhasil diajukan.');
    }

    public function show($id)
    {
        $permintaan = PermintaanPerlengkapan::with(['perlengkapan', 'user'])->findOrFail($id);

        if (Auth::user()->role !== 'admin' && $permintaan->user_id !== Auth::user()->id) {
            abort(403, 'Unauthorized');
        }

        return view('permintaan-perlengkapan.show', compact('permintaan'));
    }

    public function updateStatus(Request $request, PermintaanPerlengkapan $permintaan)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $request->validate(['status' => 'required|in:disetujui,ditolak']);

        try {
            return DB::transaction(function () use ($request, $permintaan) {
        $statusLama = $permintaan->status;

        $permintaan->update([
            'status' => $request->status,
            'approved_by' => Auth::user()->id,
            'tanggal_disetujui' => $request->status === 'disetujui' ? now() : null,
        ]);

        $exportId = null;
        $perlengkapan = $permintaan->perlengkapan;
        $keluarTerkait = PerlengkapanPelatihanKeluar::where('keterangan', 'like', '%permintaan perlengkapan ID: ' . $permintaan->id . '%')
            ->latest('id')->first();

        if ($request->status === 'disetujui' && $statusLama !== 'disetujui' && $perlengkapan) {
            $keluarSudahDisetujui = $keluarTerkait && ($keluarTerkait->status ?? 'menunggu') === 'disetujui';
            if ($keluarTerkait && ! $keluarSudahDisetujui) {
                // Transaksi keluar lama dihidupkan lagi sebagai disetujui.
                $keluarTerkait->update([
                    'status' => 'disetujui',
                    'approved_by' => Auth::user()->id,
                    'tanggal_disetujui' => now(),
                ]);
                $exportId = $keluarTerkait->id;
            } elseif (! $keluarTerkait) {
                $created = PerlengkapanPelatihanKeluar::create([
                    'perlengkapan_pelatihan_id' => $perlengkapan->id,
                    'nama_perlengkapan' => $perlengkapan->nama_perlengkapan,
                    'jumlah' => $permintaan->jumlah,
                    'satuan' => $permintaan->satuan ?? $perlengkapan->satuan ?? '-',
                    'tanggal_keluar' => $permintaan->tanggal_keluar ?? now(),
                    'instruktur' => $permintaan->instruktur,
                    'gambar' => null,
                    'keterangan' => 'Dibuat dari permintaan perlengkapan ID: ' . $permintaan->id . '. ' . ($permintaan->keterangan ?? ''),
                    'gudang_id' => null,
                    'kejuruan_id' => $perlengkapan->kejuruan_id,
                    // Langsung disetujui: stok dikurangi di sini tepat sekali,
                    // verifikasi transaksi keluar tidak menguranginya lagi.
                    'status' => 'disetujui',
                    'approved_by' => Auth::user()->id,
                    'tanggal_disetujui' => now(),
                ]);
                $exportId = $created->id;
            } else {
                $exportId = $keluarTerkait->id;
            }
            if (! $keluarSudahDisetujui) {
                StokGuard::kurangiMaster($perlengkapan, (int) $permintaan->jumlah, $perlengkapan->nama_perlengkapan);
            }
        } elseif ($request->status === 'ditolak' && $statusLama === 'disetujui' && $perlengkapan
            && $keluarTerkait && ($keluarTerkait->status ?? 'menunggu') === 'disetujui') {
            // Persetujuan dibatalkan: stok dikembalikan, transaksi ditandai ditolak.
            $keluarTerkait->update([
                'status' => 'ditolak',
                'approved_by' => Auth::user()->id,
                'tanggal_disetujui' => null,
            ]);
            $perlengkapan->increment('jumlah', $keluarTerkait->jumlah);
        }

        return redirect()->back()
            ->with('success', 'Status permintaan perlengkapan diperbarui.')
            ->with('export_docx_id', $exportId);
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

        $permintaan = PermintaanPerlengkapan::with(['user', 'perlengkapan'])
            ->where('status', 'menunggu')
            ->latest()
            ->paginate(10);

        $stats = [
            'menunggu' => PermintaanPerlengkapan::where('status', 'menunggu')->count(),
            'disetujui' => PermintaanPerlengkapan::where('status', 'disetujui')->count(),
            'ditolak' => PermintaanPerlengkapan::where('status', 'ditolak')->count(),
            'total' => PermintaanPerlengkapan::count(),
        ];

        $riwayat = PermintaanPerlengkapan::with(['user', 'perlengkapan'])
            ->latest()
            ->paginate(10, ['*'], 'riwayat_page');

        return view('permintaan-perlengkapan.verifikasi', compact('permintaan', 'stats', 'riwayat'));
    }

    public function destroy(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $permintaan = PermintaanPerlengkapan::findOrFail($id);
        $permintaan->delete();

        $redirect = $request->input('redirect');
        if ($redirect === 'verifikasi') {
            return redirect()->route('permintaan-perlengkapan.verifikasi')->with('success', 'Permintaan perlengkapan berhasil dihapus.');
        }

        return redirect()->route('permintaan-perlengkapan.index')->with('success', 'Permintaan perlengkapan berhasil dihapus.');
    }

  public function exportRequestDocx(string $ids)
{
    // IZINKAN ADMIN DAN PEGAWAI
    if (Auth::user()->role !== 'pegawai' && Auth::user()->role !== 'admin') {
        abort(403, 'Unauthorized');
    }


        $idArray = array_values(array_filter(explode(',', $ids)));

        $baseQuery = PermintaanPerlengkapan::with(['perlengkapan.kejuruan', 'perlengkapan.programPelatihan', 'perlengkapan.paket', 'user']);

        if (count($idArray) > 1) {
            $items = $baseQuery->whereIn('id', $idArray)->get();
        } else {
            $single = PermintaanPerlengkapan::with(['perlengkapan.kejuruan', 'perlengkapan.programPelatihan', 'perlengkapan.paket', 'user'])->findOrFail($idArray[0]);
            $items = PermintaanPerlengkapan::with(['perlengkapan.kejuruan', 'perlengkapan.programPelatihan', 'perlengkapan.paket', 'user'])
                ->where('user_id', $single->user_id)
                ->whereDate('created_at', \Carbon\Carbon::parse($single->created_at)->toDateString())
                ->whereDate('tanggal_keluar', \Carbon\Carbon::parse($single->tanggal_keluar ?? $single->created_at)->toDateString())
                ->where('instruktur', $single->instruktur)
                ->orderBy('created_at')
                ->get();
        }

        if ($items->isEmpty()) {
            return redirect()->route('permintaan-perlengkapan.index')->with('error', 'Data permintaan tidak ditemukan.');
        }

        $first = $items->first();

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
        
        $kopPath = '/home/bpvpkendari/public_html/inventaris/image/kop-new.png';
        if (file_exists($kopPath)) {
            $kopCell->addImage($kopPath, ['width' => 500, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        } else {
            $kopCell->addText('KOP SURAT TIDAK DITEMUKAN', ['color' => 'FF0000'], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
        $section->addTextBreak(1);

        // =========================================================
        // 3. JUDUL SURAT
        // =========================================================
        $section->addText('SURAT PERMOHONAN PERMINTAAN PERLENGKAPAN', ['bold' => true, 'underline' => 'single', 'size' => 12], $centerNoSpace);
        $section->addTextBreak(1, ['size' => 10]);

        // Intro
        $section->addText('Sehubungan dengan kebutuhan alat tulis kantor untuk menunjang operasional BPVP KENDARI, kami mengajukan permintaan perlengkapan dengan spesifikasi sebagai berikut:', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);

        // =========================================================
        // 4. TABEL KONTEN / BARANG (DENGAN GARIS)
        // =========================================================
        $phpWord->addTableStyle('MainTablePB', [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 50,
            'width' => 100 * 50,
            'unit' => 'pct'
        ]);
        $contentTable = $section->addTable('MainTablePB');
        $headerStyle = ['bold' => true, 'size' => 9];
        $headerCellBg = ['bgColor' => 'E7E6E6', 'valign' => 'center'];
        
        $contentTable->addRow(350, ['exactHeight' => true]);
        $contentTable->addCell(600, $headerCellBg)->addText('NO', $headerStyle, $centerNoSpace);
        $contentTable->addCell(3400, $headerCellBg)->addText('NAMA PERLENGKAPAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(3000, $headerCellBg)->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('SATUAN', $headerStyle, $centerNoSpace);
        $contentTable->addCell(1500, $headerCellBg)->addText('JUMLAH', $headerStyle, $centerNoSpace);

        $rowCount = 0;
        foreach ($items as $index => $item) {
            $contentTable->addRow(300);
            $contentTable->addCell(600, ['valign' => 'center'])->addText((string)($index + 1), [], $centerNoSpace);
            $contentTable->addCell(3400, ['valign' => 'center'])->addText(optional($item->perlengkapan)->nama_perlengkapan ?? '-', [], $noSpace);
            $contentTable->addCell(3000, ['valign' => 'center'])->addText(optional($item->perlengkapan)->spesifikasi ?? '-', [], $noSpace);
            $contentTable->addCell(1500, ['valign' => 'center'])->addText($item->satuan ?? '-', [], $centerNoSpace);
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

        // =========================================================
        // 5. TANDA TANGAN (MENGGUNAKAN STYLE TANPA GARIS)
        // =========================================================
        $displayDate = \Carbon\Carbon::parse($first->created_at ?? now())->locale('id')->translatedFormat('d F Y');
        
        $sigTable = $section->addTable('TableTanpaGaris');
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $displayDate", [], $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Perlengkapan', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Subkoordinator Bidang Penyelenggaraan Pelatihan Vokasi Dan Peningkatan Produktivitas', [], $centerNoSpace);

        $sigTable->addRow(700, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');

        $sigTable->addRow();
        $recipientName = optional($first->user)->name ?? '................................';
        $recipientNip = optional($first->user)->nip ? 'NIP. ' . $first->user->nip : '';
        
        $sigTable->addCell(5000)->addText($recipientName, ['bold' => true], $centerNoSpace);
        $sigTable->addCell(5000)->addText('La Ode Muhamad Safrudin, S.Kom.', ['bold' => true], $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText($recipientNip, [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('NIP. 19880211 201902 1 002', [], $centerNoSpace);

        $filename = 'permintaan_perlengkapan_' . date('Y-m-d_H-i-s') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);
    }
}
