@extends('layouts.kai')

@section('title', 'Data Bahan Keluar')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Data Bahan Keluar</h4>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('bahan-keluar.transaksi.index') }}" class="btn btn-info btn-sm text-white">
                            <i class="fas fa-list-alt"></i> Lihat Transaksi
                        </a>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                            <i class="fas fa-file-excel"></i> Import Excel
                        </button>
                        <a href="{{ route('bahan-keluar.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah Data
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Modal Import Excel -->
                <div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-success text-white">
                                <h5 class="modal-title" id="importExcelModalLabel"><i class="fas fa-file-excel"></i> Import Data Bahan Keluar</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form id="formImportBahanKeluar" action="{{ route('bahan-keluar.import') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="allow_zero" id="allow_zero_input" value="0">
                                <div class="modal-body">
                                    <div id="importErrorAlert" class="alert alert-danger d-none mb-3" role="alert"></div>

                                    <div class="alert alert-info mb-3">
                                        <strong>Format Excel:</strong>
                                        <p class="mb-2">Baris pertama (header) di Excel dapat menggunakan kolom ini:</p>
                                        <code>kejuruan, program_pelatihan, kode_paket, nama_bahan, spesifikasi, jumlah</code>
                                        <hr>
                                        <ul class="mb-0">
                                            <li>Kolom <code>spesifikasi</code> bersifat opsional namun <strong>sangat disarankan</strong> jika ada beberapa bahan dengan nama sama tetapi spesifikasi/ukuran berbeda (contoh: Kertas A4 vs Kertas Folio, Spidol Hitam vs Spidol Biru).</li>
                                            <li>Pastikan data bahan pelatihan sudah terdaftar di Master Data dan stok mencukupi.</li>
                                            <li>Jika stok tidak mencukupi, sistem akan menolak proses import baris tersebut.</li>
                                            <li>Semua bahan di dalam Excel akan masuk ke dalam 1 transaksi yang sama menggunakan form di bawah.</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="tanggal_keluar" class="form-label">Tanggal Keluar <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" required value="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="instruktur" class="form-label">Instruktur <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="instruktur" name="instruktur" placeholder="Masukkan nama instruktur..." required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                                        <textarea class="form-control" id="keterangan" name="keterangan" rows="2" placeholder="Masukkan keterangan tambahan..."></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="gambar" class="form-label">Bukti Gambar (Opsional)</label>
                                            <input class="form-control" type="file" id="gambar" name="gambar" accept="image/*">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="file_excel" class="form-label">File Excel (.xls, .xlsx) <span class="text-danger">*</span></label>
                                            <input class="form-control" type="file" id="file_excel" name="file_excel" accept=".xls,.xlsx" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" id="btnSubmitImport" class="btn btn-success">Import & Verifikasi</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Modal Konfirmasi Barang Jumlah 0 -->
                <div class="modal fade" id="confirmZeroModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="confirmZeroModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-warning text-dark">
                                <h5 class="modal-title" id="confirmZeroModalLabel">
                                    <i class="fas fa-exclamation-triangle"></i> Konfirmasi Barang Jumlah 0
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p class="fs-6 mb-2">
                                    File excel yang anda upload terdapt salah satu baris data yang memiliki jumlah 0, apakah lanjutkan ?
                                </p>
                                <div id="zeroRowsContainer" class="alert alert-light border small mb-0 p-2 {{ session('confirm_zero_quantity') && session('zero_rows') ? '' : 'd-none' }}" style="max-height: 150px; overflow-y: auto;">
                                    <strong>Detail baris dengan jumlah 0:</strong>
                                    <ul class="mb-0 ps-3" id="zeroRowsList">
                                        @if (session('confirm_zero_quantity') && session('zero_rows'))
                                            @foreach(session('zero_rows') as $zRow)
                                                <li>Baris {{ $zRow['row'] }}: <strong>{{ $zRow['nama_bahan'] }}</strong> (Jumlah: 0)</li>
                                            @endforeach
                                        @endif
                                    </ul>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" id="btnBatalZero" data-bs-dismiss="modal">Batal</button>
                                @if (session('confirm_zero_quantity'))
                                    <form action="{{ route('bahan-keluar.import.confirm') }}" method="POST" class="d-inline" id="formConfirmZeroSession">
                                        @csrf
                                        <input type="hidden" name="temp_file" value="{{ session('temp_file') }}">
                                        <input type="hidden" name="temp_gambar" value="{{ session('temp_gambar') }}">
                                        <input type="hidden" name="tanggal_keluar" value="{{ session('t_tanggal_keluar') }}">
                                        <input type="hidden" name="instruktur" value="{{ session('t_instruktur') }}">
                                        <input type="hidden" name="keterangan" value="{{ session('t_keterangan') }}">
                                        <button type="submit" class="btn btn-warning">Ya, Lanjutkan</button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-warning" id="btnYaLanjutkanZero">Ya, Lanjutkan</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                
                @if (session('export_confirmation_id'))
                    <!-- Export Confirmation Modal -->
                    <div class="modal fade" id="exportConfirmationModal" tabindex="-1" aria-labelledby="exportConfirmationLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="exportConfirmationLabel">Konfirmasi Ekspor</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p><strong>Barang keluar berhasil ditambahkan!</strong></p>
                                    <p>Apakah Anda ingin meng-export bukti daftar bahan keluar?</p>
                                </div>
                                <div class="modal-footer">
                                    <a href="{{ route('bahan-keluar.docx', session('export_confirmation_id')) }}" class="btn btn-primary">Export Word</a>
                                    <a href="{{ route('bahan-keluar.pdf', session('export_confirmation_id')) }}" class="btn btn-danger">Export PDF</a>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            var exportModal = new bootstrap.Modal(document.getElementById('exportConfirmationModal'));
                            exportModal.show();
                        });
                    </script>
                @endif

                <form method="GET" action="{{ route('bahan-keluar.index') }}" class="mb-3">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Filter Kejuruan</label>
                                <!-- TAMBAHAN JAVASCRIPT: Kosongkan dropdown program dan paket jika kejuruan diubah -->
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" onchange="document.getElementById('program_pelatihan_id').value=''; document.getElementById('paket_id').value=''; this.form.submit()">
                                    <option value="">-- Semua Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ request('kejuruan_id') == $kejuruan->id ? 'selected' : '' }}>
                                            {{ $kejuruan->kode_kejuruan }} - {{ $kejuruan->nama_kejuruan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Filter Program Pelatihan</label>
                                <!-- TAMBAHAN JAVASCRIPT: Kosongkan dropdown paket jika program diubah -->
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" onchange="document.getElementById('paket_id').value=''; this.form.submit()">
                                    <option value="">-- Semua Program Pelatihan --</option>
                                    @foreach($programPelatihanList as $program)
                                        <option value="{{ $program->id }}" {{ request('program_pelatihan_id') == $program->id ? 'selected' : '' }}>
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
                                    @foreach($paketList as $paket)
                                        <option value="{{ $paket->id }}" {{ request('paket_id') == $paket->id ? 'selected' : '' }}>
                                            {{ $paket->nama_paket }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="3%">No</th>
                                <th>Nama Bahan</th>
                                <th>Spesifikasi</th>
                                <th>Nama Pelatihan</th>
                                <th>Paket</th>
                                <th>Hari/Tanggal</th>
                                <th>Keterangan</th>
                                <th>Gambar</th>
                                <th width="15%" class="text-center text-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bahanKeluar as $item)
                                @php
                                    // Mencoba mengambil gambar dari item bahan keluar, jika tidak ada ambil dari master bahan
                                    $gambarPath = $item->gambar ?? ($item->bahan->gambar ?? null);
                                    $namaBahan = $item->nama_bahan ?? ($item->bahan->nama_bahan ?? 'Bahan');
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration + ($bahanKeluar->currentPage() - 1) * $bahanKeluar->perPage() }}</td>
                                    <td>{{ $namaBahan }}</td>
                                    <td>{{ $item->bahan->spesifikasi ?? '-' }}</td>
                                    <td>{{ $item->bahan->programPelatihan->nama_program ?? '-' }}</td>
                                    <td>{{ $item->paket->nama_paket ?? '-' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($item->tanggal_keluar)->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                                    <td>{{ $item->keterangan ?? '-' }}</td>
                                    <td>
                                        @if($gambarPath)
                                            <a href="javascript:void(0)" 
                                               onclick="viewImage('{{ asset('storage/' . $gambarPath) }}', '{{ $namaBahan }}')">
                                                <img src="{{ asset('storage/' . $gambarPath) }}" 
                                                     alt="Gambar" 
                                                     width="50" 
                                                     height="50" 
                                                     style="object-fit: cover; border: 1px solid #ddd; border-radius: 4px; cursor: zoom-in;">
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('bahan-keluar.show', $item->id) }}" 
                                               class="btn btn-info btn-sm" title="Detail">
                                                <i class="fa fa-eye" style="color: white;"></i>
                                            </a>
                                            <a href="{{ route('bahan-keluar.docx', $item->id) }}" 
                                               class="btn btn-primary btn-sm" title="Export Word">
                                                <i class="fa fa-file-word" style="color: white;"></i>
                                            </a>
                                            <a href="{{ route('bahan-keluar.edit', $item->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit" style="color: white;"></i>
                                            </a>
                                            <form action="{{ route('bahan-keluar.destroy', $item->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fa fa-trash" style="color: white;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center">Belum ada data bahan keluar</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $bahanKeluar->firstItem() ?: 0 }} to {{ $bahanKeluar->lastItem() ?: 0 }} of {{ $bahanKeluar->total() }} entries
                    </div>
                    <div>
                        {{ $bahanKeluar->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal untuk Preview Gambar -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-labelledby="imagePreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imagePreviewModalLabel">Preview Gambar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalPreviewImage" class="img-fluid rounded" alt="Preview" style="max-height: 80vh;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    function viewImage(src, title) {
        document.getElementById('modalPreviewImage').src = src;
        document.getElementById('imagePreviewModalLabel').innerText = 'Gambar: ' + title;
        var myModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
        myModal.show();
    }

    document.addEventListener('DOMContentLoaded', function() {
        @if (session('confirm_zero_quantity'))
            var zeroModal = new bootstrap.Modal(document.getElementById('confirmZeroModal'));
            zeroModal.show();
        @endif

        const formImport = document.getElementById('formImportBahanKeluar');
        const allowZeroInput = document.getElementById('allow_zero_input');
        const submitBtn = document.getElementById('btnSubmitImport');
        const errorAlert = document.getElementById('importErrorAlert');
        const confirmZeroModalEl = document.getElementById('confirmZeroModal');
        let confirmZeroModalInstance = null;

        if (formImport) {
            formImport.addEventListener('submit', function(e) {
                if (allowZeroInput.value === '1') {
                    return true;
                }

                e.preventDefault();
                if (errorAlert) {
                    errorAlert.classList.add('d-none');
                    errorAlert.innerText = '';
                }

                const originalBtnHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memeriksa data...';

                const formData = new FormData(formImport);

                fetch("{{ route('bahan-keluar.import') }}", {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(async response => {
                    const data = await response.json().catch(() => null);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;

                    if (!response.ok) {
                        const message = (data && data.message) ? data.message : 'Terjadi kesalahan saat memproses file.';
                        if (errorAlert) {
                            errorAlert.innerText = message;
                            errorAlert.classList.remove('d-none');
                        } else {
                            alert(message);
                        }
                        return;
                    }

                    if (data && data.status === 'has_zero') {
                        // Sembunyikan modal form import
                        const importModalEl = document.getElementById('importExcelModal');
                        const importModal = bootstrap.Modal.getInstance(importModalEl);
                        if (importModal) {
                            importModal.hide();
                        }

                        // Isi detail baris jumlah 0
                        if (data.zero_rows && data.zero_rows.length > 0) {
                            let listHtml = '';
                            data.zero_rows.forEach(item => {
                                listHtml += `<li>Baris ${item.row}: <strong>${item.nama_bahan}</strong> (Jumlah: 0)</li>`;
                            });
                            document.getElementById('zeroRowsList').innerHTML = listHtml;
                            document.getElementById('zeroRowsContainer').classList.remove('d-none');
                        }

                        // Buka modal konfirmasi zero
                        if (!confirmZeroModalInstance) {
                            confirmZeroModalInstance = new bootstrap.Modal(confirmZeroModalEl);
                        }
                        confirmZeroModalInstance.show();
                    } else if (data && data.status === 'success') {
                        window.location.href = data.redirect || "{{ route('bahan-keluar.index') }}";
                    }
                })
                .catch(err => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                    // Fallback jika fetch bermasalah: submit form secara normal
                    formImport.submit();
                });
            });
        }

        const btnYaLanjutkan = document.getElementById('btnYaLanjutkanZero');
        if (btnYaLanjutkan) {
            btnYaLanjutkan.addEventListener('click', function() {
                if (confirmZeroModalInstance) {
                    confirmZeroModalInstance.hide();
                }
                allowZeroInput.value = '1';

                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Mengimpor data...';

                formImport.submit();
            });
        }

        const btnBatalZero = document.getElementById('btnBatalZero');
        if (btnBatalZero) {
            btnBatalZero.addEventListener('click', function() {
                allowZeroInput.value = '0';
                const importModalEl = document.getElementById('importExcelModal');
                if (importModalEl) {
                    var importModal = bootstrap.Modal.getInstance(importModalEl) || new bootstrap.Modal(importModalEl);
                    importModal.show();
                }
            });
        }
    });
</script>
@endsection