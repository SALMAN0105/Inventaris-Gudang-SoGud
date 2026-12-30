<?php

namespace App\Http\Controllers;

use App\Support\KonversiStruktur;
use App\Support\MasterFormatConverter;
use App\Support\SuratJalanExcelParser;
use App\Support\SuratJalanPhotoReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Konversi ke Format Master (khusus Admin Gudang).
 *
 * Alur: upload Excel surat jalan / foto -> pilih sheet dan isi
 * kode per sheet -> pratinjau yang bisa diedit -> unduh file
 * Excel format master siap diimpor. Tidak mengubah data gudang;
 * hasil konversi tetap diperiksa user lalu diimpor lewat menu
 * import yang sudah ada.
 */
class AdminGudangKonversiController extends Controller
{
    private const SESSION_KEY = 'konversi_master';

    public function index(SuratJalanPhotoReader $photoReader)
    {
        return view('admin_gudang.konversi.index', [
            'formats' => MasterFormatConverter::formats(),
            'fotoAktif' => $photoReader->isConfigured(),
        ]);
    }

    public function bacaExcel(Request $request, SuratJalanExcelParser $parser)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xls,xlsx|max:10240',
        ], [
            'file_excel.required' => 'Pilih file Excel surat jalan dulu.',
            'file_excel.mimes' => 'File harus berupa Excel (.xls atau .xlsx).',
            'file_excel.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('file_excel');

        try {
            $sheets = $parser->parse($file->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('error', 'File Excel tidak bisa dibaca. Pastikan file-nya tidak rusak dan bukan file terproteksi kata sandi.');
        }

        if (! collect($sheets)->contains('ada_tabel', true)) {
            return back()->with('error', 'Tidak ada sheet yang berisi tabel bahan (kolom NAMA BAHAN) di file itu.');
        }

        $request->session()->put(self::SESSION_KEY, [
            'sumber' => $file->getClientOriginalName(),
            'sheets' => $sheets,
        ]);

        return redirect()->route('admin-gudang.konversi.pilih-sheet');
    }

    public function bacaFoto(Request $request, SuratJalanPhotoReader $photoReader)
    {
        $request->validate([
            'file_foto' => 'required|file|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'file_foto.required' => 'Pilih foto surat jalannya dulu.',
            'file_foto.mimes' => 'Foto harus berupa gambar JPG, PNG, atau WebP.',
            'file_foto.max' => 'Ukuran foto maksimal 10 MB.',
        ]);

        if (! $photoReader->isConfigured()) {
            return back()->with('error', 'Fitur baca foto belum aktif: API key AI belum diisi di .env server (GEMINI_API_KEY atau OPENAI_API_KEY). Konversi dari file Excel tetap bisa dipakai.');
        }

        $file = $request->file('file_foto');

        try {
            $hasil = $photoReader->read($file->getRealPath(), $file->getMimeType());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->session()->put(self::SESSION_KEY, [
            'sumber' => $file->getClientOriginalName(),
            'sheets' => [[
                'nama_sheet' => 'Foto surat jalan',
                'kejuruan' => $hasil['kejuruan'],
                'program' => $hasil['program'],
                'ada_tabel' => true,
                'items' => $hasil['items'],
            ]],
        ]);

        return redirect()->route('admin-gudang.konversi.pilih-sheet');
    }

    public function pilihSheet(Request $request)
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! $data) {
            return redirect()->route('admin-gudang.konversi.index')
                ->with('error', 'Upload file Excel atau foto surat jalannya dulu.');
        }

        $struktur = KonversiStruktur::struktur();

        // Kejuruan dan program dari kop dicocokkan otomatis ke
        // struktur terdaftar supaya dropdown langsung terisi.
        $sheets = collect($data['sheets'])->map(function ($sheet) use ($struktur) {
            $sheet['cocok'] = KonversiStruktur::cocokkanKop(
                $sheet['kejuruan'] ?? null,
                $sheet['program'] ?? null,
                $struktur
            );

            return $sheet;
        })->all();

        return view('admin_gudang.konversi.pilih_sheet', [
            'sumber' => $data['sumber'],
            'sheets' => $sheets,
            'struktur' => $struktur,
            'formats' => MasterFormatConverter::formats(),
            'kategoriPersediaan' => MasterFormatConverter::KATEGORI_PERSEDIAAN,
        ]);
    }

    public function pratinjau(Request $request)
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! $data) {
            return redirect()->route('admin-gudang.konversi.index')
                ->with('error', 'Upload file Excel atau foto surat jalannya dulu.');
        }

        $validated = $request->validate([
            'format' => ['required', Rule::in(array_keys(MasterFormatConverter::formats()))],
            'sheet' => 'required|array|min:1',
            'sheet.*.dipilih' => 'nullable|boolean',
            'sheet.*.kejuruan' => 'nullable|string|max:255',
            'sheet.*.program' => 'nullable|string|max:255',
            'sheet.*.kode_paket' => 'nullable|string|max:255',
            'sheet.*.deskripsi' => 'nullable|string|max:1000',
            'sheet.*.kategori' => ['nullable', Rule::in(MasterFormatConverter::KATEGORI_PERSEDIAAN)],
            'sheet.*.lokasi' => 'nullable|string|max:255',
            'sheet.*.kode_barang' => 'nullable|string|max:255',
        ], [
            'sheet.required' => 'Pilih minimal satu sheet yang mau dikonversi.',
        ]);

        $format = $validated['format'];
        $groups = [];
        $errors = [];

        foreach ($validated['sheet'] as $index => $input) {
            if (empty($input['dipilih'])) {
                continue;
            }

            $sheet = $data['sheets'][$index] ?? null;
            if (! $sheet || ! $sheet['ada_tabel']) {
                $errors[] = 'Sheet "'.($sheet['nama_sheet'] ?? $index).'" tidak ada tabel bahannya, tidak bisa dipilih.';
                continue;
            }

            $meta = [
                'nama_sheet' => $sheet['nama_sheet'],
                'kejuruan' => trim($input['kejuruan'] ?? ''),
                'program' => trim($input['program'] ?? ''),
                'kode_paket' => trim($input['kode_paket'] ?? ''),
                'deskripsi' => trim($input['deskripsi'] ?? ''),
                'kategori' => $input['kategori'] ?? 'Perlengkapan Lainnya',
                'lokasi' => trim($input['lokasi'] ?? '') ?: 'Gudang',
                'kode_barang' => trim($input['kode_barang'] ?? ''),
            ];

            if ($format !== 'persediaan') {
                if ($meta['kejuruan'] === '') {
                    $errors[] = "Sheet \"{$sheet['nama_sheet']}\": kejuruan wajib dipilih.";
                }
                if ($meta['program'] === '') {
                    $errors[] = "Sheet \"{$sheet['nama_sheet']}\": program pelatihan wajib dipilih.";
                }
                if ($meta['kode_paket'] === '') {
                    $errors[] = "Sheet \"{$sheet['nama_sheet']}\": kode paket wajib dipilih (tiap sheet kodenya sendiri).";
                }
                if ($meta['kejuruan'] !== '' && $meta['program'] !== '' && $meta['kode_paket'] !== ''
                    && ! KonversiStruktur::rantaiValid($meta['kejuruan'], $meta['program'], $meta['kode_paket'], KonversiStruktur::struktur())) {
                    $errors[] = "Sheet \"{$sheet['nama_sheet']}\": kode paket {$meta['kode_paket']} tidak terdaftar di bawah program {$meta['program']} (kejuruan {$meta['kejuruan']}). Pilih dari dropdown supaya selaras dengan struktur pelatihan.";
                }
            }

            $groups[] = ['meta' => $meta, 'items' => $sheet['items']];
        }

        if ($groups === [] && $errors === []) {
            $errors[] = 'Pilih minimal satu sheet yang mau dikonversi.';
        }
        if ($errors !== []) {
            return back()->withInput()->with('error', implode(' ', $errors));
        }

        return view('admin_gudang.konversi.pratinjau', [
            'sumber' => $data['sumber'],
            'format' => $format,
            'formatLabel' => MasterFormatConverter::formats()[$format]['label'],
            'headers' => MasterFormatConverter::formats()[$format]['headers'],
            'groups' => $groups,
            'kategoriPersediaan' => MasterFormatConverter::KATEGORI_PERSEDIAAN,
        ]);
    }

    public function unduh(Request $request)
    {
        $validated = $request->validate([
            'format' => ['required', Rule::in(array_keys(MasterFormatConverter::formats()))],
            'sumber' => 'nullable|string|max:255',
            'groups' => 'required|array|min:1',
            'groups.*.meta.nama_sheet' => 'nullable|string|max:255',
            'groups.*.meta.kejuruan' => 'nullable|string|max:255',
            'groups.*.meta.program' => 'nullable|string|max:255',
            'groups.*.meta.kode_paket' => 'nullable|string|max:255',
            'groups.*.meta.deskripsi' => 'nullable|string|max:1000',
            'groups.*.meta.kategori' => ['nullable', Rule::in(MasterFormatConverter::KATEGORI_PERSEDIAAN)],
            'groups.*.meta.lokasi' => 'nullable|string|max:255',
            'groups.*.meta.kode_barang' => 'nullable|string|max:255',
            'groups.*.items' => 'required|array|min:1',
            'groups.*.items.*.nama' => 'required|string|max:255',
            'groups.*.items.*.spesifikasi' => 'nullable|string|max:1000',
            'groups.*.items.*.jumlah' => 'required|numeric|min:0',
            'groups.*.items.*.satuan' => 'nullable|string|max:100',
        ], [
            'groups.required' => 'Tidak ada data yang dikonversi. Ulangi dari upload file.',
            'groups.*.items.*.nama.required' => 'Nama bahan/barang tidak boleh kosong. Hapus baris yang tidak dipakai.',
            'groups.*.items.*.jumlah.numeric' => 'Jumlah harus berupa angka.',
        ]);

        $format = $validated['format'];
        $groups = [];

        foreach ($validated['groups'] as $group) {
            $meta = $group['meta'] ?? [];
            foreach (['kejuruan', 'program', 'kode_paket', 'deskripsi', 'lokasi', 'kode_barang'] as $field) {
                $meta[$field] = trim($meta[$field] ?? '');
            }
            $meta['kategori'] = $meta['kategori'] ?? 'Perlengkapan Lainnya';
            $meta['lokasi'] = $meta['lokasi'] ?: 'Gudang';

            if ($format !== 'persediaan' && ($meta['kejuruan'] === '' || $meta['program'] === '' || $meta['kode_paket'] === '')) {
                return back()->withInput()
                    ->with('error', 'Kejuruan, program pelatihan, dan kode paket wajib diisi untuk setiap sheet.');
            }

            $items = [];
            foreach ($group['items'] as $item) {
                $jumlah = $item['jumlah'] + 0;
                $items[] = [
                    'nama' => trim($item['nama']),
                    'spesifikasi' => trim($item['spesifikasi'] ?? ''),
                    'jumlah' => floor((float) $jumlah) === (float) $jumlah ? (int) $jumlah : (float) $jumlah,
                    'satuan' => trim($item['satuan'] ?? ''),
                ];
            }

            $groups[] = ['meta' => $meta, 'items' => $items];
        }

        $definition = MasterFormatConverter::formats()[$format];
        $filename = $definition['file'].'-'.now()->format('Y-m-d').'.xlsx';
        $tempPath = tempnam(sys_get_temp_dir(), 'konversi-master-');

        try {
            $totalBaris = MasterFormatConverter::writeXlsx($format, $groups, $tempPath);
        } catch (\Throwable $e) {
            @unlink($tempPath);
            return back()->withInput()->with('error', 'File hasil konversi gagal dibuat. Coba lagi.');
        }

        $this->catatLog($request, $definition['label'], $validated['sumber'] ?? null, count($groups), $totalBaris);
        $request->session()->forget(self::SESSION_KEY);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function catatLog(Request $request, string $formatLabel, ?string $sumber, int $jumlahSheet, int $totalBaris): void
    {
        try {
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->getKey(),
                'activity' => 'Mengonversi '.($sumber ? "file {$sumber}" : 'surat jalan')
                    ." ({$jumlahSheet} sheet, {$totalBaris} baris) ke format master {$formatLabel}",
                'url' => $request->url(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
