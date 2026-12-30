@extends('layouts.kai')

@section('title', 'Konversi ke Format Master')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-file-excel"></i> Konversi ke Format Master
            </h6>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="alert alert-info">
                File Excel invoice / surat jalan dari penyedia tidak perlu lagi di-copy-paste
                manual ke file master. Upload file-nya di sini, pilih sheet yang mau dimasukkan,
                isi kode paket tiap sheet, periksa pratinjaunya, lalu unduh file Excel format
                master yang siap diimpor lewat menu import seperti biasa.
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h6 class="font-weight-bold">1. Dari file Excel surat jalan</h6>
                    <form method="POST" action="{{ route('admin-gudang.konversi.baca-excel') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <input type="file" name="file_excel" class="form-control" accept=".xls,.xlsx" required>
                            <small class="text-muted">Format .xls / .xlsx, maksimal 10 MB. Sheet rekap/invoice yang tidak ada tabel bahannya akan ditandai dan tidak bisa dipilih.</small>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload &amp; Baca Sheet
                        </button>
                    </form>
                </div>
                <div class="col-md-6">
                    <h6 class="font-weight-bold">2. Dari foto surat jalan</h6>
                    @if($fotoAktif)
                        <form method="POST" action="{{ route('admin-gudang.konversi.baca-foto') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <input type="file" name="file_foto" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                <small class="text-muted">Foto surat jalan yang sudah dicetak (JPG/PNG/WebP, maksimal 10 MB). Hasil bacaan AI tetap wajib diperiksa di pratinjau sebelum diunduh.</small>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-camera"></i> Upload Foto &amp; Baca dengan AI
                            </button>
                        </form>
                    @else
                        <div class="alert alert-warning mb-0">
                            Fitur baca foto belum aktif karena API key AI belum diisi di
                            <code>.env</code> server (<code>GEMINI_API_KEY</code> dari Google AI Studio
                            atau <code>OPENAI_API_KEY</code>). Setelah key diisi, foto surat jalan
                            bisa dibaca otomatis menjadi baris bahan. Konversi dari file Excel
                            di sebelah kiri tetap bisa dipakai penuh.
                        </div>
                    @endif
                </div>
            </div>

            <hr>
            <h6 class="font-weight-bold">Format master yang bisa dihasilkan</h6>
            <ul class="mb-0">
                @foreach($formats as $format)
                    <li>{{ $format['label'] }} — kolom: <code>{{ implode(', ', $format['headers']) }}</code></li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
