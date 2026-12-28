@extends('layouts.kai')

@section('title', 'Record Transaksi Bahan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Record Transaksi Bahan Keluar</h4>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('bahan-keluar.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fa fa-arrow-left"></i> Data Bahan Keluar
                        </a>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                            <i class="fas fa-file-excel"></i> Import Excel
                        </button>
                        <a href="{{ route('bahan-keluar.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah Transaksi
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Form Filter -->
                <form method="GET" action="{{ route('bahan-keluar.transaksi.index') }}" class="mb-3" id="filterForm">
                    <div class="row g-2">
                        <!-- Filter Kejuruan -->
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="kejuruan_id">Filter Kejuruan</label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" onchange="resetKejuruan()">
                                    <option value="">-- Semua Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ request('kejuruan_id') == $kejuruan->id ? 'selected' : '' }}>
                                            {{ $kejuruan->kode_kejuruan }} - {{ $kejuruan->nama_kejuruan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Filter Program Pelatihan -->
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Filter Program Pelatihan</label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" onchange="resetProgram()">
                                    <option value="">-- Semua Program Pelatihan --</option>
                                    @foreach($programPelatihanList as $program)
                                        <option value="{{ $program->id }}" {{ request('program_pelatihan_id') == $program->id ? 'selected' : '' }}>
                                            {{ $program->nama_program }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Filter Paket -->
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="paket_id">Filter Paket</label>
                                <select class="form-control" id="paket_id" name="paket_id" onchange="this.form.submit()">
                                    <option value="">-- Semua Paket --</option>
                                    @foreach($paketList as $paket)
                                        <option value="{{ $paket->id }}" {{ request('paket_id') == $paket->id ? 'selected' : '' }}>
                                            {{ $paket->nama_paket }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Cari Kode / Instruktur -->
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="search">Cari Transaksi</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="search" name="search" placeholder="Kode Transaksi / Instruktur" value="{{ request('search') }}">
                                    <button class="btn btn-primary btn-sm" type="submit">
                                        <i class="fa fa-search"></i>
                                    </button>
                                    @if(request()->anyFilled(['kejuruan_id', 'program_pelatihan_id', 'paket_id', 'search']))
                                        <a href="{{ route('bahan-keluar.transaksi.index') }}" class="btn btn-secondary btn-sm" title="Reset Filter">
                                            <i class="fa fa-sync"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <script>
                    function resetKejuruan() {
                        document.getElementById('program_pelatihan_id').value = '';
                        document.getElementById('paket_id').value = '';
                        document.getElementById('filterForm').submit();
                    }

                    function resetProgram() {
                        document.getElementById('paket_id').value = '';
                        document.getElementById('filterForm').submit();
                    }
                </script>

                <div class="table-responsive">
                    <table class="table table-sm table-striped table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th width="3%" class="text-center">No</th>
                                <th class="text-center" style="width: 80px; line-height: 1.2;">Kode<br>Transaksi</th>
                                <th style="width: 95px;">Kejuruan</th>
                                <th style="min-width: 140px;">Nama Pelatihan</th>
                                <th style="width: 70px;">Paket</th>
                                <th style="width: 110px;">Instruktur</th>
                                <th style="width: 100px; white-space: nowrap;">Hari/Tanggal</th>
                                <th class="text-center" style="width: 85px;">Status</th>
                                <th class="text-center" style="width: 85px; white-space: nowrap;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transaksiList as $trx)
                                @php
                                    $parts = explode('-', $trx->kode_transaksi);
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $loop->iteration + ($transaksiList->currentPage() - 1) * $transaksiList->perPage() }}</td>
                                    <td class="text-center" style="vertical-align: middle;">
                                        @if(count($parts) >= 3)
                                            <span class="badge bg-danger text-white d-inline-block text-center px-1 py-1 shadow-sm" style="font-size: 0.72rem; line-height: 1.15; font-family: Consolas, 'Courier New', monospace; letter-spacing: 0.2px;">
                                                {{ $parts[0] }}-<br>
                                                {{ $parts[1] }}-<br>
                                                {{ implode('-', array_slice($parts, 2)) }}
                                            </span>
                                        @elseif(count($parts) == 2)
                                            <span class="badge bg-danger text-white d-inline-block text-center px-1 py-1 shadow-sm" style="font-size: 0.72rem; line-height: 1.15; font-family: Consolas, 'Courier New', monospace;">
                                                {{ $parts[0] }}-<br>
                                                {{ $parts[1] }}
                                            </span>
                                        @else
                                            <span class="badge bg-danger text-white" style="font-size: 0.75rem;">
                                                {{ $trx->kode_transaksi }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $trx->kejuruan->nama_kejuruan ?? '-' }}</td>
                                    <td>{{ $trx->paket->programPelatihan->nama_program ?? '-' }}</td>
                                    <td>{{ $trx->paket->nama_paket ?? '-' }}</td>
                                    <td><strong>{{ $trx->instruktur ?? '-' }}</strong></td>
                                    <td>
                                        <div style="white-space: nowrap; font-weight: 500;">
                                            {{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->locale('id')->translatedFormat('d/m/Y') }}
                                        </div>
                                        <small class="text-muted d-block" style="font-size: 11px; line-height: 1.1;">
                                            {{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->locale('id')->translatedFormat('l') }}
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge 
                                            @if($trx->status == 'menunggu' || $trx->status == 'pending') bg-warning text-dark 
                                            @elseif($trx->status == 'disetujui' || $trx->status == 'approved') bg-success 
                                            @elseif($trx->status == 'ditolak' || $trx->status == 'rejected') bg-danger 
                                            @else bg-secondary text-white 
                                            @endif">
                                            {{ ucfirst($trx->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center" style="width: 85px; vertical-align: middle;">
                                        <div class="d-flex flex-column gap-1 mx-auto" style="width: 80px;">
                                            <a href="{{ route('bahan-keluar.transaksi.show', $trx->id) }}" 
                                                class="btn btn-info btn-xs text-white px-1 py-1 w-100 d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                style="font-size: 11px; font-weight: 500; border-radius: 4px; line-height: 1.2; text-decoration: none;" 
                                                title="Lihat Detail Transaksi">
                                                <i class="fa fa-eye me-1"></i> Detail
                                            </a>
                                            <a href="{{ route('bahan-keluar.docx', $trx->id) }}" 
                                                class="btn btn-primary btn-xs text-white px-1 py-1 w-100 d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                style="font-size: 11px; font-weight: 500; border-radius: 4px; line-height: 1.2; text-decoration: none;" 
                                                title="Export Dokumen Word">
                                                <i class="fa fa-file-word me-1"></i> Word
                                            </a>
                                            <form action="{{ route('bahan-keluar.transaksi.destroy', $trx->id) }}" 
                                                  method="POST" class="d-inline w-100 m-0 p-0"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus seluruh data transaksi {{ $trx->kode_transaksi }} beserta seluruh item bahan di dalamnya?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                    class="btn btn-danger btn-xs text-white px-1 py-1 w-100 d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                    style="font-size: 11px; font-weight: 500; border-radius: 4px; line-height: 1.2;" 
                                                    title="Hapus Transaksi">
                                                    <i class="fa fa-trash me-1"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4">Belum ada record transaksi bahan keluar</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $transaksiList->firstItem() ?: 0 }} to {{ $transaksiList->lastItem() ?: 0 }} of {{ $transaksiList->total() }} entries
                    </div>
                    <div>
                        {{ $transaksiList->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="importExcelModalLabel"><i class="fas fa-file-excel"></i> Import Data Bahan Keluar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('bahan-keluar.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="return_to" value="records">
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong>Format Excel:</strong>
                        <p class="mb-2">Baris pertama (header) di Excel dapat menggunakan kolom ini:</p>
                        <code>kejuruan, program_pelatihan, kode_paket, nama_bahan, spesifikasi, jumlah</code>
                        <hr>
                        <ul class="mb-0">
                            <li>Kolom <code>spesifikasi</code> bersifat opsional namun disarankan jika ada beberapa bahan dengan nama sama tetapi ukuran berbeda.</li>
                            <li>Pastikan data bahan sudah terdaftar di Master Data dan stok mencukupi.</li>
                            <li>Jika stok tidak mencukupi, sistem akan menolak proses import baris tersebut.</li>
                            <li>Semua bahan di dalam Excel akan masuk ke dalam 1 transaksi yang sama.</li>
                        </ul>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_keluar_import" class="form-label">Tanggal Keluar <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tanggal_keluar_import" name="tanggal_keluar" required value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="instruktur_import" class="form-label">Instruktur <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="instruktur_import" name="instruktur" placeholder="Masukkan nama instruktur..." required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan_import" class="form-label">Keterangan (Opsional)</label>
                        <textarea class="form-control" id="keterangan_import" name="keterangan" rows="2" placeholder="Masukkan keterangan tambahan..."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="gambar_import" class="form-label">Bukti Gambar (Opsional)</label>
                            <input class="form-control" type="file" id="gambar_import" name="gambar" accept="image/*">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="file_excel_import" class="form-label">File Excel (.xls, .xlsx) <span class="text-danger">*</span></label>
                            <input class="form-control" type="file" id="file_excel_import" name="file_excel" accept=".xls,.xlsx" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Import &amp; Verifikasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if (session('confirm_zero_quantity'))
    <div class="modal fade" id="confirmZeroModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="confirmZeroModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="confirmZeroModalLabel"><i class="fas fa-exclamation-triangle"></i> Konfirmasi Barang Jumlah 0</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">File Excel memiliki baris dengan jumlah 0. Apakah akan tetap dilanjutkan?</p>
                    @if(session('zero_rows'))
                        <div class="alert alert-light border small mb-0">
                            <strong>Detail baris dengan jumlah 0:</strong>
                            <ul class="mb-0">
                                @foreach(session('zero_rows') as $row)
                                    <li>Baris {{ $row['row'] }}: <strong>{{ $row['nama_bahan'] }}</strong> (Jumlah: 0)</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <form action="{{ route('bahan-keluar.import.confirm') }}" method="POST">
                        @csrf
                        <input type="hidden" name="temp_file" value="{{ session('temp_file') }}">
                        <input type="hidden" name="temp_gambar" value="{{ session('temp_gambar') }}">
                        <input type="hidden" name="tanggal_keluar" value="{{ session('t_tanggal_keluar') }}">
                        <input type="hidden" name="instruktur" value="{{ session('t_instruktur') }}">
                        <input type="hidden" name="keterangan" value="{{ session('t_keterangan') }}">
                        <input type="hidden" name="return_to" value="{{ session('return_to') }}">
                        <button type="submit" class="btn btn-warning">Ya, Lanjutkan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            new bootstrap.Modal(document.getElementById('confirmZeroModal')).show();
        });
    </script>
@endif
@endsection
