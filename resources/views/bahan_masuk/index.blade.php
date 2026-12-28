@extends('layouts.kai')

@section('title', 'Data Bahan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Data Bahan Masuk</h4>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('bahan-masuk.transaksi.index') }}" class="btn btn-info btn-sm text-white">
                            <i class="fas fa-list-alt"></i> Lihat Transaksi
                        </a>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importBahanMasukModal">
                            <i class="fas fa-file-excel"></i> Import Excel
                        </button>
                        <a href="{{ route('bahan-masuk.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah Data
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

                @if (session('confirm_missing'))
                    <!-- Modal Konfirmasi Missing Bahan -->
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
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-warning">Ya, Lanjutkan</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <form method="GET" action="{{ route('bahan-masuk.index') }}" class="mb-3" id="filterForm">
                    <div class="row">
                        <!-- Filter Kejuruan -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Filter Kejuruan</label>
                                <!-- Panggil resetKejuruan() -->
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
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Filter Program Pelatihan</label>
                                <!-- Panggil resetProgram() -->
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
                        <div class="col-md-4">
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
                    </div>
                </form>

                <!-- Tambahkan script ini tepat di bawah form -->
                <script>
                    document.addEventListener("DOMContentLoaded", function() {
                        @if (session('confirm_missing'))
                            var myModal = new bootstrap.Modal(document.getElementById('missingBahanModal'));
                            myModal.show();
                        @endif
                    });

                    function resetKejuruan() {
                        // Jika Kejuruan diubah, kosongkan pilihan Program dan Paket
                        document.getElementById('program_pelatihan_id').value = '';
                        document.getElementById('paket_id').value = '';
                        document.getElementById('filterForm').submit();
                    }

                    function resetProgram() {
                        // Jika Program diubah, kosongkan hanya pilihan Paket
                        document.getElementById('paket_id').value = '';
                        document.getElementById('filterForm').submit();
                    }
                </script>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Nama Bahan</th>
                                <th>Spesifikasi</th>
                                <th>Kejuruan</th>
                                <th>Nama Pelatihan</th>
                                <th>Paket</th>
                                <th>Hari/Tanggal</th>
                                <th>Penerima Barang</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bahanMasuk as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($bahanMasuk->currentPage() - 1) * $bahanMasuk->perPage() }}</td>
                                    <td>{{ $item->nama_bahan ?? $item->bahan->nama_bahan ?? '-' }}</td>
                                    <td>{{ $item->bahan->spesifikasi ?? '-' }}</td>
                                    <td>{{ $item->kejuruan->nama_kejuruan ?? '-' }}</td>
                                    <td>{{ $item->bahan->programPelatihan->nama_program ?? '-' }}</td>
                                    <td>{{ $item->paket->nama_paket ?? '-' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($item->tanggal_masuk)->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                                    <td>{{ $item->penerima_barang ?? '-' }}</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('bahan-masuk.show', $item->id) }}" 
                                                class="btn btn-info btn-sm" title="Detail">
                                                <i class="fa fa-eye" style="color: white;"></i> Detail
                                            </a>
                                            <a href="{{ route('bahan-masuk.edit', $item->id) }}" 
                                                class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit" style="color: white;"></i> Edit
                                            </a>
                                            <form action="{{ route('bahan-masuk.destroy', $item->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fa fa-trash" style="color: white;"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">Belum ada data bahan masuk</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $bahanMasuk->firstItem() ?: 0 }} to {{ $bahanMasuk->lastItem() ?: 0 }} of {{ $bahanMasuk->total() }} entries
                    </div>
                    <div>
                        {{ $bahanMasuk->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Excel Bahan Masuk -->
<div class="modal fade" id="importBahanMasukModal" tabindex="-1" aria-labelledby="importBahanMasukModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importBahanMasukModalLabel">Import Data Bahan Masuk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('bahan-masuk.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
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
                        <p class="mb-1"><strong>Keterangan:</strong></p>
                        <p class="mb-0">
                            <ul class="mb-0">
                                <li>Kolom <code>satuan</code> dan <code>spesifikasi</code> bersifat opsional. Jika bahan belum ada di master data, maka akan dibuat otomatis menggunakan spesifikasi & satuan yang Anda ketik (jika kosong, diisi dengan default).</li>
                                <li>Semua bahan di dalam Excel akan masuk ke dalam 1 transaksi yang sama menggunakan informasi form di atas.</li>
                                <li>Gunakan kode paket yang sesuai (misal: <code>SE01</code>).</li>
                            </ul>
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-import"></i> Import & Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection