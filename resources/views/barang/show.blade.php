@extends('layouts.kai')

@section('title', 'Detail Barang')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Detail Barang: {{ $barang->nama_barang }}</h4>
                    <a href="{{ route('barang.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Kolom Gambar -->
                    <div class="col-md-4 text-center mb-4">
                        @if($barang->gambar)
                            <img src="{{ asset('storage/' . $barang->gambar) }}" alt="{{ $barang->nama_barang }}" class="img-fluid rounded shadow-sm" style="max-height: 300px; object-fit: cover;">
                        @else
                            <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 300px;">
                                <span class="text-muted"><i class="fa fa-image fa-3x mb-2 d-block"></i>Tidak ada gambar</span>
                            </div>
                        @endif
                    </div>

                    <!-- Kolom Data -->
                    <div class="col-md-8">
                        <table class="table table-bordered table-striped">
                            <tbody>
                                <tr>
                                    <th width="30%">Nama Barang</th>
                                    <td>{{ $barang->nama_barang }}</td>
                                </tr>
                                <tr>
                                    <th>Kategori</th>
                                    <td>{{ $barang->kategori ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Spesifikasi</th>
                                    <td>{{ $barang->spesifikasi }}</td>
                                </tr>
                                <tr>
                                    <th>Stok Terkini</th>
                                    <td>
                                        <span class="badge bg-{{ $barang->getStokAttribute() > 0 ? 'success' : ($barang->getStokAttribute() == 0 ? 'danger' : 'warning') }} fs-6">
                                            {{ $barang->getStokAttribute() }} {{ $barang->satuan ?? 'Unit' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Kondisi</th>
                                    <td><span class="text-uppercase">{{ $barang->kondisi }}</span></td>
                                </tr>
                                <tr>
                                    <th>Lokasi Barang</th>
                                    <td>{{ $barang->lokasi }}</td>
                                </tr>
                                <tr>
                                    <th>Penanggung Jawab</th>
                                    <td>{{ $barang->penanggung_jawab }}</td>
                                </tr>
                                <tr>
                                    <th>Tanggal Masuk (Terdaftar)</th>
                                    <td>{{ $barang->created_at ? $barang->created_at->format('d F Y, H:i') : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Terakhir Diupdate</th>
                                    <td>{{ $barang->updated_at ? $barang->updated_at->format('d F Y, H:i') : '-' }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="mt-4">
                            <a href="{{ route('barang.edit', $barang->id) }}" class="btn btn-warning">
                                <i class="fa fa-edit"></i> Edit Barang Ini
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection