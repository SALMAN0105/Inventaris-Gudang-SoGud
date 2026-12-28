@extends('layouts.kai')

@section('title', 'Permintaan Perlengkapan')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Daftar Permintaan Perlengkapan</h3>
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ route('pegawai.dashboard') }}">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="{{ route('permintaan-perlengkapan.index') }}">Permintaan Perlengkapan</a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title mb-0">Daftar Permintaan</h4>
                @if(auth()->user()->role !== 'admin')
                <a href="{{ route('permintaan-perlengkapan.create') }}" class="btn btn-primary btn-sm ms-auto">
                    <i class="fa fa-plus"></i> Ajukan Permintaan Baru
                </a>
                @endif
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('request_docx_ids'))
                    <div class="modal fade" id="exportPerlengkapanRequestModal" tabindex="-1" aria-labelledby="exportPerlengkapanRequestLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exportPerlengkapanRequestLabel">Konfirmasi Ekspor</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p><strong>Permintaan perlengkapan pelatihan berhasil diajukan!</strong></p>
                                    <p>Apakah Anda ingin meng-export bukti permintaan perlengkapan pelatihan?</p>
                                </div>
                                <div class="modal-footer">
                                    <a href="{{ route('permintaan-perlengkapan.docx', ['ids' => session('request_docx_ids')]) }}" class="btn btn-primary">Ya, Export Word</a>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tidak, Terima Kasih</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            var exportModal = new bootstrap.Modal(document.getElementById('exportPerlengkapanRequestModal'));
                            exportModal.show();
                        });
                    </script>
                @endif
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Perlengkapan</th>
                                <th>Spesifikasi</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <th>Tanggal Permintaan</th>
                                <th>Instruktur</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permintaan as $index => $p)
                            <tr>
                                <td>{{ $index + 1 + ($permintaan->currentPage()-1)*$permintaan->perPage() }}</td>
                                <td>{{ $p->perlengkapan->nama_perlengkapan ?? '-' }}</td>
                                <td>{{ $p->perlengkapan->deskripsi ?? '-' }}</td>
                                <td>{{ $p->jumlah }}</td>
                                <td>{{ $p->satuan }}</td>
                                <td>
                                    <span class="badge @if($p->status=='menunggu') badge-warning text-dark @elseif($p->status=='disetujui') badge-success @else badge-danger @endif">
                                        {{ ucfirst($p->status) }}
                                    </span>
                                </td>
                                <td>{{ $p->tanggal_keluar ? \Carbon\Carbon::parse($p->tanggal_keluar)->format('d/m/Y') : '-' }}</td>
                                <td>{{ $p->instruktur ?? '-' }}</td>
                                <td>
                                    @php
                                        $relatedDistribution = \App\Models\PerlengkapanPelatihanKeluar::where('keterangan', 'LIKE', '%permintaan perlengkapan ID: ' . $p->id . '%')->first();
                                        if (!$relatedDistribution && $p->status === 'disetujui') {
                                            $fallbackQuery = \App\Models\PerlengkapanPelatihanKeluar::where('perlengkapan_pelatihan_id', $p->perlengkapan_pelatihan_id);
                                            if ($p->tanggal_keluar) {
                                                $fallbackQuery->whereDate('tanggal_keluar', \Carbon\Carbon::parse($p->tanggal_keluar)->toDateString());
                                            }
                                            if ($p->instruktur) {
                                                $fallbackQuery->where('instruktur', $p->instruktur);
                                            }
                                            $relatedDistribution = $fallbackQuery->first();
                                        }
                                    @endphp
                                    @if(auth()->user()->role === 'admin')
                                        <a href="{{ route('permintaan-perlengkapan.show', $p->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                            <i class="fas fa-eye me-1" style="color: white;"></i> Detail
                                        </a>
                                        @if($relatedDistribution)
                                            <a href="{{ route('perlengkapan-transactions.keluar.docx', $relatedDistribution->id) }}" class="btn btn-sm btn-primary me-1 mb-1" title="Export DOCX">
                                                <i class="fas fa-download me-1" style="color: white;"></i> Export
                                            </a>
                                        @endif
                                        @if($p->status === 'menunggu')
                                            <form action="{{ route('permintaan-perlengkapan.update-status', $p->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="disetujui">
                                                <button type="submit" class="btn btn-sm btn-success me-1 mb-1" onclick="return confirm('Setujui permintaan ini?')">
                                                    <i class="fas fa-check me-1" style="color:white;"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('permintaan-perlengkapan.update-status', $p->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="ditolak">
                                                <button type="submit" class="btn btn-sm btn-danger mb-1" onclick="return confirm('Tolak permintaan ini?')">
                                                    <i class="fas fa-times me-1" style="color:white;"></i> Tolak
                                                </button>
                                            </form>
                                        @endif
                                    @elseif(auth()->user()->role === 'pegawai')
                                        <a href="{{ route('permintaan-perlengkapan.show', $p->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                            <i class="fas fa-eye me-1" style="color: white;"></i> Detail
                                        </a>
                                        <a href="{{ route('permintaan-perlengkapan.docx', ['ids' => $p->id]) }}" class="btn btn-sm btn-primary mb-1" title="Export Bukti Permintaan">
                                            <i class="fas fa-file-export me-1" style="color:white;"></i> Export
                                        </a>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="9" class="text-center">Tidak ada data permintaan</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center">
                    {{ $permintaan->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
