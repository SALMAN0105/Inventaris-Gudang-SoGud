@extends('layouts.kai')

@section('title', 'Konversi ke Format Master - Pratinjau')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-file-excel"></i> Pratinjau Hasil Konversi — {{ $formatLabel }}
            </h6>
        </div>
        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <p>Sumber: <strong>{{ $sumber }}</strong></p>
            <div class="alert alert-info">
                Periksa dulu apakah isinya sudah sesuai surat jalan. Semua sel bisa diedit,
                baris yang tidak dipakai bisa dihapus. Kalau sudah sesuai, unduh file-nya
                lalu impor lewat menu <strong>{{ $formatLabel }}</strong> seperti biasa.
                Kolom file hasil: <code>{{ implode(', ', $headers) }}</code>
                @if($format === 'bahan')
                    (jumlah master bahan selalu 0; stok masuk lewat Import Data Bahan Masuk).
                @endif
            </div>

            <form method="POST" action="{{ route('admin-gudang.konversi.unduh') }}">
                @csrf
                <input type="hidden" name="format" value="{{ $format }}">
                <input type="hidden" name="sumber" value="{{ $sumber }}">

                @foreach($groups as $g => $group)
                    <h6 class="font-weight-bold mt-4">Sheet: {{ $group['meta']['nama_sheet'] }} ({{ count($group['items']) }} baris)</h6>
                    <input type="hidden" name="groups[{{ $g }}][meta][nama_sheet]" value="{{ $group['meta']['nama_sheet'] }}">

                    <div class="row g-2 mb-2">
                        @if($format !== 'persediaan')
                            <div class="col-md-3">
                                <label class="form-label">Kejuruan</label>
                                <input type="text" class="form-control" name="groups[{{ $g }}][meta][kejuruan]" value="{{ $group['meta']['kejuruan'] }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Program Pelatihan</label>
                                <input type="text" class="form-control" name="groups[{{ $g }}][meta][program]" value="{{ $group['meta']['program'] }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Kode Paket</label>
                                <input type="text" class="form-control" name="groups[{{ $g }}][meta][kode_paket]" value="{{ $group['meta']['kode_paket'] }}" required>
                            </div>
                        @endif
                        @if($format === 'bahan')
                            <div class="col-md-4">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" class="form-control" name="groups[{{ $g }}][meta][deskripsi]" value="{{ $group['meta']['deskripsi'] }}">
                            </div>
                        @endif
                        @if($format === 'persediaan')
                            <div class="col-md-3">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="groups[{{ $g }}][meta][kategori]">
                                    @foreach($kategoriPersediaan as $kategori)
                                        <option value="{{ $kategori }}" {{ $group['meta']['kategori'] === $kategori ? 'selected' : '' }}>{{ $kategori }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Lokasi</label>
                                <input type="text" class="form-control" name="groups[{{ $g }}][meta][lokasi]" value="{{ $group['meta']['lokasi'] }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kode Barang</label>
                                <input type="text" class="form-control" name="groups[{{ $g }}][meta][kode_barang]" value="{{ $group['meta']['kode_barang'] }}" placeholder="Boleh dikosongkan">
                            </div>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th style="width:40px">No</th>
                                    <th>{{ $format === 'persediaan' ? 'Nama Barang' : 'Nama Bahan' }}</th>
                                    <th>Spesifikasi</th>
                                    @if($format !== 'persediaan')
                                        <th style="width:110px">Jumlah{{ $format === 'bahan' ? ' (master = 0)' : '' }}</th>
                                    @endif
                                    @if($format !== 'bahan_keluar')
                                        <th style="width:110px">Satuan</th>
                                    @endif
                                    <th style="width:60px">Hapus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $i => $item)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td><input type="text" class="form-control form-control-sm" name="groups[{{ $g }}][items][{{ $i }}][nama]" value="{{ $item['nama'] }}" required></td>
                                        <td><input type="text" class="form-control form-control-sm" name="groups[{{ $g }}][items][{{ $i }}][spesifikasi]" value="{{ $item['spesifikasi'] }}"></td>
                                        @if($format === 'persediaan')
                                            <input type="hidden" name="groups[{{ $g }}][items][{{ $i }}][jumlah]" value="{{ $item['jumlah'] }}">
                                        @endif
                                        @if($format !== 'persediaan')
                                            <td>
                                                @if($format === 'bahan')
                                                    <input type="number" class="form-control form-control-sm" value="0" disabled>
                                                    <input type="hidden" name="groups[{{ $g }}][items][{{ $i }}][jumlah]" value="{{ $item['jumlah'] }}">
                                                @else
                                                    <input type="number" step="any" min="0" class="form-control form-control-sm" name="groups[{{ $g }}][items][{{ $i }}][jumlah]" value="{{ $item['jumlah'] }}" required>
                                                @endif
                                            </td>
                                        @endif
                                        @if($format !== 'bahan_keluar')
                                            <td><input type="text" class="form-control form-control-sm" name="groups[{{ $g }}][items][{{ $i }}][satuan]" value="{{ $item['satuan'] }}"></td>
                                        @else
                                            <input type="hidden" name="groups[{{ $g }}][items][{{ $i }}][satuan]" value="{{ $item['satuan'] }}">
                                        @endif
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm" title="Hapus baris ini"
                                                    onclick="this.closest('tr').remove()">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach

                <button type="submit" class="btn btn-success mt-3">
                    <i class="fas fa-download"></i> Unduh File Format Master (.xlsx)
                </button>
                <a href="{{ route('admin-gudang.konversi.pilih-sheet') }}" class="btn btn-secondary mt-3">Kembali Pilih Sheet</a>
            </form>
        </div>
    </div>
</div>
@endsection
