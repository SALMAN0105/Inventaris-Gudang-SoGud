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
                Centang sheet yang mau dimasukkan (boleh lebih dari satu). Kejuruan dan
                program <strong>terisi otomatis dari kop sheet</strong> dan dicocokkan ke
                struktur terdaftar, lalu pilih <strong>kode paketnya</strong> dari dropdown
                (isinya hanya paket milik program itu, tiap sheet kodenya sendiri).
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
                                        <select class="form-select chain-kejuruan" name="sheet[{{ $i }}][kejuruan]"
                                                data-terpilih="{{ old("sheet.$i.kejuruan", $sheet['cocok']['kejuruan'] ?? '') }}">
                                            <option value="">— Pilih kejuruan —</option>
                                            @foreach($struktur as $kejuruan)
                                                <option value="{{ $kejuruan['nama'] }}">{{ $kejuruan['nama'] }}</option>
                                            @endforeach
                                        </select>
                                        @if(!empty($sheet['kejuruan']) && empty($sheet['cocok']['kejuruan']))
                                            <small class="text-warning">Kop sheet: "{{ $sheet['kejuruan'] }}" tidak ditemukan di struktur terdaftar, pilih manual atau buat dulu di menu Struktur Pelatihan.</small>
                                        @elseif(!empty($sheet['kejuruan']))
                                            <small class="text-muted">Dari kop: "{{ $sheet['kejuruan'] }}"</small>
                                        @endif
                                    </div>
                                    <div class="col-md-3" data-format-field="bahan,bahan_masuk,bahan_keluar">
                                        <label class="form-label">Program Pelatihan</label>
                                        <select class="form-select chain-program" name="sheet[{{ $i }}][program]"
                                                data-terpilih="{{ old("sheet.$i.program", $sheet['cocok']['program'] ?? '') }}">
                                            <option value="">— Pilih program —</option>
                                        </select>
                                        @if(!empty($sheet['program']) && empty($sheet['cocok']['program']))
                                            <small class="text-warning">Kop sheet: "{{ $sheet['program'] }}" tidak ditemukan di struktur terdaftar, pilih manual atau buat dulu di menu Struktur Pelatihan.</small>
                                        @elseif(!empty($sheet['program']))
                                            <small class="text-muted">Dari kop: "{{ $sheet['program'] }}"</small>
                                        @endif
                                    </div>
                                    <div class="col-md-3" data-format-field="bahan,bahan_masuk,bahan_keluar">
                                        <label class="form-label">Kode Paket</label>
                                        <select class="form-select chain-paket" name="sheet[{{ $i }}][kode_paket]"
                                                data-terpilih="{{ old("sheet.$i.kode_paket") }}">
                                            <option value="">— Pilih kode paket —</option>
                                        </select>
                                        <small class="text-muted chain-paket-ket"></small>
                                    </div>
                                    <div class="col-md-3" data-format-field="bahan">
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
        var struktur = @json($struktur);

        // Dropdown berantai Kejuruan -> Program -> Kode Paket.
        document.querySelectorAll('.card-body').forEach(function (card) {
            var selKejuruan = card.querySelector('.chain-kejuruan');
            if (!selKejuruan) return;
            var selProgram = card.querySelector('.chain-program');
            var selPaket = card.querySelector('.chain-paket');
            var ketPaket = card.querySelector('.chain-paket-ket');

            function isiProgram(terpilih) {
                var kejuruan = struktur.find(function (k) { return k.nama === selKejuruan.value; });
                selProgram.innerHTML = '<option value="">— Pilih program —</option>';
                (kejuruan ? kejuruan.programs : []).forEach(function (p) {
                    var opt = document.createElement('option');
                    opt.value = p.nama;
                    opt.textContent = p.nama;
                    if (p.nama === terpilih) opt.selected = true;
                    selProgram.appendChild(opt);
                });
            }

            function isiPaket(terpilih) {
                var kejuruan = struktur.find(function (k) { return k.nama === selKejuruan.value; });
                var program = kejuruan ? kejuruan.programs.find(function (p) { return p.nama === selProgram.value; }) : null;
                selPaket.innerHTML = '<option value="">— Pilih kode paket —</option>';
                var pakets = program ? program.pakets : [];
                pakets.forEach(function (pk) {
                    var opt = document.createElement('option');
                    opt.value = pk.kode;
                    opt.textContent = pk.nama ? pk.kode + ' — ' + pk.nama : pk.kode;
                    if (pk.kode === terpilih) opt.selected = true;
                    selPaket.appendChild(opt);
                });
                if (program && pakets.length === 0) {
                    ketPaket.textContent = 'Belum ada paket untuk program ini. Buat dulu paketnya di menu Struktur Pelatihan, baru sheet ini bisa dilanjutkan.';
                    ketPaket.className = 'text-warning chain-paket-ket';
                } else {
                    ketPaket.textContent = '';
                    ketPaket.className = 'text-muted chain-paket-ket';
                }
            }

            // Nilai awal: hasil cocok otomatis dari kop sheet.
            selKejuruan.value = selKejuruan.getAttribute('data-terpilih') || '';
            isiProgram(selProgram.getAttribute('data-terpilih') || '');
            isiPaket(selPaket.getAttribute('data-terpilih') || '');

            selKejuruan.addEventListener('change', function () { isiProgram(''); isiPaket(''); });
            selProgram.addEventListener('change', function () { isiPaket(''); });
        });

        // Isian menyesuaikan format tujuan.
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
