@extends('layouts.kai')

@section('title', 'Detail Bahan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Detail Bahan Masuk</h4>
                        @php
                            $kodeTrx = $referenceEntry->kode_transaksi ?? ($transaksi->kode_transaksi ?? null);
                        @endphp
                        @if($kodeTrx)
                            <small class="text-muted">Kode Transaksi: <span class="badge bg-primary text-white"><i class="fas fa-barcode me-1"></i>{{ $kodeTrx }}</span></small>
                        @endif
                    </div>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('bahan-masuk.transaksi.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-list-alt"></i> Record Transaksi
                        </a>
                        <a href="{{ route('bahan-masuk.transaksi.index') }}" class="btn btn-secondary btn-sm">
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
                                        <td class="py-1"><strong>{{ $referenceEntry->kejuruan->nama_kejuruan ?? ($transaksi->kejuruan->nama_kejuruan ?? '-') }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Nama Pelatihan</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1"><strong>{{ $referenceEntry->paket->programPelatihan->nama_program ?? ($referenceEntry->bahan->programPelatihan->nama_program ?? ($transaksi->paket->programPelatihan->nama_program ?? '-')) }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Paket</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1"><span class="badge bg-secondary text-white">{{ $referenceEntry->paket->nama_paket ?? ($transaksi->paket->nama_paket ?? '-') }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Penerima Barang</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">
                                            {{ $referenceEntry->penerima_barang ?? ($transaksi->penerima_barang ?? '-') }}
                                            @php
                                                $nipP = $referenceEntry->nip_penerima ?? ($transaksi->nip_penerima ?? null);
                                            @endphp
                                            @if(!empty($nipP))
                                                <span class="text-muted small d-block">
                                                    {{ str_starts_with(strtoupper(trim($nipP)), 'NIP') ? trim($nipP) : 'NIP ' . trim($nipP) }}
                                                </span>
                                            @endif
                                        </td>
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
                                        <td width="38%" class="text-muted py-1"><strong>Supplier</strong></td>
                                        <td width="4%" class="py-1">:</td>
                                        <td class="py-1"><strong>{{ $referenceEntry->supplier ?? ($transaksi->supplier ?? '-') }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Tanggal Transaksi</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">
                                            @php
                                                $uniqueDates = $relatedEntries->pluck('tanggal_masuk')->map(fn($d) => \Carbon\Carbon::parse($d)->format('Y-m-d'))->unique();
                                                $displayDate = $referenceEntry->tanggal_masuk ?? ($transaksi->tanggal_transaksi ?? now());
                                            @endphp
                                            <i class="far fa-calendar-alt text-primary me-1"></i>
                                            {{ \Carbon\Carbon::parse($displayDate)->locale('id')->translatedFormat('l, d F Y') }}
                                            @if($uniqueDates->count() > 1)
                                                <span class="badge bg-warning text-dark ms-1">
                                                    <i class="fas fa-layer-group"></i> {{ $uniqueDates->count() }} Tahap
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Total Bahan</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">
                                            <span class="badge bg-info text-dark">{{ $relatedEntries->count() }} Bahan</span>
                                            <span class="badge bg-secondary text-white">{{ $relatedEntries->sum(fn($e) => (int)$e->jumlah + (int)($e->sisa_peralihan ?? 0)) }} Total Kuantitas</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-1"><strong>Keterangan</strong></td>
                                        <td class="py-1">:</td>
                                        <td class="py-1">{{ $referenceEntry->keterangan ?: ($transaksi->keterangan ?? '-') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Detail Bahan Masuk -->
                <div class="table-responsive">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="mb-0">Daftar Bahan Masuk</h5>
                        @if(isset($uniqueDates) && $uniqueDates->count() > 1)
                            <span class="badge bg-warning text-dark ms-2">
                                <i class="fas fa-layer-group"></i> {{ $uniqueDates->count() }} Tahap Kedatangan
                            </span>
                        @endif
                    </div>
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="25%">Nama Bahan</th>
                                <th width="23%">Spesifikasi</th>
                                <th class="text-center" width="10%">Jumlah</th>
                                <th width="10%">Satuan</th>
                                <th class="text-center" width="12%">Keterangan</th>
                                <th width="15%">Tanggal Masuk</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($relatedEntries as $index => $entry)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td><strong>{{ $entry->nama_bahan ?? optional($entry->bahan)->nama_bahan ?? '-' }}</strong></td>
                                <td>{{ $entry->bahan->spesifikasi ?? '-' }}</td>
                                <td class="text-center">
                                    <strong>{{ (int)$entry->jumlah + (int)($entry->sisa_peralihan ?? 0) }}</strong>
                                </td>
                                <td>{{ $entry->satuan ?? ($entry->bahan->satuan ?? '-') }}</td>
                                <td class="text-center">
                                    @php
                                        $quantityHistory = $quantityHistoryByEntry[$entry->id] ?? collect();
                                    @endphp
                                    @if(!empty($entry->sisa_peralihan) && $entry->sisa_peralihan > 0)
                                        <span class="badge bg-success-subtle text-success border border-success fw-bold px-2 py-1" style="font-size: 11px;">
                                            +{{ $entry->sisa_peralihan }} Sisa
                                        </span>
                                    @endif
                                    @if(!empty($entry->keterangan))
                                        <small class="d-block mt-1">{{ $entry->keterangan }}</small>
                                    @endif
                                    @foreach($quantityHistory as $history)
                                        <small class="d-block text-muted mt-1">
                                            Perubahan jumlah: {{ (int) $history->old_quantity + (int) ($entry->sisa_peralihan ?? 0) }} &rarr; {{ (int) $history->new_quantity + (int) ($entry->sisa_peralihan ?? 0) }}
                                            ({{ $history->user->name ?? 'Pengguna' }}, {{ $history->created_at->format('d/m/Y H:i') }})
                                        </small>
                                    @endforeach
                                    @if(empty($entry->sisa_peralihan) && empty($entry->keterangan) && $quantityHistory->isEmpty())
                                        <span class="text-muted fw-bold">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <i class="far fa-calendar-alt text-primary me-1"></i>
                                        {{ \Carbon\Carbon::parse($entry->tanggal_masuk)->locale('id')->translatedFormat('l, d/m/Y') }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editJumlahMasuk{{ $entry->id }}">
                                        <i class="fa fa-edit"></i> Edit Jumlah
                                    </button>
                                    <div class="modal fade" id="editJumlahMasuk{{ $entry->id }}" tabindex="-1" aria-labelledby="editJumlahMasukLabel{{ $entry->id }}" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content text-start">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="editJumlahMasukLabel{{ $entry->id }}">Edit Jumlah Bahan Masuk</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="{{ route('bahan-masuk.update-jumlah', $entry->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-body">
                                                        <p><strong>{{ $entry->nama_bahan ?? optional($entry->bahan)->nama_bahan ?? '-' }}</strong></p>
                                                        <div class="form-group">
                                                            <label for="jumlahMasuk{{ $entry->id }}">Jumlah Masuk</label>
                                                            <input type="number" class="form-control" id="jumlahMasuk{{ $entry->id }}" name="jumlah" min="1" value="{{ $entry->jumlah }}" required>
                                                        </div>
                                                        @if((int) ($entry->sisa_peralihan ?? 0) > 0)
                                                            <small class="text-muted">Sisa peralihan {{ $entry->sisa_peralihan }} tetap dan tidak ikut diubah.</small>
                                                        @endif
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
                    <a href="{{ route('bahan-masuk.transaksi.index') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali ke Record
                    </a>
                    <a href="{{ route('bahan-masuk.edit', $referenceEntry->id) }}" class="btn btn-warning text-white">
                        <i class="fa fa-edit"></i> Edit
                    </a>
                    <a href="{{ route('bahan-masuk.word', $referenceEntry->id) }}" class="btn btn-primary">
                        <i class="fa fa-file-word"></i> Export Word
                    </a>
                    <a href="{{ route('bahan-masuk.pdf', $referenceEntry->id) }}" class="btn btn-danger">
                        <i class="fa fa-file-pdf"></i> Export PDF
                    </a>
                    <a href="{{ route('bahan-masuk.bertahap', $trxId) }}" class="btn btn-success">
                        <i class="fa fa-plus-circle"></i> Bahan Masuk Bertahap
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection