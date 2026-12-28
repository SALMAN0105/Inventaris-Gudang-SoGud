@extends('layouts.kai')

@section('title', 'Permintaan Bahan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card card-shadow">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h4 class="card-title mb-0">Daftar Permintaan Bahan</h4>
                <div class="d-flex gap-2">
                    @if(auth()->user()->isInstruktur())
                        <a href="{{ route('permintaan-bahan.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Ajukan Permintaan Baru
                        </a>
                    @endif
                    
                    @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                        <a href="{{ route('permintaan-bahan.riwayat') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-history"></i> Riwayat
                        </a>
                        <a href="{{ route('permintaan-bahan.delete-all.get') }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus semua permintaan bahan? Statistik akan kembali 0.')">
                            <i class="fa fa-trash"></i> Hapus Semua
                        </a>
                    @endif
                </div>
            </div>
            
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered align-middle">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>No</th>
                                <th>Nama Bahan</th>
                                <th>Spesifikasi</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <th>Tgl Permintaan</th>
                                <th>Instruktur</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permintaanBahan as $index => $permintaan)
                                <tr>
                                    <td class="text-center">{{ $index + 1 + ($permintaanBahan->currentPage() - 1) * $permintaanBahan->perPage() }}</td>
                                    <td class="fw-bold">{{ $permintaan->bahan->nama_bahan ?? '-' }}</td>
                                    <td>{{ $permintaan->bahan->spesifikasi ?? '-' }}</td>
                                    <td class="text-center">{{ number_format($permintaan->jumlah, 0, ',', '.') }}</td>
                                    <td class="text-center">{{ $permintaan->satuan }}</td>
                                    <td class="text-center">
                                        <span class="badge 
                                            @if($permintaan->status == 'menunggu') bg-warning text-dark 
                                            @elseif($permintaan->status == 'disetujui') bg-success 
                                            @elseif($permintaan->status == 'ditolak') bg-danger 
                                            @endif">
                                            {{ ucfirst($permintaan->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center">{{ $permintaan->tanggal_keluar ? \Carbon\Carbon::parse($permintaan->tanggal_keluar)->format('d/m/Y') : '-' }}</td>
                                    <td class="text-center">{{ $permintaan->instruktur ?? '-' }}</td>
                                    <td class="text-center">
                                        @php
                                            $relatedDistribution = \App\Models\BahanKeluar::where('keterangan', 'LIKE', '%Permintaan ID: ' . $permintaan->id . '%')->first();
                                        @endphp

                                        <div class="d-flex flex-column gap-1 align-items-center">
                                            <!-- Status Distribusi untuk Admin & Super Admin -->
                                            @if((auth()->user()->isAdmin() || auth()->user()->isSuperAdmin()) && $relatedDistribution)
                                                <span class="badge {{ $relatedDistribution->status == 'disetujui' ? 'bg-success' : 'bg-warning' }} mb-1">
                                                    Dist: {{ ucfirst($relatedDistribution->status) }}
                                                </span>
                                            @endif

                                            <div class="d-flex gap-1">
                                                <!-- Export Bukti Pengeluaran -->
                                                @if((auth()->user()->isAdmin() || auth()->user()->isSuperAdmin()) && isset($relatedDistribution) && $relatedDistribution && $relatedDistribution->status === 'disetujui')
                                                    <a href="{{ route('bahan-keluar.docx', $relatedDistribution->id) }}" class="btn btn-sm btn-outline-primary" title="Export Bukti Pengeluaran">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                @endif
                                                
                                                <!-- Export Permintaan (Untuk Instruktur) -->
                                                @if(auth()->user()->isInstruktur())
                                                    <a href="{{ route('permintaan-bahan.docx', $permintaan->id) }}" class="btn btn-sm btn-outline-primary" title="Export Permintaan">
                                                        <i class="fas fa-file-export"></i>
                                                    </a>
                                                @endif

                                                <!-- Aksi Admin/Super Admin -->
                                                @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                                                    @if($permintaan->status === 'menunggu')
                                                        <form action="{{ route('permintaan-bahan.update-status', $permintaan->id) }}" method="POST">
                                                            @csrf @method('PUT')
                                                            <input type="hidden" name="status" value="disetujui">
                                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Setujui" onclick="return confirm('Setujui?')"><i class="fas fa-check"></i></button>
                                                        </form>
                                                        <form action="{{ route('permintaan-bahan.update-status', $permintaan->id) }}" method="POST">
                                                            @csrf @method('PUT')
                                                            <input type="hidden" name="status" value="ditolak">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Tolak" onclick="return confirm('Tolak?')"><i class="fas fa-times"></i></button>
                                                        </form>
                                                    @endif
                                                    <form action="{{ route('permintaan-bahan.destroy', $permintaan->id) }}" method="POST">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-dark" title="Hapus" onclick="return confirm('Hapus data ini?')"><i class="fas fa-trash"></i></button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5">
                                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Belum ada data permintaan bahan.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-4">
                    {{ $permintaanBahan->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistik Permintaan (Hanya Admin & Super Admin) -->
@if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
<div class="row mt-4">
    <div class="col-12">
        <div class="card card-shadow">
            <div class="card-header"><h4 class="card-title">Statistik Permintaan</h4></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3"><div class="card bg-warning text-white"><div class="card-body">Menunggu: {{ $permintaanBahan->where('status', 'menunggu')->count() }}</div></div></div>
                    <div class="col-md-3 mb-3"><div class="card bg-success text-white"><div class="card-body">Disetujui: {{ $permintaanBahan->where('status', 'disetujui')->count() }}</div></div></div>
                    <div class="col-md-3 mb-3"><div class="card bg-danger text-white"><div class="card-body">Ditolak: {{ $permintaanBahan->where('status', 'ditolak')->count() }}</div></div></div>
                    <div class="col-md-3 mb-3"><div class="card bg-primary text-white"><div class="card-body">Total: {{ $permintaanBahan->count() }}</div></div></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@endsection