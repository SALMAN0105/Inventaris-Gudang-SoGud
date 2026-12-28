@extends('layouts.kai')

@section('title', 'Laporan Stok Inventaris')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card" id="content">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Laporan Stok Inventaris ({{ ucfirst($type) }})</h4>
                </div>
            </div>
            <div class="card-body">
                
                <!-- Filter Form -->
                <form method="GET" action="{{ route('laporan-stok.index') }}" id="filterForm" class="mb-4">
                    <input type="hidden" name="type" value="{{ $type }}"> {{-- Menjaga agar tab tetap konsisten saat filter --}}
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Filter Kejuruan</label>
                            <select class="form-control" id="kejuruan_id" name="kejuruan_id">
                                <option value="">-- Semua Kejuruan --</option>
                                @foreach($kejuruanList as $k)
                                    <option value="{{ $k->id }}" {{ $kejuruanId == $k->id ? 'selected' : '' }}>
                                        {{ $k->nama_kejuruan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Filter Program Pelatihan</label>
                            <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" {{ empty($kejuruanId) ? 'disabled' : '' }}>
                                <option value="">-- Semua Program --</option>
                                @foreach($programList as $p)
                                    <option value="{{ $p->id }}" {{ $programId == $p->id ? 'selected' : '' }}>
                                        {{ $p->nama_program }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Filter Paket</label>
                            <select class="form-control" id="paket_id" name="paket_id" {{ empty($programId) ? 'disabled' : '' }}>
                                <option value="">-- Semua Paket --</option>
                                @foreach($paketList as $pk)
                                    <option value="{{ $pk->id }}" {{ $paketId == $pk->id ? 'selected' : '' }}>
                                        {{ $pk->nama_paket }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>

                <!-- Tabel Laporan -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang/Bahan</th>
                                <th>Kode</th>
                                <th>Masuk</th>
                                <th>Keluar</th>
                                <th>Sisa Stok</th>
                            </tr>
                        </thead>
                        <tbody>
    @forelse ($stokBarang as $index => $item)
        <tr>
            <td>{{ $stokBarang->firstItem() + $index }}</td>
            
            {{-- Menampilkan nama barang atau bahan secara fleksibel --}}
            <td>{{ $item['item_data']->nama_barang ?? $item['item_data']->nama_bahan }}</td>
            
            {{-- Menampilkan kode --}}
            <td>{{ $item['item_data']->kode ?? '-' }}</td>
            
            {{-- Menampilkan Stok Masuk (Sudah termasuk inputan awal) --}}
            <td class="fw-bold">{{ $item['masuk'] }}</td>
            
            <td>{{ $item['keluar'] }}</td>
            
            <td>
                <span class="badge {{ $item['sisa_stok'] > 0 ? 'bg-success' : 'bg-danger' }}">
                    {{ $item['sisa_stok'] }}
                </span>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center">Data tidak ditemukan</td></tr>
    @endforelse
</tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-center mt-3">
                    {{ $stokBarang->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const kId = document.getElementById('kejuruan_id');
    const pId = document.getElementById('program_pelatihan_id');
    const pkId = document.getElementById('paket_id');
    const form = document.getElementById('filterForm');

    kId.addEventListener('change', () => { pId.value = ""; pkId.value = ""; form.submit(); });
    pId.addEventListener('change', () => { pkId.value = ""; form.submit(); });
    pkId.addEventListener('change', () => { form.submit(); });
});
</script>
@endsection