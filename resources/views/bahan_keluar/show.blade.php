@extends('layouts.kai')

@section('title', 'Detail Bahan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Detail Bahan Keluar</h4>
                        @if($referenceEntry->kode_transaksi)
                            <small class="text-muted">Kode Transaksi: <span class="badge bg-danger text-white"><i class="fas fa-barcode me-1"></i>{{ $referenceEntry->kode_transaksi }}</span></small>
                        @endif
                    </div>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('bahan-keluar.transaksi.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-list-alt"></i> Record Transaksi
                        </a>
                        <a href="{{ route('bahan-keluar.transaksi.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali ke Record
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

                <!-- Informasi Umum Transaksi -->
                <div class="row mb-4 g-3">
                    <div class="col-md-6">
                        <div class="card border shadow-none bg-light h-100 mb-0">
                            <div class="card-body p-3">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-graduation-cap me-2"></i>Informasi Pelatihan</h6>
                                <table class="table table-sm table-borderless mb-0" style="font-size: 14px;">
                                    <tr>
                                        <td width="38%" class="text-muted py-1"><strong>Kejuruan</strong></td>
                                        <td width="4%" class="py-1">:</td>
                                        <td class="py-1"><strong>{{ $referenceEntry->kejuruan->nama_kejuruan ?? '-' }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Nama Pelatihan</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1"><strong>{{ $referenceEntry->paket->programPelatihan->nama_program ?? ($referenceEntry->bahan->programPelatihan->nama_program ?? '-') }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Paket</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1"><span class="badge bg-secondary text-white">{{ $referenceEntry->paket->nama_paket ?? '-' }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Instruktur</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">{{ $referenceEntry->instruktur ?? '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border shadow-none bg-light h-100 mb-0">
                            <div class="card-body p-3">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-file-invoice me-2"></i>Informasi Transaksi</h6>
                                <table class="table table-sm table-borderless mb-0" style="font-size: 14px;">
                                    <tr>
                                        <td width="38%" class="text-muted py-1"><strong>Tanggal Keluar</strong></td>
                                        <td width="4%" class="py-1">:</td>
                                        <td class="py-1">
                                            <i class="far fa-calendar-alt text-primary me-1"></i>
                                            {{ \Carbon\Carbon::parse($referenceEntry->tanggal_keluar)->locale('id')->translatedFormat('l, d F Y') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Status Verifikasi</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">
                                            <span class="badge 
                                                @if($referenceEntry->status == 'menunggu' || $referenceEntry->status == 'pending') bg-warning text-dark 
                                                @elseif($referenceEntry->status == 'disetujui' || $referenceEntry->status == 'approved') bg-success 
                                                @elseif($referenceEntry->status == 'ditolak' || $referenceEntry->status == 'rejected') bg-danger 
                                                @else bg-secondary text-white 
                                                @endif">
                                                {{ ucfirst($referenceEntry->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Total Bahan</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">
                                            <span class="badge bg-info text-dark">{{ $relatedEntries->count() }} Bahan</span>
                                            <span class="badge bg-secondary text-white">{{ $relatedEntries->sum('jumlah') }} Total Kuantitas</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Keterangan</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">{{ $referenceEntry->keterangan ?: '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Detail Bahan Keluar -->
                <div class="table-responsive">
                    <h5 class="mb-3">Daftar Bahan Keluar</h5>
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="25%">Nama Bahan</th>
                                <th width="25%">Spesifikasi</th>
                                <th class="text-center" width="10%">Jumlah</th>
                                <th class="text-center" width="10%">Sisa Bahan</th>
                                <th width="10%">Satuan</th>
                                <th width="15%">Keterangan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($relatedEntries as $index => $entry)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td><strong>{{ $entry->nama_bahan }}</strong></td>
                                <td>{{ $entry->bahan->spesifikasi ?? '-' }}</td>
                                <td class="text-center"><strong>{{ $entry->jumlah }}</strong></td>
                                <td class="text-center"><strong>{{ $entry->sisa_bahan ?? 0 }}</strong></td>
                                <td>{{ $entry->bahan->satuan ?? '-' }}</td>
                                <td>
                                    @php
                                        $quantityHistory = $quantityHistoryByEntry[$entry->id] ?? collect();
                                    @endphp
                                    @if(!empty($entry->keterangan))
                                        <span>{{ $entry->keterangan }}</span>
                                    @endif
                                    @foreach($quantityHistory as $history)
                                        <small class="d-block text-muted mt-1">
                                            Perubahan jumlah: {{ $history->old_quantity }} &rarr; {{ $history->new_quantity }}
                                            ({{ $history->user->name ?? 'Pengguna' }}, {{ $history->created_at->format('d/m/Y H:i') }})
                                        </small>
                                    @endforeach
                                    @if(empty($entry->keterangan) && $quantityHistory->isEmpty())
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editJumlahKeluar{{ $entry->id }}">
                                        <i class="fa fa-edit"></i> Edit Jumlah
                                    </button>
                                    <div class="modal fade" id="editJumlahKeluar{{ $entry->id }}" tabindex="-1" aria-labelledby="editJumlahKeluarLabel{{ $entry->id }}" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content text-start">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="editJumlahKeluarLabel{{ $entry->id }}">Edit Jumlah Bahan Keluar</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="{{ route('bahan-keluar.update-jumlah', $entry->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-body">
                                                        <p><strong>{{ $entry->nama_bahan ?? '-' }}</strong></p>
                                                        <div class="form-group">
                                                            <label for="jumlahKeluar{{ $entry->id }}">Jumlah Keluar</label>
                                                            <input type="number" class="form-control" id="jumlahKeluar{{ $entry->id }}" name="jumlah" min="0" value="{{ $entry->jumlah }}" required>
                                                        </div>
                                                        <small class="text-muted">Jumlah tidak boleh melebihi stok tersedia.</small>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                @php
                    $trxId = $transaksi->id ?? $referenceEntry->transaksi_bahan_id ?? $referenceEntry->id;
                @endphp
                <div class="form-group mt-4 d-flex flex-wrap gap-2">
                    <a href="{{ route('bahan-keluar.transaksi.index') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali ke Record
                    </a>
                    <a href="{{ route('bahan-keluar.docx', $trxId) }}" class="btn btn-primary">
                        <i class="fa fa-file-word"></i> Export Word (DOCX)
                    </a>
                    <a href="{{ route('bahan-keluar.pdf', $trxId) }}" class="btn btn-danger">
                        <i class="fa fa-file-pdf"></i> Export PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
