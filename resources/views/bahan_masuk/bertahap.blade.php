@extends('layouts.kai')

@section('title', 'Bahan Masuk Bertahap')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Input Bahan Masuk Bertahap</h4>
                        <small class="text-muted">Melanjutkan Transaksi: <span class="badge bg-primary text-white">{{ $transaksi->kode_transaksi }}</span></small>
                    </div>
                    <a href="{{ route('bahan-masuk.show', $transaksi->id) }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali ke Detail
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if (isset($errors) && $errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Ringkasan Informasi Transaksi -->
                <div class="alert alert-info border-0 shadow-sm mb-4">
                    <div class="row">
                        <div class="col-md-4">
                            <p class="mb-1"><strong>Kejuruan:</strong> {{ $transaksi->kejuruan->nama_kejuruan ?? '-' }}</p>
                            <p class="mb-0"><strong>Program Pelatihan:</strong> {{ $transaksi->paket->programPelatihan->nama_program ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p class="mb-1"><strong>Paket:</strong> {{ $transaksi->paket->nama_paket ?? '-' }}</p>
                            <p class="mb-0"><strong>Supplier Utama:</strong> {{ $transaksi->supplier ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p class="mb-1"><strong>Penerima:</strong> {{ $transaksi->penerima_barang ?? '-' }}</p>
                            <p class="mb-0"><strong>Status Penerimaan:</strong> 
                                <span class="badge bg-success">{{ $receivedMap->count() }} dari {{ $allMaterials->count() }} Bahan Telah Masuk</span>
                            </p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('bahan-masuk.bertahap.store', $transaksi->id) }}" method="POST" id="bertahapForm">
                    @csrf

                    <!-- Section: Daftar Bahan (Sesuai Gambar 3) -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="mb-0">Daftar Bahan</h5>
                            <small class="text-muted">Bahan dari record sebelumnya otomatis tercentang. Centang bahan yang baru masuk pada tahap ini.</small>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th width="8%" class="text-center">PILIH</th>
                                        <th>NAMA BAHAN</th>
                                        <th>SPESIFIKASI</th>
                                        <th width="12%">SATUAN</th>
                                        <th width="14%" class="text-center">JUMLAH</th>
                                        <th width="14%" class="text-center">+SISA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($allMaterials as $bahan)
                                        @php
                                            $isAlreadyReceived = $receivedMap->has($bahan->id);
                                            $prevEntries = $isAlreadyReceived ? $receivedMap->get($bahan->id) : collect();
                                            $totalPrevQty = $prevEntries->sum(fn($e) => (int)$e->jumlah + (int)($e->sisa_peralihan ?? 0));
                                            $totalPrevSisa = $prevEntries->sum('sisa_peralihan');
                                            $lastDate = $prevEntries->sortByDesc('tanggal_masuk')->first()?->tanggal_masuk;

                                            $stokKeluar = \App\Models\BahanKeluar::where('bahan_id', $bahan->id)->sum('jumlah');
                                            if ($stokKeluar == 0 && $bahan->program_pelatihan_id) {
                                                $stokKeluar = \App\Models\BahanKeluar::whereHas('bahan', function($q) use ($bahan) {
                                                    $q->where('program_pelatihan_id', $bahan->program_pelatihan_id)
                                                      ->where('nama_bahan', $bahan->nama_bahan);
                                                })->sum('jumlah');
                                            }
                                            $hasSisa = $stokKeluar > 0;
                                        @endphp
                                        <tr class="{{ $isAlreadyReceived ? 'table-light' : '' }}">
                                            <td class="text-center">
                                                @if($isAlreadyReceived)
                                                    <!-- Tercentang otomatis untuk record sebelumnya -->
                                                    <input type="checkbox" 
                                                           class="form-check-input material-checkbox" 
                                                           id="check_{{ $bahan->id }}" 
                                                           checked 
                                                           disabled 
                                                           style="cursor: not-allowed; width: 1.25em; height: 1.25em;">
                                                @else
                                                    <!-- Belum masuk: bisa dicentang untuk masuk bertahap -->
                                                    <input type="checkbox" 
                                                           class="form-check-input material-checkbox new-material-checkbox" 
                                                           id="check_{{ $bahan->id }}" 
                                                           name="materials[{{ $bahan->id }}][selected]" 
                                                           value="1" 
                                                           onchange="toggleMaterialInput({{ $bahan->id }})"
                                                           style="cursor: pointer; width: 1.25em; height: 1.25em;">
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $bahan->nama_bahan }}</strong>
                                                @if($isAlreadyReceived)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-2">
                                                        <i class="fa fa-check"></i> Sudah Masuk ({{ $totalPrevQty }} {{ $bahan->satuan }})
                                                    </span>
                                                    @if($lastDate)
                                                        <small class="text-muted d-block mt-1">
                                                            <i class="far fa-clock"></i> Tgl: {{ \Carbon\Carbon::parse($lastDate)->locale('id')->translatedFormat('d/m/Y') }}
                                                        </small>
                                                    @endif
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle ms-2">
                                                        Belum Masuk
                                                    </span>
                                                @endif
                                            </td>
                                            <td>{{ $bahan->spesifikasi ?: '-' }}</td>
                                            <td>{{ $bahan->satuan ?: 'Pcs' }}</td>
                                            <td class="text-center">
                                                @if($isAlreadyReceived)
                                                    <input type="number" 
                                                           class="form-control text-center mx-auto" 
                                                           value="{{ $totalPrevQty }}" 
                                                           disabled 
                                                           readonly 
                                                           style="width: 100px; background-color: #f1f3f5;">
                                                @else
                                                    <input type="number" 
                                                           class="form-control material-quantity text-center mx-auto" 
                                                           id="qty_{{ $bahan->id }}" 
                                                           name="materials[{{ $bahan->id }}][jumlah]" 
                                                           min="0" 
                                                           value="0" 
                                                           disabled 
                                                           style="width: 100px;"
                                                           oninput="updateTotalHelperBertahap({{ $bahan->id }})">
                                                    <input type="hidden" name="materials[{{ $bahan->id }}][bahan_id]" value="{{ $bahan->id }}">
                                                    <div id="total_hint_{{ $bahan->id }}"></div>
                                                @endif
                                            </td>
                                            <td class="text-center" id="col_sisa_{{ $bahan->id }}">
                                                @if($isAlreadyReceived)
                                                    @if($totalPrevSisa > 0)
                                                        <span class="badge bg-success-subtle text-success border border-success" title="Tercatat ada peralihan sisa sebelumnya">
                                                            +{{ $totalPrevSisa }} Sisa
                                                        </span>
                                                    @else
                                                        <span class="text-muted" style="opacity: 0.35; font-size: 18px; font-weight: bold;">-</span>
                                                    @endif
                                                @else
                                                    @if($hasSisa)
                                                        <div id="sisa_container_{{ $bahan->id }}">
                                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 text-nowrap" 
                                                                    onclick="openSisaModalBertahap({{ $bahan->id }}, '{{ addslashes($bahan->nama_bahan) }}', '{{ addslashes($bahan->spesifikasi ?: '-') }}', '{{ addslashes($bahan->satuan ?: 'Pcs') }}', {{ $stokKeluar }})" 
                                                                    title="Tersedia sisa: {{ $stokKeluar }} {{ $bahan->satuan ?: 'Pcs' }}">
                                                                <i class="fa fa-plus"></i> Sisa ({{ $stokKeluar }})
                                                            </button>
                                                            <input type="hidden" name="materials[{{ $bahan->id }}][sisa_peralihan]" id="sisa_input_{{ $bahan->id }}" value="0">
                                                        </div>
                                                    @else
                                                        <span class="text-muted" style="opacity: 0.35; font-size: 18px; font-weight: bold;">-</span>
                                                        <input type="hidden" name="materials[{{ $bahan->id }}][sisa_peralihan]" value="0">
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4">Tidak ada bahan terdaftar untuk paket ini</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Section: Informasi Penerimaan Tahap Ini -->
                    <div id="bertahap-form-section" class="border rounded p-3 bg-light mb-4" style="display: none;">
                        <h6 class="fw-bold mb-3"><i class="fas fa-calendar-check text-primary me-2"></i>Informasi Penerimaan Tahap Ini</h6>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group mb-3">
                                    <label for="tanggal_masuk" class="form-label">Tanggal Masuk Tahap Ini <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" 
                                           value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required>
                                    <small class="text-muted">Tanggal fisik tiba di gudang</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-3">
                                    <label for="supplier" class="form-label">Supplier <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="supplier" name="supplier" 
                                           value="{{ old('supplier', $transaksi->supplier) }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-3">
                                    <label for="penerima_barang" class="form-label">Penerima Barang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="penerima_barang" name="penerima_barang" 
                                           value="{{ old('penerima_barang', $transaksi->penerima_barang ?? auth()->user()->name) }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-3">
                                    <label for="nip_penerima" class="form-label">NIP Penerima</label>
                                    <input type="text" class="form-control" id="nip_penerima" name="nip_penerima" 
                                           placeholder="Contoh: 19910122 202012 2 016"
                                           value="{{ old('nip_penerima', $transaksi->nip_penerima) }}">
                                    <small class="text-muted">Opsional / Kosongkan jika tidak ada</small>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="keterangan" class="form-label">Catatan / Keterangan Tambahan</label>
                                    <textarea class="form-control" id="keterangan" name="keterangan" rows="2" placeholder="Contoh: Pengiriman tahap ke-2 sisa barang paket...">{{ old('keterangan', $transaksi->keterangan) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="form-group mt-3" id="submit-section" style="display: none;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Bahan Masuk Bertahap
                        </button>
                        <a href="{{ route('bahan-masuk.show', $transaksi->id) }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Sisa Bahan Pelatihan (Bertahap) -->
<div class="modal fade" id="sisaModalBertahap" tabindex="-1" aria-labelledby="sisaModalBertahapLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="sisaModalBertahapLabel">
                    <i class="fa fa-plus-circle text-primary me-2"></i> Tambah Sisa Bahan Pelatihan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modal_bertahap_bahan_id">
                <div class="mb-3">
                    <label class="form-label text-muted mb-0 small">NAMA BAHAN</label>
                    <div class="fw-bold fs-6" id="modal_bertahap_nama_bahan">-</div>
                    <small class="text-muted d-block" id="modal_bertahap_spesifikasi">-</small>
                </div>
                <div class="alert alert-info py-2 px-3 mb-3 border-0" style="font-size: 13px;">
                    <i class="fa fa-info-circle me-1"></i> Bahan ini tercatat pernah dikeluarkan untuk pelatihan (Tersedia Sisa: <span id="modal_bertahap_stok_keluar" class="fw-bold">0</span> <span id="modal_bertahap_satuan"></span>). Masukkan jumlah sisa yang akan dialihkan ke bahan masuk tahap ini:
                </div>
                <div class="mb-3">
                    <label for="modal_bertahap_sisa_qty" class="form-label fw-bold">
                        Jumlah Sisa Yang Dialihkan <span class="text-danger">*</span>
                        <span class="text-muted fw-normal small">(Maksimal: <span id="modal_bertahap_max_sisa">0</span> <span id="modal_bertahap_satuan_sub"></span>)</span>
                    </label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="modal_bertahap_sisa_qty" min="1" value="1" placeholder="Masukkan jumlah sisa">
                        <span class="input-group-text" id="modal_bertahap_input_satuan">Satuan</span>
                    </div>
                    <small class="text-muted">Jumlah ini akan dicatat sebagai peralihan sisa dan otomatis ditambahkan ke jumlah bahan masuk.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="applySisaBertahap()"><i class="fa fa-check"></i> Terapkan Sisa</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentBertahapMaterials = {};

function toggleMaterialInput(bahanId) {
    const checkbox = document.getElementById(`check_${bahanId}`);
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    const sisaInput = document.getElementById(`sisa_input_${bahanId}`);
    
    if (checkbox.checked) {
        qtyInput.disabled = false;
        const sisaVal = sisaInput ? parseInt(sisaInput.value) || 0 : 0;
        if (sisaVal === 0 && (!qtyInput.value || qtyInput.value === '0')) {
            qtyInput.value = '1';
        }
    } else {
        qtyInput.disabled = true;
        qtyInput.value = '0';
    }
    updateTotalHelperBertahap(bahanId);
    checkSelection();
}

function checkSelection() {
    const checkedCount = document.querySelectorAll('.new-material-checkbox:checked').length;
    const formSection = document.getElementById('bertahap-form-section');
    const submitSection = document.getElementById('submit-section');

    if (checkedCount > 0) {
        formSection.style.display = 'block';
        submitSection.style.display = 'block';
    } else {
        formSection.style.display = 'none';
        submitSection.style.display = 'none';
    }
}

function openSisaModalBertahap(bahanId, namaBahan, spesifikasi, satuan, stokKeluar) {
    currentBertahapMaterials[bahanId] = { id: bahanId, nama_bahan: namaBahan, spesifikasi: spesifikasi, satuan: satuan, stok_keluar: stokKeluar };
    document.getElementById('modal_bertahap_bahan_id').value = bahanId;
    document.getElementById('modal_bertahap_nama_bahan').textContent = namaBahan;
    document.getElementById('modal_bertahap_spesifikasi').textContent = spesifikasi || '-';
    document.getElementById('modal_bertahap_stok_keluar').textContent = stokKeluar || '0';
    document.getElementById('modal_bertahap_max_sisa').textContent = stokKeluar || '0';
    document.getElementById('modal_bertahap_satuan').textContent = satuan || 'Pcs';
    document.getElementById('modal_bertahap_satuan_sub').textContent = satuan || 'Pcs';
    document.getElementById('modal_bertahap_input_satuan').textContent = satuan || 'Pcs';

    const sisaInput = document.getElementById(`sisa_input_${bahanId}`);
    const currentSisa = sisaInput ? parseInt(sisaInput.value) || 0 : 0;
    const qtyInput = document.getElementById('modal_bertahap_sisa_qty');
    qtyInput.max = stokKeluar || 999999;
    qtyInput.value = currentSisa > 0 ? currentSisa : (stokKeluar || 1);

    const modalEl = document.getElementById('sisaModalBertahap');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function applySisaBertahap() {
    const bahanId = document.getElementById('modal_bertahap_bahan_id').value;
    const mat = currentBertahapMaterials[bahanId] || {};
    const sisaVal = parseInt(document.getElementById('modal_bertahap_sisa_qty').value) || 0;
    if (sisaVal < 1) {
        alert('Jumlah sisa minimal 1');
        return;
    }
    const maxSisa = mat.stok_keluar || 0;
    if (maxSisa > 0 && sisaVal > maxSisa) {
        alert(`Jumlah sisa tidak boleh melebihi sisa yang tersedia (${maxSisa})`);
        return;
    }

    const checkbox = document.getElementById(`check_${bahanId}`);
    const qtyInput = document.getElementById(`qty_${bahanId}`);
    const sisaContainer = document.getElementById(`sisa_container_${bahanId}`);

    if (checkbox && !checkbox.checked) {
        checkbox.checked = true;
        qtyInput.disabled = false;
    }

    if (sisaContainer) {
        sisaContainer.innerHTML = `
            <div class="d-inline-flex align-items-center gap-1 justify-content-center">
                <span class="badge bg-success-subtle text-success border border-success" 
                      style="cursor: pointer; font-size: 12px; padding: 5px 8px;" 
                      onclick="openSisaModalBertahap(${bahanId}, '${mat.nama_bahan || ''}', '${mat.spesifikasi || ''}', '${mat.satuan || ''}', ${mat.stok_keluar || 0})" 
                      title="Klik untuk ubah jumlah sisa (Sisa Tersedia: ${maxSisa})">
                    +${sisaVal} Sisa (${maxSisa})
                </span>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-1" onclick="removeSisaBertahap(${bahanId})" title="Hapus sisa">
                    <i class="fa fa-times"></i>
                </button>
                <input type="hidden" name="materials[${bahanId}][sisa_peralihan]" id="sisa_input_${bahanId}" value="${sisaVal}">
            </div>
        `;
    }

    const modalEl = document.getElementById('sisaModalBertahap');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) modal.hide();

    updateTotalHelperBertahap(bahanId);
    checkSelection();
}

function removeSisaBertahap(bahanId) {
    const mat = currentBertahapMaterials[bahanId] || {};
    const sisaContainer = document.getElementById(`sisa_container_${bahanId}`);
    const stokKeluar = mat.stok_keluar || 0;
    if (sisaContainer) {
        sisaContainer.innerHTML = `
            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 text-nowrap" 
                    onclick="openSisaModalBertahap(${bahanId}, '${mat.nama_bahan || ''}', '${mat.spesifikasi || ''}', '${mat.satuan || ''}', ${stokKeluar})" 
                    title="Tersedia sisa: ${stokKeluar} ${mat.satuan || 'Pcs'}">
                <i class="fa fa-plus"></i> Sisa (${stokKeluar})
            </button>
            <input type="hidden" name="materials[${bahanId}][sisa_peralihan]" id="sisa_input_${bahanId}" value="0">
        `;
    }
    updateTotalHelperBertahap(bahanId);
}

function updateTotalHelperBertahap(bahanId) {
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

// Inisialisasi jika ada old input setelah error validasi
document.addEventListener('DOMContentLoaded', function() {
    checkSelection();
});
</script>
@endsection
