@extends('layouts.kai')

@section('title', 'Verifikasi Permintaan Persediaan')

@push('css')
<link rel="stylesheet" href="{{ asset('template') }}/assets/css/fonts.min.css">
@endpush

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Verifikasi Permintaan Persediaan</h3>
            
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Permintaan Menunggu Verifikasi</h4>
            </div>
            <div class="card-body">
                @if(session('export_docx_id'))
                    <div class="alert alert-info d-flex align-items-center justify-content-between">
                        <span>Batch disetujui. Unduh bukti persediaan keluar:</span>
                        <a href="{{ route('barang-persediaan-transactions.keluar.docx', session('export_docx_id')) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-download me-1"></i> Download DOCX
                        </a>
                    </div>
                @endif
                @forelse($groups as $batch => $items)
                    <div class="mb-4">
                        <div class="d-flex align-items-center mb-2">
                            <h5 class="mb-0">Batch: {{ $batch === 'single' ? 'Tanpa Batch' : $batch }}</h5>
                            <div class="ms-auto">
                                @php $canBatch = $batch !== 'single' && !empty($batch); @endphp
                                @if($canBatch)
                                    <a href="{{ route('permintaan-persediaan.batch.docx', ['batch' => $batch]) }}" class="btn btn-info btn-sm me-2">
                                        <i class="fas fa-download me-1"></i> Bukti Permintaan
                                    </a>
                                    <form action="{{ route('permintaan-persediaan.update-batch-status', ['batch' => $batch]) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="disetujui">
                                        <button type="submit" class="btn btn-success btn-sm" title="Setujui semua" onclick="return confirm('Setujui semua permintaan dalam batch ini?')">
                                            <i class="fas fa-check" style="color:white;"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('permintaan-persediaan.update-batch-status', ['batch' => $batch]) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="ditolak">
                                        <button type="submit" class="btn btn-danger btn-sm" title="Tolak semua" onclick="return confirm('Tolak semua permintaan dalam batch ini?')">
                                            <i class="fas fa-times" style="color:white;"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-sm" style="font-size: 0.85rem;">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Pegawai</th>
                                        <th>Barang</th>
                                        <th>Jumlah</th>
                                        <th>Satuan</th>
                                        <th>Tanggal Keluar</th>
                                        <th>Instruktur</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $i => $p)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $p->user->name ?? '-' }}</td>
                                            <td>{{ $p->barang->nama_barang ?? '-' }}</td>
                                            <td>{{ $p->jumlah }}</td>
                                            <td>{{ $p->satuan }}</td>
                                            <td>{{ $p->tanggal_keluar ? \Carbon\Carbon::parse($p->tanggal_keluar)->format('d/m/Y') : '-' }}</td>
                                            <td>{{ $p->instruktur ?? '-' }}</td>
                                            <td style="white-space: nowrap;">
                                                <a href="{{ route('permintaan-persediaan.show', $p->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                                    <i class="fas fa-eye" style="color: white;"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-success me-1 mb-1" title="Setujui/Verifikasi" onclick="openVerifikasiModal({{ $p->id }}, {{ $p->jumlah }}, 'disetujui')">
                                                    <i class="fas fa-check" style="color:white;"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger mb-1" title="Tolak" onclick="openVerifikasiModal({{ $p->id }}, {{ $p->jumlah }}, 'ditolak')">
                                                    <i class="fas fa-times" style="color:white;"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-center">Tidak ada permintaan menunggu verifikasi</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Statistik Permintaan Persediaan -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Statistik Permintaan Persediaan</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-warning">
                                            <i class="fas fa-clock text-warning"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Menunggu</p>
                                            <h4 class="card-title">{{ $stats['menunggu'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-success">
                                            <i class="fas fa-check-circle text-success"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Disetujui</p>
                                            <h4 class="card-title">{{ $stats['disetujui'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-danger">
                                            <i class="fas fa-times-circle text-danger"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Ditolak</p>
                                            <h4 class="card-title">{{ $stats['ditolak'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats card-round">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-5">
                                        <div class="icon-big text-center icon-primary">
                                            <i class="fas fa-file-alt text-primary"></i>
                                        </div>
                                    </div>
                                    <div class="col-7 col-stats">
                                        <div class="numbers">
                                            <p class="card-category">Total</p>
                                            <h4 class="card-title">{{ $stats['total'] }}</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Riwayat Permintaan Persediaan -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Riwayat Permintaan Persediaan</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm" style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Pegawai</th>
                                <th>Barang</th>
                                <th>Jumlah</th>
                                <th>Satuan</th>
                                <th>Status</th>
                                <th>Tanggal Permintaan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riwayat as $i => $p)
                                <tr>
                                    <td>{{ $i + 1 + ($riwayat->currentPage()-1)*$riwayat->perPage() }}</td>
                                    <td>{{ $p->user->name ?? '-' }}</td>
                                    <td>{{ $p->barang->nama_barang ?? '-' }}</td>
                                    <td>{{ $p->jumlah }}</td>
                                    <td>{{ $p->satuan }}</td>
                                    <td>{{ ucfirst($p->status) }}</td>
                                    <td>{{ $p->created_at ? \Carbon\Carbon::parse($p->created_at)->format('d/m/Y') : '-' }}</td>
                                    <td style="white-space: nowrap;">
                                        <a href="{{ route('permintaan-persediaan.show', $p->id) }}" class="btn btn-sm btn-info me-1 mb-1" title="Lihat Detail">
                                            <i class="fas fa-eye" style="color: white;"></i>
                                        </a>
                                        <form action="{{ route('permintaan-persediaan.destroy', $p->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="redirect" value="verifikasi">
                                            <button type="submit" class="btn btn-sm btn-outline-danger mb-1" onclick="return confirm('Hapus permintaan ini? Tindakan tidak dapat dibatalkan.')">
                                                <i class="fas fa-trash me-1"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center">Tidak ada data riwayat permintaan</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center">
                    {{ $riwayat->appends(request()->except('riwayat_page'))->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<div class="modal fade" id="verifikasiModal" tabindex="-1" aria-labelledby="verifikasiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="verifikasiForm" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title" id="verifikasiModalLabel">Verifikasi Permintaan Persediaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="statusVerifikasi" class="form-label">Tindakan Keputusan <span class="text-danger">*</span></label>
                        <select class="form-select" id="statusVerifikasi" name="status" required onchange="toggleJumlahInput()">
                            <option value="">-- Pilih Tindakan --</option>
                            <option value="disetujui">Setujui</option>
                            <option value="ditolak">Tolak</option>
                        </select>
                    </div>
                    <div class="mb-3" id="jumlahWrapper" style="display: none;">
                        <label for="jumlah_disetujui" class="form-label">Jumlah Disetujui (Maks <span id="maxJumlah">0</span>)</label>
                        <input type="number" class="form-control" id="jumlah_disetujui" name="jumlah_disetujui" min="1">
                        <small class="text-muted">Isi jumlah jika disetujui sebagian, atau biarkan penuh sesuai permintaan.</small>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan_admin" class="form-label">Keterangan / Alasan Admin (Opsional)</label>
                        <textarea class="form-control" id="keterangan_admin" name="keterangan_admin" rows="3" placeholder="Masukkan alasan atau catatan (misal: stok terbatas)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Simpan hasil verifikasi?')">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
   function openVerifikasiModal(id, currentJumlah, defaultStatus) {
    let form = document.getElementById('verifikasiForm');
    
    // Cara yang benar untuk menghasilkan URL dengan parameter ID:
    // Gunakan route name dan kirim ID sebagai parameter kedua
    form.action = "{{ route('permintaan-persediaan.update-status', ':id') }}".replace(':id', id);
    
    document.getElementById('maxJumlah').innerText = currentJumlah;
    let jumlahInput = document.getElementById('jumlah_disetujui');
    jumlahInput.max = currentJumlah;
    jumlahInput.value = currentJumlah;
    
    document.getElementById('statusVerifikasi').value = defaultStatus;
    document.getElementById('keterangan_admin').value = '';
    toggleJumlahInput();
    
    var modal = new bootstrap.Modal(document.getElementById('verifikasiModal'));
    modal.show();
}

    function toggleJumlahInput() {
        let status = document.getElementById('statusVerifikasi').value;
        let wrapper = document.getElementById('jumlahWrapper');
        if(status === 'disetujui') {
            wrapper.style.display = 'block';
        } else {
            wrapper.style.display = 'none';
        }
    }
</script>
@endpush
