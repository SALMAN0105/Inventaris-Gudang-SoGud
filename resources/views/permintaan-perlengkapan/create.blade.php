@extends('layouts.kai')

@section('title', 'Permintaan Perlengkapan Baru')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            <h3 class="fw-bold">Form Permintaan Perlengkapan Baru</h3>
            <ul class="breadcrumbs">
                <li class="nav-home">
                    <a href="{{ route('pegawai.dashboard') }}">
                        <i class="icon-home"></i>
                    </a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="{{ route('permintaan-perlengkapan.index') }}">Permintaan Perlengkapan</a>
                </li>
                <li class="separator">
                    <i class="icon-arrow-right"></i>
                </li>
                <li class="nav-item">
                    <a href="{{ route('permintaan-perlengkapan.create') }}">Buat Baru</a>
                </li>
            </ul>
        </div>
    </div>
 </div>

 <div class="row">
   <div class="col-md-12">
     <div class="card">
       <div class="card-header d-flex align-items-center">
         <h4 class="card-title mb-0">Form Permintaan</h4>
         <a href="{{ route('permintaan-perlengkapan.index') }}" class="btn btn-secondary btn-sm ms-auto">
           <i class="fa fa-arrow-left"></i> Kembali
         </a>
       </div>
       <div class="card-body">
         @if ($errors->any())
           <div class="alert alert-danger">
             <ul class="mb-0">
               @foreach ($errors->all() as $error)
                 <li>{{ $error }}</li>
               @endforeach
             </ul>
           </div>
         @endif

         <form action="{{ route('permintaan-perlengkapan.store') }}" method="POST" enctype="multipart/form-data" id="formPermintaanPerlengkapan">
           @csrf

           <!-- Dropdown Kejuruan, Program, Paket TELAH DIHAPUS -->

           <!-- Table Daftar Perlengkapan -->
           <div class="mb-3">
             <label class="form-label fw-bold">Daftar Perlengkapan</label>
             <div class="table-responsive">
               <table class="table table-bordered table-hover">
                 <thead class="bg-light">
                   <tr>
                     <th style="width:5%; text-align: center;">Pilih</th>
                     <th>Nama Perlengkapan</th>
                     <th>Spesifikasi</th>
                     <th>Satuan</th>
                     <th>Stok Tersedia</th>
                     <th style="width:15%;">Jumlah Diminta</th>
                   </tr>
                 </thead>
                 <tbody id="perlengkapan-list">
    <!-- Looping langsung dari database berdasarkan data user -->
    @forelse($perlengkapans as $p)
        <tr>
            <td class="text-center">
                <!-- PERUBAHAN: sisa_stok diganti menjadi jumlah -->
                <input type="checkbox" class="form-check-input perlengkapan-check" value="{{ $p->id }}" onchange="toggleInput({{ $p->id }}, {{ $p->jumlah ?? 0 }})">
                <input type="hidden" name="perlengkapan[{{ $p->id }}][perlengkapan_pelatihan_id]" value="{{ $p->id }}" disabled id="hidden_id_{{ $p->id }}">
            </td>
            <td>{{ $p->nama_perlengkapan }}</td>
            <td>{{ $p->spesifikasi ?? $p->deskripsi ?? '-' }}</td>
            <td>{{ $p->satuan ?? '-' }}</td>
            
            <td>
                <!-- PERUBAHAN: sisa_stok diganti menjadi jumlah -->
                <span class="badge bg-info">{{ $p->jumlah ?? 0 }}</span>
            </td>
            
            <td>
                <!-- PERUBAHAN: sisa_stok diganti menjadi jumlah pada atribut max -->
                <input type="number" class="form-control" id="qty_{{ $p->id }}" name="perlengkapan[{{ $p->id }}][jumlah]" min="1" max="{{ $p->jumlah ?? 0 }}" value="0" disabled>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted">Tidak ada data perlengkapan yang tersedia.</td></tr>
    @endforelse
</tbody>
               </table>
             </div>
           </div>

           <div class="row">
             <div class="col-md-6">
               <div class="form-group">
                 <label for="tanggal_keluar">Tanggal Permintaan <span class="text-danger">*</span></label>
                 <input type="date" class="form-control" id="tanggal_keluar" name="tanggal_keluar" value="{{ old('tanggal_keluar', date('Y-m-d')) }}" required>
               </div>
             </div>
             <div class="col-md-6">
               <div class="form-group">
                 <label for="instruktur">Instruktur <span class="text-danger">*</span></label>
                 <input type="text" class="form-control" id="instruktur" name="instruktur" value="{{ old('instruktur', auth()->user()->name ?? '') }}" required>
               </div>
             </div>
           </div>

           <div class="mt-4 form-group">
             <button type="submit" class="btn btn-primary">
               <i class="fa fa-paper-plane me-1"></i> Ajukan Permintaan
             </button>
           </div>
         </form>
       </div>
     </div>
   </div>
 </div>

 <script>
    // Script JS telah disederhanakan karena tidak perlu load AJAX lagi
    function toggleInput(id, maxStock) {
        const checkbox = document.querySelector(`.perlengkapan-check[value="${id}"]`);
        const qtyInput = document.getElementById(`qty_${id}`);
        const hiddenId = document.getElementById(`hidden_id_${id}`);
        
        if (checkbox.checked) {
            if(maxStock <= 0) {
                alert('Stok bahan ini kosong!');
                checkbox.checked = false;
                return;
            }
            qtyInput.disabled = false;
            hiddenId.disabled = false; // Aktifkan hidden ID agar terkirim ke form array
            qtyInput.value = 1;
            qtyInput.focus();
            
            // Validasi Max Stok
            qtyInput.oninput = function() {
                if (parseInt(this.value) > maxStock) {
                    this.value = maxStock;
                    alert(`Jumlah tidak boleh lebih dari stok tersedia (${maxStock})`);
                }
                if (parseInt(this.value) < 1) {
                    this.value = 1;
                }
            };
        } else {
            qtyInput.disabled = true;
            hiddenId.disabled = true; // Matikan hidden ID agar tidak terkirim
            qtyInput.value = 0;
            qtyInput.oninput = null; // Hapus event listener sebelumnya
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Validasi Form Sebelum Submit (Minimal pilih 1 barang)
        document.getElementById('formPermintaanPerlengkapan').addEventListener('submit', function(e) {
            const checked = document.querySelectorAll('.perlengkapan-check:checked');
            let valid = false;
            
            checked.forEach(chk => {
                const qtyInput = document.getElementById(`qty_${chk.value}`);
                if (qtyInput && parseInt(qtyInput.value) > 0) valid = true;
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Silakan centang minimal satu perlengkapan dan pastikan jumlahnya diisi!');
                return false;
            }
        });
    });
 </script>
@endsection