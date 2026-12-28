@extends('layouts.kai')

@section('title', 'Tambah Bahan Masuk')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Input Bahan Masuk</h4>
                    <a href="{{ route('bahan-masuk.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('bahan-masuk.store') }}" method="POST" id="bahanMasukForm">
                    @csrf
                    <!-- Step 1: Selection Filters -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="kejuruan_id">Kejuruan <span class="text-danger">*</span></label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id" required>
                                    <option value="">-- Pilih Kejuruan --</option>
                                    @foreach($kejuruanList as $kejuruan)
                                        <option value="{{ $kejuruan->id }}">{{ $kejuruan->nama_kejuruan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Program Pelatihan <span class="text-danger">*</span></label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" disabled required>
                                    <option value="">-- Pilih Program Pelatihan --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="paket_id">Paket <span class="text-danger">*</span></label>
                                <select class="form-control" id="paket_id" name="paket_id" disabled required>
                                    <option value="">-- Pilih Paket --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Material Selection Section -->
                    <div id="materials-section" class="mb-4" style="display: none;">
                        <h5>Daftar Bahan</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th width="6%" class="text-center">Pilih</th>
                                        <th>Nama Bahan</th>
                                        <th>Spesifikasi</th>
                                        <th width="12%">Satuan</th>
                                        <th width="14%" class="text-center">Jumlah</th>
                                        <th width="14%" class="text-center">+Sisa</th>
                                    </tr>
                                </thead>
                                <tbody id="materials-list">
                                    <!-- Materials will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Step 3: Supplier and Recipient Information (Initially hidden) -->
                    <div id="supplier-section" class="row" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_masuk">Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                       value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="supplier">Supplier <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="supplier" name="supplier" 
                                       value="{{ old('supplier') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="recipient-section" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="penerima_barang">Penerima Barang <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="penerima_barang" name="penerima_barang" 
                                       value="{{ old('penerima_barang', auth()->user()->name) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="nip_penerima">NIP Penerima</label>
                                <input type="text" class="form-control" id="nip_penerima" name="nip_penerima" 
                                       placeholder="Contoh: 19910122 202012 2 016 (Opsional)" 
                                       value="{{ old('nip_penerima') }}">
                                <small class="text-muted">Kosongkan jika tidak ada NIP</small>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group mb-3">
                                <label for="keterangan">Keterangan</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" rows="2" placeholder="Masukkan keterangan tambahan...">{{ old('keterangan') }}</textarea>
                            </div>
                        </div>
                    </div>
                    

                    
                    <div class="row">
                    </div>

                    <!-- Submit Button (Initially hidden) -->
                    <div class="form-group mt-3" id="submit-section" style="display: none;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan
                        </button>
                        <a href="{{ route('bahan-masuk.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Sisa Bahan Pelatihan -->
<div class="modal fade" id="sisaModal" tabindex="-1" aria-labelledby="sisaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="sisaModalLabel">
                    <i class="fa fa-plus-circle text-primary me-2"></i> Tambah Sisa Bahan Pelatihan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal_bahan_id">
                <div class="mb-3">
                    <label class="form-label text-muted mb-0 small">NAMA BAHAN</label>
                    <div class="fw-bold fs-6" id="modal_nama_bahan">-</div>
                    <small class="text-muted d-block" id="modal_spesifikasi">-</small>
                </div>
                <div class="alert alert-info py-2 px-3 mb-3 border-0" style="font-size: 13px;">
                    <i class="fa fa-info-circle me-1"></i> Bahan ini tercatat pernah dikeluarkan untuk pelatihan (Tersedia Sisa: <span id="modal_stok_keluar" class="fw-bold">0</span> <span id="modal_satuan"></span>). Masukkan jumlah sisa yang akan dialihkan ke bahan masuk ini:
                </div>
                <div class="mb-3">
                    <label for="modal_sisa_qty" class="form-label fw-bold">
                        Jumlah Sisa Yang Dialihkan <span class="text-danger">*</span>
                        <span class="text-muted fw-normal small">(Maksimal: <span id="modal_max_sisa">0</span> <span id="modal_satuan_sub"></span>)</span>
                    </label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="modal_sisa_qty" min="1" value="1" placeholder="Masukkan jumlah sisa">
                        <span class="input-group-text" id="modal_input_satuan">Satuan</span>
                    </div>
                    <small class="text-muted">Jumlah ini akan dicatat sebagai peralihan sisa dan otomatis ditambahkan ke jumlah bahan masuk.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="applySisa()"><i class="fa fa-check"></i> Terapkan Sisa</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentMaterialsMap = {};

function secureFetch(url) {
    return fetch("{{ url('') }}" + url);
}

document.getElementById('kejuruan_id').addEventListener('change', function() {
    const kejuruanId = this.value;
    const programSelect = document.getElementById('program_pelatihan_id');
    const paketSelect = document.getElementById('paket_id');
    
    programSelect.innerHTML = '<option value="">-- Pilih Program Pelatihan --</option>';
    paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
    programSelect.disabled = true;
    paketSelect.disabled = true;
    document.getElementById('materials-section').style.display = 'none';
    
    if (kejuruanId) {
        programSelect.disabled = false;
        secureFetch(`/api/program-pelatihan-by-kejuruan/${kejuruanId}`)
            .then(response => response.json())
            .then(data => {
                data.forEach(p => programSelect.add(new Option(p.nama_program, p.id)));
            })
            .catch(err => programSelect.innerHTML = '<option value="">Gagal memuat</option>');
    }
});

document.getElementById('program_pelatihan_id').addEventListener('change', function() {
    const programId = this.value;
    const paketSelect = document.getElementById('paket_id');
    
    paketSelect.innerHTML = '<option value="">-- Pilih Paket --</option>';
    paketSelect.disabled = true;
    document.getElementById('materials-section').style.display = 'none';
    
    if (programId) {
        paketSelect.disabled = false;
        secureFetch(`/api/paket-by-program/${programId}`)
            .then(response => response.json())
            .then(data => {
                data.forEach(p => paketSelect.add(new Option(p.nama_paket, p.id)));
            })
            .catch(err => paketSelect.innerHTML = '<option value="">Gagal memuat</option>');
    }
});

document.getElementById('paket_id').addEventListener('change', function() {
    const kejuruanId = document.getElementById('kejuruan_id').value;
    const programId = document.getElementById('program_pelatihan_id').value;
    const paketId = this.value;
    const materialsList = document.getElementById('materials-list');
    
    materialsList.innerHTML = '';
    document.getElementById('materials-section').style.display = 'none';
    currentMaterialsMap = {};
    
    if (paketId && kejuruanId && programId) {
        document.getElementById('materials-section').style.display = 'block';
        secureFetch(`/api/bahan-by-filters?kejuruan_id=${kejuruanId}&program_pelatihan_id=${programId}&paket_id=${paketId}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    data.forEach(bahan => {
                        currentMaterialsMap[bahan.id] = bahan;
                        const hasSisa = !!bahan.has_sisa;
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td class="text-center">
                                <input type="checkbox" class="material-checkbox form-check-input" id="check_${bahan.id}" value="${bahan.id}" onchange="toggleMaterialInput(${bahan.id})">
                            </td>
                            <td><strong>${bahan.nama_bahan}</strong></td>
                            <td>${bahan.spesifikasi ? bahan.spesifikasi : '-'}</td>
                            <td>${bahan.satuan}</td>
                            <td class="text-center">
                                <input type="number" class="form-control material-quantity mx-auto text-center" id="qty_${bahan.id}" name="materials[${bahan.id}][jumlah]" min="0" value="0" disabled style="width: 100px;" oninput="updateTotalHelper(${bahan.id})">
                                <input type="hidden" name="materials[${bahan.id}][bahan_id]" value="${bahan.id}">
                                <div id="total_hint_${bahan.id}"></div>
                            </td>
                            <td class="text-center" id="col_sisa_${bahan.id}">
                                ${hasSisa ? `
                                    <div id="sisa_container_${bahan.id}">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 text-nowrap" onclick="openSisaModal(${bahan.id})" title="Tersedia sisa: ${bahan.stok_keluar} ${bahan.satuan}">
                                            <i class="fa fa-plus"></i> Sisa (${bahan.stok_keluar})
                                        </button>
                                        <input type="hidden" name="materials[${bahan.id}][sisa_peralihan]" id="sisa_input_${bahan.id}" value="0">
                                    </div>
                                ` : `
                                    <span class="text-muted" style="opacity: 0.35; font-size: 18px; font-weight: bold;">-</span>
                                    <input type="hidden" name="materials[${bahan.id}][sisa_peralihan]" value="0">
                                `}
                            </td>
                        `;
                        materialsList.appendChild(row);
                    });
                } else {
                    materialsList.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">Tidak ada bahan ditemukan</td></tr>';
                }
            })
            .catch(err => materialsList.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-danger">Gagal memuat bahan</td></tr>');
    }
});

function toggleMaterialInput(bahanId) {
    const checkbox = document.getElementById(`check_${bahanId}`);
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    const sisaInput = document.getElementById(`sisa_input_${bahanId}`);
    if (!checkbox || !qtyInput) return;
    
    qtyInput.disabled = !checkbox.checked;
    if (checkbox.checked) {
        const sisaVal = sisaInput ? parseInt(sisaInput.value) || 0 : 0;
        if (sisaVal === 0 && (!qtyInput.value || qtyInput.value === '0')) {
            qtyInput.value = '1';
        }
    } else {
        qtyInput.value = '0';
    }
    updateTotalHelper(bahanId);
    checkMaterialsSelection();
}

function checkMaterialsSelection() {
    const show = document.querySelectorAll('.material-checkbox:checked').length > 0;
    document.getElementById('supplier-section').style.display = show ? 'flex' : 'none';
    document.getElementById('recipient-section').style.display = show ? 'flex' : 'none';
    document.getElementById('submit-section').style.display = show ? 'block' : 'none';
}

function openSisaModal(bahanId) {
    const bahan = currentMaterialsMap[bahanId];
    if (!bahan) return;

    document.getElementById('modal_bahan_id').value = bahan.id;
    document.getElementById('modal_nama_bahan').textContent = bahan.nama_bahan;
    document.getElementById('modal_spesifikasi').textContent = bahan.spesifikasi || '-';
    document.getElementById('modal_stok_keluar').textContent = bahan.stok_keluar || '0';
    document.getElementById('modal_max_sisa').textContent = bahan.stok_keluar || '0';
    document.getElementById('modal_satuan').textContent = bahan.satuan || 'Pcs';
    document.getElementById('modal_satuan_sub').textContent = bahan.satuan || 'Pcs';
    document.getElementById('modal_input_satuan').textContent = bahan.satuan || 'Pcs';

    const sisaInput = document.getElementById(`sisa_input_${bahanId}`);
    const currentSisa = sisaInput ? parseInt(sisaInput.value) || 0 : 0;
    const qtyInput = document.getElementById('modal_sisa_qty');
    qtyInput.max = bahan.stok_keluar || 999999;
    qtyInput.value = currentSisa > 0 ? currentSisa : (bahan.stok_keluar || 1);

    const modalEl = document.getElementById('sisaModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function applySisa() {
    const bahanId = document.getElementById('modal_bahan_id').value;
    const bahan = currentMaterialsMap[bahanId];
    const sisaVal = parseInt(document.getElementById('modal_sisa_qty').value) || 0;
    if (sisaVal < 1) {
        alert('Jumlah sisa minimal 1');
        return;
    }
    const maxSisa = bahan ? parseInt(bahan.stok_keluar) || 0 : 0;
    if (maxSisa > 0 && sisaVal > maxSisa) {
        alert(`Jumlah sisa tidak boleh melebihi sisa yang tersedia (${maxSisa})`);
        return;
    }

    const checkbox = document.getElementById(`check_${bahanId}`);
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    const sisaContainer = document.getElementById(`sisa_container_${bahanId}`);

    // Pastikan checkbox aktif
    if (checkbox && !checkbox.checked) {
        checkbox.checked = true;
        qtyInput.disabled = false;
    }

    // Update tampilan kolom sisa menjadi badge aktif
    if (sisaContainer) {
        sisaContainer.innerHTML = `
            <div class="d-inline-flex align-items-center gap-1 justify-content-center">
                <span class="badge bg-success-subtle text-success border border-success" 
                      style="cursor: pointer; font-size: 12px; padding: 5px 8px;" 
                      onclick="openSisaModal(${bahanId})" 
                      title="Klik untuk ubah jumlah sisa (Sisa Tersedia: ${maxSisa})">
                    +${sisaVal} Sisa (${maxSisa})
                </span>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-1" onclick="removeSisa(${bahanId})" title="Hapus sisa">
                    <i class="fa fa-times"></i>
                </button>
                <input type="hidden" name="materials[${bahanId}][sisa_peralihan]" id="sisa_input_${bahanId}" value="${sisaVal}">
            </div>
        `;
    }

    // Tutup modal
    const modalEl = document.getElementById('sisaModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) modal.hide();

    updateTotalHelper(bahanId);
    checkMaterialsSelection();
}

function removeSisa(bahanId) {
    const bahan = currentMaterialsMap[bahanId];
    const sisaContainer = document.getElementById(`sisa_container_${bahanId}`);
    const stokKeluar = bahan ? (bahan.stok_keluar || 0) : 0;
    if (sisaContainer) {
        sisaContainer.innerHTML = `
            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 text-nowrap" onclick="openSisaModal(${bahanId})" title="Tersedia sisa: ${stokKeluar} ${bahan ? bahan.satuan : ''}">
                <i class="fa fa-plus"></i> Sisa (${stokKeluar})
            </button>
            <input type="hidden" name="materials[${bahanId}][sisa_peralihan]" id="sisa_input_${bahanId}" value="0">
        `;
    }
    updateTotalHelper(bahanId);
}

function updateTotalHelper(bahanId) {
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    const sisaInput = document.getElementById(`sisa_input_${bahanId}`);
    const hint = document.getElementById(`total_hint_${bahanId}`);
    if (!hint) return;
    const qty = parseInt(qtyInput ? qtyInput.value : 0) || 0;
    const sisa = parseInt(sisaInput ? sisaInput.value : 0) || 0;
    if (sisa > 0) {
        hint.innerHTML = `<span class="badge bg-light text-primary border border-primary-subtle mt-1" style="font-size: 11px;" title="Total Kuantitas: ${qty} input + ${sisa} sisa">Total: <strong>${qty + sisa}</strong></span>`;
    } else {
        hint.innerHTML = '';
    }
}
</script>
@endsection