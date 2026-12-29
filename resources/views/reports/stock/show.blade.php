@extends('layouts.kai')

@section('content')
<div class="page-inner">
    <div class="page-header">
        <h4 class="page-title">{{ $title }}</h4>
        <ul class="breadcrumbs">
            <li class="nav-home">
                <a href="{{ route('home') }}">
                    <i class="flaticon-home"></i>
                </a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="{{ route('reports.stock.index') }}">Laporan Stok</a>
            </li>
            <li class="separator">
                <i class="flaticon-right-arrow"></i>
            </li>
            <li class="nav-item">
                <a href="#">{{ $title }}</a>
            </li>
        </ul>
    </div>

    <!-- Filter Form for all inventory types -->
    <form method="GET" action="{{ route('reports.stock.show', ['type' => $type]) }}" class="mb-4">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="kejuruan_id">Filter Kejuruan</label>
                            <select class="form-control" id="kejuruan_id" name="kejuruan_id" onchange="this.form.submit()">
                                <option value="">-- Semua Kejuruan --</option>
                                @foreach(\App\Models\Kejuruan::all() as $kejuruan)
                                    <option value="{{ $kejuruan->id }}" {{ $kejuruanId == $kejuruan->id ? 'selected' : '' }}>
                                        {{ $kejuruan->kode_kejuruan }} - {{ $kejuruan->nama_kejuruan }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="program_pelatihan_id">Filter Program Pelatihan</label>
                            <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" onchange="this.form.submit()">
                                <option value="">-- Semua Program --</option>
                                @foreach(\App\Models\ProgramPelatihan::all() as $program)
                                    <option value="{{ $program->id }}" {{ $programId == $program->id ? 'selected' : '' }}>
                                        {{ $program->nama_program }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="paket_id">Filter Paket</label>
                            <select class="form-control" id="paket_id" name="paket_id" onchange="this.form.submit()">
                                <option value="">-- Semua Paket --</option>
                                @foreach(\App\Models\Paket::all() as $paket)
                                    <option value="{{ $paket->id }}" {{ $paketId == $paket->id ? 'selected' : '' }}>
                                        {{ $paket->nama_paket }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title">{{ $title }}</h4>
                    <div>
                        <a href="{{ route('reports.stock.index') }}" class="btn btn-secondary">
                            <i class="flaticon-left-arrow-3"></i> Kembali
                        </a>
                        <button onclick="window.print()" class="btn btn-primary ml-2">
                            <i class="flaticon-file-2"></i> Cetak Laporan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    @if($type == 'barang')
                                        <th>Nama Barang</th>
                                        <th>Kode Barang</th>
                                        <th>Stok Masuk</th>
                                        <th>Stok Keluar</th>
                                        <th>Sisa Stok</th>
                                        <th>Satuan</th>
                                        <th>Kondisi</th>
                                    @elseif($type == 'bahan')
                                        <th>Nama Bahan</th>
                                        <th>Stok Masuk</th>
                                        <th>Stok Keluar</th>
                                        <th>Sisa Stok</th>
                                        <th>Satuan</th>
                                        <th>Deskripsi</th>
                                        <th>Gambar</th>
                                    @elseif($type == 'perlengkapan_pelatihan')
                                        <th>Nama Perlengkapan</th>
                                        <th>Kode Perlengkapan</th>
                                        <th>Stok Masuk</th>
                                        <th>Stok Keluar</th>
                                        <th>Sisa Stok</th>
                                        <th>Satuan</th>
                                        <th>Keterangan</th>
                                    @elseif($type == 'barang_persediaan')
                                        <th>Nama Persediaan</th>
                                        <th>Stok Masuk</th>
                                        <th>Stok Keluar</th>
                                        <th>Sisa Stok</th>
                                        <th>Satuan</th>
                                        <th>Deskripsi</th>
                                        <th>Gambar</th>
                                    @endif
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data as $itemData)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    @if($type == 'barang')
                                        <td>{{ $itemData['item']->nama_barang }}</td>
                                        <td>{{ $itemData['item']->kode_barang }}</td>
                                        <td>{{ $itemData['incoming'] }}</td>
                                        <td>{{ $itemData['outgoing'] }}</td>
                                        <td>{{ $itemData['remaining'] }}</td>
                                        <td>{{ $itemData['item']->satuan }}</td>
                                        <td>
                                            <span class="badge {{ $itemData['item']->kondisi == 'Baik' ? 'badge-success' : ($itemData['item']->kondisi == 'Rusak' ? 'badge-danger' : 'badge-warning') }}">{{ $itemData['item']->kondisi }}</span>
                                        </td>
                                    @elseif($type == 'bahan')
                                        <td>{{ $itemData['item']->nama_bahan }}</td>
                                        <td>{{ $itemData['incoming'] }}</td>
                                        <td>{{ $itemData['outgoing'] }}</td>
                                        <td>{{ $itemData['remaining'] }}</td>
                                        <td>{{ $itemData['item']->satuan }}</td>
                                        <td>{{ Str::limit($itemData['item']->deskripsi ?? $itemData['item']->spesifikasi ?? '', 50) }}</td>
                                        <td>
                                            @if($itemData['item']->gambar)
                                                <img src="{{ asset('storage/' . $itemData['item']->gambar) }}" alt="Gambar" width="50" height="50" style="object-fit: cover;" class="rounded">
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @elseif($type == 'perlengkapan_pelatihan')
                                        <td>{{ $itemData['item']->nama_perlengkapan }}</td>
                                        <td>{{ $itemData['item']->kode_perlengkapan ?? '-' }}</td>
                                        <td>{{ $itemData['incoming'] }}</td>
                                        <td>{{ $itemData['outgoing'] }}</td>
                                        <td>{{ $itemData['remaining'] }}</td>
                                        <td>{{ $itemData['item']->satuan }}</td>
                                        <td>{{ Str::limit($itemData['item']->deskripsi ?? '', 50) }}</td>
                                    @elseif($type == 'barang_persediaan')
                                        <td>{{ $itemData['item']->nama_barang }}</td>
                                        <td>{{ $itemData['incoming'] }}</td>
                                        <td>{{ $itemData['outgoing'] }}</td>
                                        <td>{{ $itemData['remaining'] }}</td>
                                        <td>{{ $itemData['item']->satuan }}</td>
                                        <td>{{ Str::limit($itemData['item']->deskripsi ?? $itemData['item']->spesifikasi ?? '', 50) }}</td>
                                        <td>
                                            @if($itemData['item']->gambar)
                                                <img src="{{ asset('storage/' . $itemData['item']->gambar) }}" alt="Gambar" width="50" height="50" style="object-fit: cover;" class="rounded">
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="text-right">
                                        @if($type == 'barang')
                                            <a href="{{ route('barang.show', $itemData['item']->id) }}" class="btn btn-sm btn-info">Detail</a>
                                        @elseif($type == 'bahan')
                                            <a href="{{ route('bahan.show', $itemData['item']->id) }}" class="btn btn-sm btn-info">Detail</a>
                                        @elseif($type == 'perlengkapan_pelatihan')
                                            <a href="{{ route('perlengkapan-pelatihan.show', $itemData['item']->id) }}" class="btn btn-sm btn-info">Detail</a>
                                        @elseif($type == 'barang_persediaan')
                                            <a href="{{ route('barang-persediaan.show', $itemData['item']->id) }}" class="btn btn-sm btn-info">Detail</a>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10" class="text-center">Tidak ada data</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<script>
document.addEventListener('DOMContentLoaded', function() {
    const kejuruanSelect = document.getElementById('kejuruan_id');
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    
    // Function to populate program pelatihan dropdown
    function populatePrograms(kejuruanId) {
        // Clear existing options except the first one
        programSelect.innerHTML = '<option value="">-- Semua Program --</option>';
        paketSelect.innerHTML = '<option value="">-- Semua Paket --</option>';
        
        if (kejuruanId) {
            fetch(`/api/program-pelatihan-by-kejuruan/${kejuruanId}`)
                .then(response => response.json())
                .then(data => {
                    data.forEach(program => {
                        const option = document.createElement('option');
                        option.value = program.id;
                        option.textContent = program.nama_program;
                        programSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error:', error));
        }
    }
    
    // Function to populate paket dropdown
    function populatePakets(programId) {
        // Clear existing options except the first one
        paketSelect.innerHTML = '<option value="">-- Semua Paket --</option>';
        
        if (programId) {
            fetch(`/api/paket-by-program/${programId}`)
                .then(response => response.json())
                .then(data => {
                    data.forEach(paket => {
                        const option = document.createElement('option');
                        option.value = paket.id;
                        option.textContent = paket.nama_paket;
                        paketSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error:', error));
        }
    }
    
    // Event listener for kejuruan change
    kejuruanSelect.addEventListener('change', function() {
        populatePrograms(this.value);
        // Reset program and paket selections
        programSelect.value = '';
        paketSelect.value = '';
        // Submit form to apply kejuruan filter
        this.form.submit();
    });
    
    // Event listener for program pelatihan change
    programSelect.addEventListener('change', function() {
        populatePakets(this.value);
        // Reset paket selection
        paketSelect.value = '';
        // Submit form to apply program filter
        this.form.submit();
    });
    
    // Event listener for paket change
    paketSelect.addEventListener('change', function() {
        // Submit form to apply paket filter
        this.form.submit();
    });
    
    // Initialize dependent dropdowns if kejuruan is already selected
    if (kejuruanSelect.value) {
        populatePrograms(kejuruanSelect.value);
    }
    
    // Initialize paket dropdown if program is already selected
    if (programSelect.value) {
        populatePakets(programSelect.value);
    }
});
</script>