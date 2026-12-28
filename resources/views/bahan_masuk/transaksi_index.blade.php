@extends('layouts.kai')

@section('title', 'Record Transaksi Bahan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Record Transaksi Bahan Masuk</h4>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('bahan-masuk.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fa fa-arrow-left"></i> Data Bahan Masuk
                        </a>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importBahanMasukModal">
                            <i class="fas fa-file-excel"></i> Import Excel
                        </button>
                        <a href="{{ route('bahan-masuk.create') }}" class="btn btn-primary btn-sm">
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
                <form method="GET" action="{{ route('bahan-masuk.transaksi.index') }}" class="mb-3" id="filterForm">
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

                        <!-- Cari Kode / Supplier -->
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="search">Cari Transaksi</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="search" name="search" placeholder="Kode / Supplier / Penerima" value="{{ request('search') }}">
                                    <button class="btn btn-primary btn-sm" type="submit">
                                        <i class="fa fa-search"></i>
                                    </button>
                                    @if(request()->anyFilled(['kejuruan_id', 'program_pelatihan_id', 'paket_id', 'search']))
                                        <a href="{{ route('bahan-masuk.transaksi.index') }}" class="btn btn-secondary btn-sm" title="Reset Filter">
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
                                <th class="text-center" style="width: 85px; line-height: 1.2;">Kode<br>Transaksi</th>
                                <th style="width: 95px;">Kejuruan</th>
                                <th style="min-width: 140px;">Nama Pelatihan</th>
                                <th style="width: 70px;">Paket</th>
                                <th style="width: 100px;">Supplier</th>
                                <th style="width: 100px; white-space: nowrap;">Hari/Tanggal</th>
                                <th style="width: 90px;">Penerima</th>
                                <th class="text-center" style="width: 85px; white-space: nowrap;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transaksiList as $trx)
                                @php
                                    $dates = $trx->tanggal_masuk_list;
                                    $parts = explode('-', $trx->kode_transaksi);
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $loop->iteration + ($transaksiList->currentPage() - 1) * $transaksiList->perPage() }}</td>
                                    <td class="text-center" style="vertical-align: middle;">
                                        @if(count($parts) >= 3)
                                            <span class="badge bg-primary text-white d-inline-block text-center px-2 py-1 shadow-sm" style="font-size: 0.75rem; line-height: 1.25; font-family: Consolas, 'Courier New', monospace; letter-spacing: 0.3px;">
                                                <i class="fas fa-barcode me-1"></i>{{ $parts[0] }}-{{ $parts[1] }}-<br>
                                                {{ implode('-', array_slice($parts, 2)) }}
                                            </span>
                                        @elseif(count($parts) == 2)
                                            <span class="badge bg-primary text-white d-inline-block text-center px-2 py-1 shadow-sm" style="font-size: 0.75rem; line-height: 1.25; font-family: Consolas, 'Courier New', monospace;">
                                                <i class="fas fa-barcode me-1"></i>{{ $parts[0] }}-<br>
                                                {{ $parts[1] }}
                                            </span>
                                        @else
                                            <span class="badge bg-primary text-white" style="font-size: 0.78rem;">
                                                <i class="fas fa-barcode me-1"></i> {{ $trx->kode_transaksi }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $trx->kejuruan->nama_kejuruan ?? '-' }}</td>
                                    <td>{{ $trx->paket->programPelatihan->nama_program ?? '-' }}</td>
                                    <td>{{ $trx->paket->nama_paket ?? '-' }}</td>
                                    <td><strong>{{ $trx->supplier ?? '-' }}</strong></td>
                                    <td>
                                        <div style="white-space: nowrap; font-weight: 500;">
                                            {{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->locale('id')->translatedFormat('d/m/Y') }}
                                        </div>
                                        <small class="text-muted d-block" style="font-size: 11px; line-height: 1.1;">
                                            {{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->locale('id')->translatedFormat('l') }}
                                        </small>
                                        @if($dates->count() > 1)
                                            <span class="badge bg-warning text-dark mt-1" style="font-size: 10px; padding: 2px 5px;" title="Transaksi ini memiliki {{ $dates->count() }} kali penerimaan bertahap">
                                                <i class="fas fa-layer-group"></i> {{ $dates->count() }} Tahap
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $trx->penerima_barang ?? '-' }}</td>
                                    <td class="text-center" style="width: 85px; vertical-align: middle;">
                                        <div class="d-flex flex-column gap-1 mx-auto" style="width: 80px;">
                                            <a href="{{ route('bahan-masuk.transaksi.show', $trx->id) }}" 
                                                class="btn btn-info btn-xs text-white px-1 py-1 w-100 d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                style="font-size: 11px; font-weight: 500; border-radius: 4px; line-height: 1.2; text-decoration: none;" 
                                                title="Lihat Detail Transaksi">
                                                <i class="fa fa-eye me-1"></i> Detail
                                            </a>
                                            <a href="{{ route('bahan-masuk.bertahap', $trx->id) }}" 
                                                class="btn btn-success btn-xs text-white px-1 py-1 w-100 d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                style="font-size: 11px; font-weight: 500; border-radius: 4px; line-height: 1.2; text-decoration: none;" 
                                                title="Input Bahan Masuk Bertahap">
                                                <i class="fa fa-plus-circle me-1"></i> Bertahap
                                            </a>
                                            <form action="{{ route('bahan-masuk.transaksi.destroy', $trx->id) }}" 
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
                                    <td colspan="9" class="text-center py-4">Belum ada record transaksi bahan masuk</td>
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

@if (session('confirm_missing'))
    <div class="modal fade" id="missingBahanModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="missingBahanModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="missingBahanModalLabel"><i class="fas fa-exclamation-triangle"></i> Konfirmasi Master Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Terdapat <strong>{{ session('missing_count') }}</strong> data barang yang saat ini tidak memiliki data master pelatihan.</p>
                    <div class="form-group mb-3">
                        <label class="mb-1"><strong>Daftar Barang Belum Terdaftar:</strong></label>
                        <select class="form-control" size="5">
                            @foreach(session('missing_list_array') as $item)
                                <option disabled>{{ $item }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="mb-0">Data ini otomatis akan di-input ke master data bahan. Lanjutkan?</p>
                </div>
                <div class="modal-footer">
                    <form action="{{ route('bahan-masuk.import.confirm') }}" method="POST">
                        @csrf
                        <input type="hidden" name="temp_file" value="{{ session('temp_file') }}">
                        <input type="hidden" name="tanggal_masuk" value="{{ session('t_tanggal_masuk') }}">
                        <input type="hidden" name="supplier" value="{{ session('t_supplier') }}">
                        <input type="hidden" name="penerima_barang" value="{{ session('t_penerima_barang') }}">
                        <input type="hidden" name="keterangan" value="{{ session('t_keterangan') }}">
                        <input type="hidden" name="return_to" value="{{ session('return_to') }}">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Ya, Lanjutkan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="modal fade" id="importBahanMasukModal" tabindex="-1" aria-labelledby="importBahanMasukModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importBahanMasukModalLabel">Import Data Bahan Masuk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('bahan-masuk.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="return_to" value="records">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_masuk" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_masuk" id="tanggal_masuk" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="supplier" class="form-label">Supplier <span class="text-danger">*</span></label>
                            <input type="text" name="supplier" id="supplier" class="form-control" placeholder="Masukkan nama supplier" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label for="penerima_barang" class="form-label">Penerima Barang <span class="text-danger">*</span></label>
                            <input type="text" name="penerima_barang" id="penerima_barang" class="form-control" placeholder="Masukkan nama penerima" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <textarea name="keterangan" id="keterangan" class="form-control" rows="2" placeholder="Keterangan tambahan (opsional)"></textarea>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="file_excel" class="form-label">Pilih File Excel Daftar Bahan (.xls, .xlsx) <span class="text-danger">*</span></label>
                        <input type="file" name="file_excel" id="file_excel" class="form-control" accept=".xls,.xlsx" required>
                    </div>
                    <div class="alert alert-info mb-0">
                        <strong>Format Excel:</strong>
                        <p class="mb-2">Baris pertama (header) di Excel cukup menggunakan kolom-kolom ini:</p>
                        <code>kejuruan, program_pelatihan, kode_paket, nama_bahan, spesifikasi, jumlah, satuan</code>
                        <hr>
                        <ul class="mb-0">
                            <li>Kolom <code>satuan</code> dan <code>spesifikasi</code> bersifat opsional. Jika bahan belum ada di master data, data dapat dibuat otomatis menggunakan spesifikasi dan satuan.</li>
                            <li>Semua bahan di dalam Excel akan masuk ke dalam 1 transaksi yang sama menggunakan informasi form di atas.</li>
                            <li>Gunakan kode paket yang sesuai (misal: <code>SE01</code>).</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-file-import"></i> Import &amp; Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@if (session('confirm_missing'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            new bootstrap.Modal(document.getElementById('missingBahanModal')).show();
        });
    </script>
@endif
@endsection
