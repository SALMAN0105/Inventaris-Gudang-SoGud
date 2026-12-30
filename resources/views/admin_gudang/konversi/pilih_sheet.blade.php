@extends('layouts.kai')

@section('title', 'Konversi ke Format Master - Pilih Sheet')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-file-excel"></i> Konversi ke Format Master — Pilih Sheet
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
                Centang sheet yang mau dimasukkan (boleh lebih dari satu). Tiap sheet yang
                dipilih isi <strong>kode paketnya sendiri</strong>, karena beda sheet beda kode.
                Kejuruan dan program terisi otomatis dari kop sheet bila terbaca, silakan
                betulkan kalau kurang tepat.
            </div>

            <form method="POST" action="{{ route('admin-gudang.konversi.pratinjau') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label font-weight-bold">Format master tujuan</label>
                    <select name="format" id="format-tujuan" class="form-select" required>
                        @foreach($formats as $key => $format)
                            <option value="{{ $key }}" {{ old('format', 'bahan') === $key ? 'selected' : '' }}>{{ $format['label'] }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Pilih sesuai menu import yang akan dipakai. Isian di tiap sheet menyesuaikan format ini, yang tidak dipakai tidak ditampilkan.</small>
                </div>

                @foreach($sheets as $i => $sheet)
                    <div class="card mb-3 {{ $sheet['ada_tabel'] ? '' : 'bg-light' }}">
                        <div class="card-body">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" id="sheet-{{ $i }}"
                                       name="sheet[{{ $i }}][dipilih]" value="1"
                                       {{ $sheet['ada_tabel'] ? '' : 'disabled' }}
                                       {{ old("sheet.$i.dipilih") ? 'checked' : '' }}>
                                <label class="form-check-label font-weight-bold" for="sheet-{{ $i }}">
                                    {{ $sheet['nama_sheet'] }}
                                </label>
                                @if($sheet['ada_tabel'])
                                    <span class="badge bg-primary">{{ count($sheet['items']) }} baris bahan</span>
                                @else
                                    <span class="badge bg-secondary">tidak ada tabel bahan</span>
                                @endif
                            </div>

                            @if($sheet['ada_tabel'])
                                <div class="row g-2">
                                    <div class="col-md-3" data-format-field="bahan,bahan_masuk,bahan_keluar">
                                        <label class="form-label">Kejuruan</label>
                                        <input type="text" class="form-control" name="sheet[{{ $i }}][kejuruan]"
                                               value="{{ old("sheet.$i.kejuruan", $sheet['kejuruan'] ?? '') }}"
                                               placeholder="Nama kejuruan">
                                    </div>
                                    <div class="col-md-3" data-format-field="bahan,bahan_masuk,bahan_keluar">
                                        <label class="form-label">Program Pelatihan</label>
                                        <input type="text" class="form-control" name="sheet[{{ $i }}][program]"
                                               value="{{ old("sheet.$i.program", $sheet['program'] ?? '') }}"
                                               placeholder="Nama program pelatihan">
                                    </div>
                                    <div class="col-md-2" data-format-field="bahan,bahan_masuk,bahan_keluar">
                                        <label class="form-label">Kode Paket</label>
                                        <input type="text" class="form-control" name="sheet[{{ $i }}][kode_paket]"
                                               value="{{ old("sheet.$i.kode_paket") }}"
                                               placeholder="Kode paket sheet ini">
                                    </div>
                                    <div class="col-md-4" data-format-field="bahan">
                                        <label class="form-label">Deskripsi</label>
                                        <input type="text" class="form-control" name="sheet[{{ $i }}][deskripsi]"
                                               value="{{ old("sheet.$i.deskripsi", $sheet['program'] ?? '') }}">
                                    </div>
                                    <div class="col-md-3" data-format-field="persediaan">
                                        <label class="form-label">Kategori</label>
                                        <select class="form-select" name="sheet[{{ $i }}][kategori]">
                                            @foreach($kategoriPersediaan as $kategori)
                                                <option value="{{ $kategori }}" {{ old("sheet.$i.kategori", 'Perlengkapan Lainnya') === $kategori ? 'selected' : '' }}>{{ $kategori }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3" data-format-field="persediaan">
                                        <label class="form-label">Lokasi</label>
                                        <input type="text" class="form-control" name="sheet[{{ $i }}][lokasi]"
                                               value="{{ old("sheet.$i.lokasi", 'Gudang') }}">
                                    </div>
                                    <div class="col-md-3" data-format-field="persediaan">
                                        <label class="form-label">Kode Barang</label>
                                        <input type="text" class="form-control" name="sheet[{{ $i }}][kode_barang]"
                                               value="{{ old("sheet.$i.kode_barang") }}"
                                               placeholder="Boleh dikosongkan">
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-eye"></i> Lihat Pratinjau Hasil Konversi
                </button>
                <a href="{{ route('admin-gudang.konversi.index') }}" class="btn btn-secondary">Upload File Lain</a>
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        var select = document.getElementById('format-tujuan');
        function sesuaikan() {
            document.querySelectorAll('[data-format-field]').forEach(function (el) {
                var cocok = el.getAttribute('data-format-field').split(',').indexOf(select.value) !== -1;
                el.style.display = cocok ? '' : 'none';
                el.querySelectorAll('input, select').forEach(function (input) { input.disabled = !cocok; });
            });
        }
        select.addEventListener('change', sesuaikan);
        sesuaikan();
    })();
</script>
@endsection
