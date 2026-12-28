@extends('layouts.kai')

@section('title', 'Permintaan Persediaan')

@section('content')


<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title mb-0">Daftar Permintaan Persediaan</h4>
                @if(auth()->user()->isInstruktur())
                <a href="{{ route('permintaan-persediaan.create') }}" class="btn btn-primary btn-sm ms-auto">
                    <i class="fa fa-plus"></i> Ajukan Permintaan Baru
                </a>
                @endif
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                
                <div class="table-responsive">
                    <table class="table table-striped table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permintaan as $index => $p)
                            <tr>
                                <td>{{ $index + 1 + ($permintaan->currentPage()-1)*$permintaan->perPage() }}</td>
                                <td>{{ $p->barang->nama_barang ?? '-' }}</td>
                                <td>{{ $p->jumlah }} {{ $p->satuan }}</td>
                                <td>
                                    <span class="badge @if($p->status=='menunggu') bg-warning text-dark @elseif($p->status=='disetujui') bg-success @else bg-danger @endif">
                                        {{ ucfirst($p->status) }}
                                    </span>
                                </td>
                                <td>
                                    <!-- TOMBOL DETAIL -->
                                    <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#modalDetail{{ $p->id }}">
                                        <i class="fas fa-eye"></i> Detail
                                    </button>

                                    <!-- TOMBOL ADMIN -->
                                    @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                                        @if($p->status === 'menunggu')
                                            <button type="button" class="btn btn-sm btn-success" onclick="openVerifikasiModal({{ $p->id }}, {{ $p->jumlah }}, 'disetujui')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="openVerifikasiModal({{ $p->id }}, {{ $p->jumlah }}, 'ditolak')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif
                                        <form action="{{ route('permintaan-persediaan.destroy', $p->id) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center">Tidak ada data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL DETAIL (Ditaruh di luar tabel agar tidak rusak) -->
<!-- ========================================================= -->
@foreach($permintaan as $p)
<div class="modal fade" id="modalDetail{{ $p->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Detail: {{ $p->barang->nama_barang ?? '-' }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="alert @if($p->status == 'menunggu') alert-warning @elseif($p->status == 'disetujui') alert-success @else alert-danger @endif d-flex align-items-center mb-4">
                    <i class="fas fa-info-circle fs-3 me-3"></i>
                    <div><h5 class="fw-bold mb-0">Status: {{ ucfirst($p->status) }}</h5></div>
                </div>
                <div class="row g-4">
                    <div class="col-md-6">
                        <p class="text-muted text-uppercase fw-bold mb-1 small">Pegawai</p>
                        <div class="fw-bold text-dark mb-3">{{ $p->user->name ?? '-' }}</div>
                        <p class="text-muted text-uppercase fw-bold mb-1 small">Barang</p>
                        <div class="fw-bold text-dark mb-3">{{ $p->barang->nama_barang ?? '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted text-uppercase fw-bold mb-1 small">Tanggal</p>
                        <div class="fw-bold text-dark mb-3">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d F Y, H:i') }}</div>
                        <p class="text-muted text-uppercase fw-bold mb-1 small">Jumlah</p>
                        <div class="fw-bold text-dark mb-3">{{ $p->jumlah }} {{ $p->satuan }}</div>
                    </div>
                </div>
                <div class="mt-2">
                    <p class="text-muted text-uppercase fw-bold mb-1 small">Spesifikasi</p>
                    <div class="bg-light p-3 rounded mb-3 border">{{ $p->barang->spesifikasi ?? '-' }}</div>
                    <p class="text-muted text-uppercase fw-bold mb-1 small">Catatan Admin</p>
                    <div class="bg-light p-3 rounded border">{{ $p->keterangan_admin ?? 'Tidak ada catatan.' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

<!-- MODAL VERIFIKASI (Admin Only) -->
@if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
    @push('js')
    <div class="modal fade" id="verifikasiModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <form id="verifikasiForm" method="POST">
                @csrf @method('PATCH')
                <div class="modal-header"><h5 class="modal-title">Verifikasi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <select class="form-select" name="status" id="statusVerifikasi" onchange="toggleJumlahInput()">
                        <option value="disetujui">Setujui</option>
                        <option value="ditolak">Tolak</option>
                    </select>
                    <div id="jumlahWrapper" class="mt-2"><input type="number" class="form-control" name="jumlah_disetujui" id="jumlah_disetujui" placeholder="Jumlah Disetujui"></div>
                    <textarea class="form-control mt-2" name="keterangan_admin" placeholder="Keterangan"></textarea>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div></div>
    </div>
    <script>
        function openVerifikasiModal(id, currentJumlah, status) {
            let form = document.getElementById('verifikasiForm');
            form.action = `/permintaan-persediaan/${id}/status`;
            document.getElementById('statusVerifikasi').value = status;
            document.getElementById('jumlah_disetujui').value = currentJumlah;
            // Panggil toggle agar jumlah input muncul saat disetujui
            let wrapper = document.getElementById('jumlahWrapper');
            wrapper.style.display = (status === 'disetujui') ? 'block' : 'none';
            new bootstrap.Modal(document.getElementById('verifikasiModal')).show();
        }
    </script>
    @endpush
@endif
@endsection