<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukupException;
use App\Support\StokGuard;
use Illuminate\Http\Request;
use App\Models\BarangPersediaan;
use App\Models\BarangPersediaanMasuk;
use App\Models\BarangPersediaanKeluar;
use App\Models\Gudang;
use App\Models\Kejuruan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class BarangPersediaanTransactionController extends Controller
{
    public function indexMasuk(Request $request)
    {
        $query = BarangPersediaanMasuk::with(['barang', 'gudang', 'kejuruan'])
            ->orderByDesc('tanggal_masuk');
        
        // Filter by category
        if ($request->filled('kategori')) {
            $query->whereHas('barang', function($q) use ($request) {
                $q->where('kategori', $request->kategori);
            });
        }
        
        // Search by name
        if ($request->filled('search')) {
            $query->whereHas('barang', function($q) use ($request) {
                $q->where('nama_barang', 'like', '%' . $request->search . '%');
            });
        }

        $transactions = $query->paginate(10)->appends($request->query());
        $barangs = BarangPersediaan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('barang-persediaan-transactions.masuk.index', compact('transactions', 'barangs', 'gudangs', 'kejuruanList'));
    }

    public function createMasuk()
    {
        $barangs = BarangPersediaan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('barang-persediaan-transactions.masuk.create', compact('barangs', 'gudangs', 'kejuruanList'));
    }

    public function storeMasuk(Request $request)
    {
        $request->validate([
            'barangs' => 'required|array|min:1',
            'barangs.*.barang_id' => 'required|exists:barang_persediaans,id',
            'barangs.*.jumlah' => 'required|integer|min:1',
            'tanggal_masuk' => 'required|date',
            'keterangan' => 'nullable|string',
        ], [
            'barangs.required' => 'Harap pilih setidaknya satu barang.',
        ]);

        foreach ($request->barangs as $barangData) {
            if (empty($barangData['barang_id']) || empty($barangData['jumlah'])) {
                continue;
            }

            $barang = BarangPersediaan::findOrFail($barangData['barang_id']);
            
            // Increment the stock in the main table
            $barang->increment('jumlah', $barangData['jumlah']);

            BarangPersediaanMasuk::create([
                'barang_id' => $barangData['barang_id'],
                'nama_barang' => $barang->nama_barang,
                'jumlah' => $barangData['jumlah'],
                'satuan' => $barang->satuan ?? '-',
                'tanggal_masuk' => $request->tanggal_masuk,
                'keterangan' => $request->keterangan,
            ]);
            
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menambah Barang Persediaan Masuk: ' . $barang->nama_barang . ' sebanyak ' . $barangData['jumlah'],
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);
        }

        return redirect()->route('barang-persediaan-transactions.masuk.index')->with('success', 'Transaksi barang persediaan masuk berhasil ditambahkan dan stok telah diperbarui.');
    }

    public function editMasuk($id)
    {
        $transaction = BarangPersediaanMasuk::findOrFail($id);
        $barangs = BarangPersediaan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('barang-persediaan-transactions.masuk.edit', compact('transaction', 'barangs', 'gudangs', 'kejuruanList'));
    }

    public function updateMasuk(Request $request, $id)
    {
        $transaction = BarangPersediaanMasuk::findOrFail($id);
        $oldJumlah = $transaction->jumlah;
        $oldBarangId = $transaction->barang_id;
        
        $request->validate([
            'barang_id' => 'required|exists:barang_persediaans,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_masuk' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        $newBarang = BarangPersediaan::findOrFail($request->barang_id);
        try {
            DB::transaction(function () use ($oldBarangId, $oldJumlah, $newBarang, $request) {
                $oldBarang = BarangPersediaan::find($oldBarangId);
                if ($oldBarang) {
                    StokGuard::kurangiMaster($oldBarang, (int) $oldJumlah, $oldBarang->nama_barang);
                }
                $newBarang->increment('jumlah', $request->jumlah);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
        
        $data = [
            'barang_id' => $request->barang_id,
            'nama_barang' => $newBarang->nama_barang,
            'jumlah' => $request->jumlah,
            'satuan' => $newBarang->satuan ?? '-',
            'tanggal_masuk' => $request->tanggal_masuk,
            'keterangan' => $request->keterangan,
        ];

        $transaction->update($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id,
        'activity'   => 'Mengupdate Transaksi Persediaan Masuk ID: ' . $id,
        'url'        => $request->fullUrl(),
        'ip_address' => $request->ip(),
        'user_agent' => $request->header('User-Agent'),
        'created_at' => now(),
    ]);

        return redirect()->route('barang-persediaan-transactions.masuk.index')->with('success', 'Transaksi barang persediaan masuk berhasil diperbarui dan stok telah disesuaikan.');
    }

    public function destroyMasuk($id)
    {
        $transaction = BarangPersediaanMasuk::findOrFail($id);
        
        $barang = BarangPersediaan::find($transaction->barang_id);
        try {
            DB::transaction(function () use ($barang, $transaction) {
                if ($barang) {
                    StokGuard::kurangiMaster($barang, (int) $transaction->jumlah, $barang->nama_barang);
                }
                $transaction->delete();
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', 'Data masuk tidak dapat dihapus. ' . $e->getMessage());
        }

        $nama = $transaction->nama_barang;
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Menghapus Transaksi Persediaan Masuk: ' . $nama,
            'url'        => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->header('User-Agent'),
            'created_at' => now(),
        ]);

        return redirect()->route('barang-persediaan-transactions.masuk.index')->with('success', 'Transaksi barang persediaan masuk berhasil dihapus dan stok telah diperbarui.');
    }

    public function indexKeluar(Request $request)
    {
        $query = BarangPersediaanKeluar::with(['barang', 'gudang', 'kejuruan'])
            ->orderByDesc('tanggal_keluar');
        
        // Filter by category
        if ($request->filled('kategori')) {
            $query->whereHas('barang', function($q) use ($request) {
                $q->where('kategori', $request->kategori);
            });
        }
        
        // Search by name
        if ($request->filled('search')) {
            $query->whereHas('barang', function($q) use ($request) {
                $q->where('nama_barang', 'like', '%' . $request->search . '%');
            });
        }

        $transactions = $query->paginate(10)->appends($request->query());
        $barangs = BarangPersediaan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('barang-persediaan-transactions.keluar.index', compact('transactions', 'barangs', 'gudangs', 'kejuruanList'));
    }

    public function createKeluar()
    {
        $barangs = BarangPersediaan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('barang-persediaan-transactions.keluar.create', compact('barangs', 'gudangs', 'kejuruanList'));
    }

    public function storeKeluar(Request $request)
    {
        $request->validate([
            'barangs' => 'required|array|min:1',
            'barangs.*.barang_id' => 'required|exists:barang_persediaans,id',
            'barangs.*.jumlah' => 'required|integer|min:1',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'barangs.required' => 'Harap pilih setidaknya satu barang.',
            'barangs.array' => 'Barang harus berupa daftar.',
            'barangs.min' => 'Harap pilih setidaknya satu barang.',
            'barangs.*.barang_id.required' => 'ID barang wajib diisi.',
            'barangs.*.barang_id.exists' => 'Barang yang dipilih tidak valid.',
            'barangs.*.jumlah.required' => 'Jumlah wajib diisi.',
            'barangs.*.jumlah.integer' => 'Jumlah harus berupa angka.',
            'barangs.*.jumlah.min' => 'Jumlah minimal adalah 1.',
            'instruktur.required' => 'Instruktur wajib diisi.',
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $gambarPath = null;

        // Handle image upload once
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('barang_persediaan_transaksi_keluar', $gambarName, 'public');
        }

        $createdTransactions = [];

        $totalPerBarang = [];
        foreach ($request->barangs as $barangData) {
            $totalPerBarang[$barangData['barang_id']] =
                ($totalPerBarang[$barangData['barang_id']] ?? 0) + (int) $barangData['jumlah'];
        }
        foreach ($totalPerBarang as $barangId => $totalDiminta) {
            $cek = BarangPersediaan::findOrFail($barangId);
            if ($totalDiminta > $cek->jumlah) {
                return redirect()->back()->withErrors(['error' => "Stok tidak mencukupi untuk {$cek->nama_barang}. Stok tersedia: {$cek->jumlah}, jumlah diminta: {$totalDiminta}. Stok tidak boleh minus."])->withInput();
            }
        }

        try {
        DB::transaction(function () use ($request, $gambarPath, &$createdTransactions) {
        foreach ($request->barangs as $barangData) {
            $barang = BarangPersediaan::findOrFail($barangData['barang_id']);

            $data = [
                'barang_id' => $barangData['barang_id'],
                'nama_barang' => $barang->nama_barang,
                'jumlah' => $barangData['jumlah'],
                'tanggal_keluar' => $request->tanggal_keluar,
                'instruktur' => $request->instruktur,
                'keterangan' => $request->keterangan,
                'gambar' => $gambarPath,
            ];

            $transaction = BarangPersediaanKeluar::create($data);
            $createdTransactions[] = $transaction;
            
            StokGuard::kurangiMaster($barang, (int) $barangData['jumlah'], $barang->nama_barang);
            
            \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
            'user_id'    => auth()->user()->id,
            'activity'   => 'Mengajukan Barang Persediaan Keluar: ' . $barang->nama_barang . ' sebanyak ' . $barangData['jumlah'],
            'url'        => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'created_at' => now(),
        ]);
        }
        });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        $firstTransactionId = !empty($createdTransactions) ? $createdTransactions[0]->id : null;

        return redirect()->route('barang-persediaan-transactions.keluar.index')
            ->with('success', 'Transaksi barang persediaan keluar berhasil ditambahkan')
            ->with('export_confirmation_id', $firstTransactionId);
    }

    public function editKeluar($id)
    {
        $transaction = BarangPersediaanKeluar::findOrFail($id);
        $barangs = BarangPersediaan::all();
        $gudangs = Gudang::all();
        $kejuruanList = Kejuruan::all();
        
        return view('barang-persediaan-transactions.keluar.edit', compact('transaction', 'barangs', 'gudangs', 'kejuruanList'));
    }

    public function updateKeluar(Request $request, $id)
    {
        $transaction = BarangPersediaanKeluar::findOrFail($id);
        $oldJumlah = $transaction->jumlah;
        
        $request->validate([
            'barang_id' => 'required|exists:barang_persediaans,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal_keluar' => 'required|date',
            'instruktur' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'gambar.image' => 'File yang diupload harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus berupa: jpeg, png, jpg, gif.',
            'gambar.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.'
        ]);

        $barang = BarangPersediaan::findOrFail($request->barang_id);

        try {
            DB::transaction(function () use ($transaction, $barang, $oldJumlah, $request) {
                $lama = BarangPersediaan::find($transaction->barang_id);
                if ($lama) {
                    $lama->increment('jumlah', $oldJumlah);
                }
                StokGuard::kurangiMaster($barang, (int) $request->jumlah, $barang->nama_barang);
            });
        } catch (StokTidakCukupException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        $data = [
            'barang_id' => $request->barang_id,
            'nama_barang' => $barang->nama_barang,
            'jumlah' => $request->jumlah,
            'tanggal_keluar' => $request->tanggal_keluar,
            'instruktur' => $request->instruktur,
            'keterangan' => $request->keterangan,
        ];

        // Handle image upload
        if ($request->hasFile('gambar')) {
            // Delete old image if exists
            if ($transaction->gambar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($transaction->gambar);
            }
            
            $gambar = $request->file('gambar');
            $gambarName = time() . '_' . $gambar->getClientOriginalName();
            $gambarPath = $gambar->storeAs('barang_persediaan_transaksi_keluar', $gambarName, 'public');
            $data['gambar'] = $gambarPath;
        } elseif ($request->input('hapus_gambar') == 1) {
            // Delete image if user chooses to delete
            if ($transaction->gambar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($transaction->gambar);
                $data['gambar'] = null;
            }
        } else {
            unset($data['gambar']); // Don't update gambar field if no new file
        }

        $transaction->update($data);
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id,
        'activity'   => 'Mengupdate Transaksi Persediaan Keluar ID: ' . $id,
        'url'        => $request->fullUrl(),
        'ip_address' => $request->ip(),
        'user_agent' => $request->header('User-Agent'),
        'created_at' => now(),
    ]);

        return redirect()->route('barang-persediaan-transactions.keluar.index')->with('success', 'Transaksi barang persediaan keluar berhasil diperbarui');
    }

    public function destroyKeluar($id)
    {
        $transaction = BarangPersediaanKeluar::findOrFail($id);
        $barang = BarangPersediaan::find($transaction->barang_id);
        
        if ($barang) {
            $barang->increment('jumlah', $transaction->jumlah);
        }
        
        \Illuminate\Support\Facades\DB::table('activity_logs')->insert([
        'user_id'    => auth()->user()->id,
        'activity'   => 'Menghapus Transaksi Persediaan Keluar: ' . $transaction->nama_barang,
        'url'        => request()->fullUrl(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->header('User-Agent'),
        'created_at' => now(),
    ]);
    $transaction->delete();

        return redirect()->route('barang-persediaan-transactions.keluar.index')->with('success', 'Transaksi barang persediaan keluar berhasil dihapus');
    }
    
    public function exportPdf($id)
    {
        $transaction = BarangPersediaanKeluar::with(['barang', 'gudang', 'kejuruan'])->findOrFail($id);
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('barang-persediaan-transactions.keluar.pdf', compact('transaction'));
        return $pdf->download('barang_persediaan_keluar_' . date('Y-m-d_H-i-s') . '.pdf');
    }

    public function exportDocx($id)
    {
        $transaction = BarangPersediaanKeluar::with(['barang', 'gudang', 'kejuruan'])->findOrFail($id);

        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(11);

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
        $leftNoSpace = ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::LEFT, 'spaceAfter' => 0, 'spaceBefore' => 0];

        // Header
         $headerTable = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'cellMargin' => 0]);
        $headerTable->addRow();
        
        $kopCell = $headerTable->addCell(10000, ['valign' => 'center']);
        
        // Path ke folder: public_html/inventaris/image/kop-new.png
        // public_path() secara default mengarah ke folder public aplikasi Laravel
        // Ganti bagian ini:
        // $kopPath = public_path('inventaris/image/kop-new.png');
        
        // Menjadi ini (path absolut sesuai dengan struktur di server Anda):
        $kopPath = '/home/bpvpkendari/public_html/inventaris-update/image/kop-new.png';
        
        if(file_exists($kopPath)) {
            $kopCell->addImage($kopPath, [
                'width' => 500, 
                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
            ]);
        } else {
            $kopCell->addText('File tidak ditemukan di: ' . $kopPath, ['color' => 'FF0000']);
        }

        $section->addTextBreak(1, ['size' => 5]);

        // Title
        $section->addText('SURAT PENGELUARAN BAHAN', ['bold' => true, 'underline' => 'single', 'size' => 12], $centerNoSpace);
        $section->addText('Nomor :         ', ['size' => 11], $centerNoSpace);
        $section->addTextBreak(1, ['size' => 10]);

        // Intro
        $section->addText('Sehubungan dengan kebutuhan alat tulis kantor untuk menunjang operasional BPVP KENDARI, kami Mengeluarkan bahan dengan spesifikasi sebagai berikut:', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);

        

        $related = BarangPersediaanKeluar::with(['barang'])
            ->where('tanggal_keluar', $transaction->tanggal_keluar)
            ->where('instruktur', $transaction->instruktur)
            ->where('kejuruan_id', $transaction->kejuruan_id)
            ->get();

        // Content Table
        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 50,
            'alignment' => \PhpOffice\PhpWord\SimpleType\JcTable::CENTER,
            'width' => 100 * 50,
            'unit' => 'pct'
        ]);
        
        $headerStyle = ['bold' => true, 'size' => 9];
        $headerBg = ['bgColor' => 'E7E6E6', 'valign' => 'center'];
        
        $table->addRow(350, ['exactHeight' => true]);
        $table->addCell(600, $headerBg)->addText('NO', $headerStyle, $centerNoSpace);
        $table->addCell(3600, $headerBg)->addText('NAMA BARANG', $headerStyle, $centerNoSpace);
        $table->addCell(2900, $headerBg)->addText('SPESIFIKASI', $headerStyle, $centerNoSpace);
        $table->addCell(1500, $headerBg)->addText('JUMLAH', $headerStyle, $centerNoSpace);
        $table->addCell(1400, $headerBg)->addText('KETERANGAN', $headerStyle, $centerNoSpace);

        $rowCount = 0;
        foreach ($related as $i => $tx) {
            $table->addRow(300);
            $table->addCell(600, ['valign' => 'center'])->addText((string)($i + 1), [], $centerNoSpace);
            $table->addCell(3600, ['valign' => 'center'])->addText($tx->nama_barang ?? '-', [], $noSpace);
            $table->addCell(2900, ['valign' => 'center'])->addText(optional($tx->barang)->spesifikasi ?? '-', [], $noSpace);
            $table->addCell(1500, ['valign' => 'center'])->addText((string)$tx->jumlah, [], $centerNoSpace);
            $table->addCell(1400, ['valign' => 'center'])->addText('', [], $noSpace);
            $rowCount++;
        }
        
        // Fill up to 10 rows
        for ($i = $rowCount; $i < 10; $i++) {
            $table->addRow(300);
            $table->addCell(600)->addText((string)($i + 1), [], $centerNoSpace);
            $table->addCell(3600)->addText('', [], $noSpace);
            $table->addCell(2900)->addText('', [], $noSpace);
            $table->addCell(1500)->addText('', [], $noSpace);
            $table->addCell(1400)->addText('', [], $noSpace);
        }

        $section->addTextBreak(1, ['size' => 10]);
        $section->addText('Demikianlah surat pengeluaran ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih', [], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::BOTH, 'spaceAfter' => 100]);

        // Footer signatures
        $sigTable = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'cellMargin' => 0]);
        
        $displayDate = \Carbon\Carbon::parse($transaction->tanggal_keluar)->translatedFormat('d F Y');
        
        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText("Kendari, $displayDate", [], $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('Penerima Barang', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Petugas Gudang', [], $centerNoSpace);

        $sigTable->addRow(700, ['exactHeight' => true]);
        $sigTable->addCell(5000)->addText('');
        $sigTable->addCell(5000)->addText('');

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('................................', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('Amirullah, SE', ['bold' => true], $centerNoSpace);

        $sigTable->addRow();
        $sigTable->addCell(5000)->addText('', [], $centerNoSpace);
        $sigTable->addCell(5000)->addText('NIP. 19790611 200901 1 006', [], $centerNoSpace);

        $section->addTextBreak(1, ['size' => 5]);

        // Knowing/Mengetahui
        $mengTable = $section->addTable(['width' => 100 * 50, 'unit' => 'pct', 'cellMargin' => 0]);
        $mengTable->addRow();
        $mengCell = $mengTable->addCell(10000);
        $mengCell->addText('Mengetahui,', [], $centerNoSpace);
        $mengCell->addText('KASUBAG UMUM', ['bold' => true], $centerNoSpace);
        $mengCell->addTextBreak(2);
        $mengCell->addText('ANSHARI, S.Sos., M.Ak', ['bold' => true, 'underline' => 'single'], $centerNoSpace);
        $mengCell->addText('NIP. 19770731 200312 1 007', [], $centerNoSpace);

        $filename = 'SURAT_PENGELUARAN_BARANG_' . date('Y-m-d_H-i-s') . '.docx';
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);
    }
}
