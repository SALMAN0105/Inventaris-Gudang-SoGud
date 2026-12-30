@extends('layouts.kai')

@section('title', 'Peringatan Stok')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-exclamation-triangle"></i> Peringatan Stok
            </h6>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="alert alert-danger mb-0">Stok minus (bermasalah): <strong>{{ $ringkasan['minus'] }}</strong></div>
                </div>
                <div class="col-md-6">
                    <div class="alert alert-warning mb-0">Stok habis: <strong>{{ $ringkasan['habis'] }}</strong></div>
                </div>
            </div>

            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="jenis" class="form-select">
                        <option value="">Semua jenis</option>
                        <option value="bahan" {{ $jenis === 'bahan' ? 'selected' : '' }}>Bahan</option>
                        <option value="perlengkapan" {{ $jenis === 'perlengkapan' ? 'selected' : '' }}>Perlengkapan</option>
                        <option value="persediaan" {{ $jenis === 'persediaan' ? 'selected' : '' }}>Barang Persediaan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        <option value="minus" {{ $status === 'minus' ? 'selected' : '' }}>Minus</option>
                        <option value="habis" {{ $status === 'habis' ? 'selected' : '' }}>Habis</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" name="cari" class="form-control" value="{{ $cari }}" placeholder="Cari nama / kejuruan / program">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Saring</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Nama</th>
                            <th>Kejuruan / Program / Paket</th>
                            <th class="text-end">Sisa Stok</th>
                            <th>Satuan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>{{ ucfirst($item['jenis']) }}</td>
                                <td>{{ $item['nama'] }}</td>
                                <td>{{ $item['konteks'] ?? '-' }}</td>
                                <td class="text-end">{{ $item['stok'] }}</td>
                                <td>{{ $item['satuan'] ?? '-' }}</td>
                                <td>
                                    @if($item['status'] === 'minus')
                                        <span class="badge bg-danger">Minus</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Habis</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada stok bermasalah yang cocok dengan saringan ini. Aman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>
</div>
@endsection
