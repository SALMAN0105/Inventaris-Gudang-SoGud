@extends('layouts.kai')

@section('title', 'Permintaan Persediaan Baru')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-md-12">
            
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h4 class="card-title mb-0">Form Permintaan Persediaan Baru</h4>
                <a href="{{ route('permintaan-persediaan.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('permintaan-persediaan.store') }}" method="POST" enctype="multipart/form-data" id="formPermintaanPersediaan">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Daftar Barang Persediaan</label>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:5%;">Pilih</th>
                                        <th>Nama Barang</th>
                                        <th>Spesifikasi</th>
                                        <th>Sisa Stok</th>
                                        <th>Satuan</th>
                                        <th style="width:15%;">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($barangs as $b)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input barang-check" value="{{ $b->id }}" onchange="toggleQty({{ $b->id }})">
                                            <input type="hidden" name="items[{{ $b->id }}][barang_id]" value="{{ $b->id }}">
                                        </td>
                                        <td>{{ $b->nama_barang }}</td>
                                        <td>{{ $b->spesifikasi ?? '-' }}</td>
                                        <td>{{ $b->current_stock ?? 0 }}</td>
                                        <td>{{ $b->satuan ?? '-' }}</td>
                                        <td>
                                            <input type="number" class="form-control" id="qty_{{ $b->id }}" name="items[{{ $b->id }}][jumlah]" min="1" value="0" disabled>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="6" class="text-center">Tidak ada data persediaan</td></tr>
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


                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-paper-plane"></i> Ajukan Permintaan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleQty(id) {
  const chk = document.querySelector('.barang-check[value="'+id+'"]');
  const qty = document.getElementById('qty_'+id);
  if (chk.checked) {
    qty.disabled = false;
    qty.value = 1;
  } else {
    qty.disabled = true;
    qty.value = 0;
  }
}

document.getElementById('formPermintaanPersediaan').addEventListener('submit', function(e) {
  const checked = document.querySelectorAll('.barang-check:checked');
  let valid = false;
  checked.forEach(chk => {
    const id = chk.value;
    const qty = document.getElementById('qty_'+id);
    if (qty && parseInt(qty.value) > 0) valid = true;
  });
  if (!valid) {
    e.preventDefault();
    alert('Silakan pilih minimal satu barang dengan jumlah yang valid.');
  }
});
</script>
@endsection
