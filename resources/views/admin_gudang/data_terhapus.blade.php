@extends('layouts.kai')

@section('title', 'Data Terhapus')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-trash-restore"></i> Data Terhapus
            </h6>
            <span class="badge bg-secondary">{{ $totalTrashed }} data</span>
        </div>

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="alert alert-info">
                Data yang dihapus bisa dipulihkan maksimal <strong>{{ $retentionDays }} hari</strong>
                sejak tanggal penghapusan. Lewat dari itu, sistem menghapusnya secara permanen
                dan data tidak bisa dikembalikan lagi. Menu ini khusus pengelola sistem.
            </div>

            <form method="GET" action="{{ route('admin-gudang.trash.index') }}" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="jenis" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua jenis data</option>
                        @foreach($types as $key => $definition)
                            <option value="{{ $key }}" {{ $typeFilter === $key ? 'selected' : '' }}>
                                {{ $definition[1] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            <form method="POST" action="{{ route('admin-gudang.trash.bulk-force-delete') }}"
                  id="bulk-delete-form"
                  onsubmit="if (event.submitter && event.submitter.id !== 'bulk-delete-button') return true; var all = document.getElementById('select-all-flag').value === '1'; return confirm(all ? 'Hapus permanen SEMUA {{ $totalTrashed }} data terhapus{{ $typeFilter ? ' jenis ini' : '' }} di semua halaman? Data yang dihapus permanen tidak bisa dipulihkan lagi.' : 'Hapus permanen ' + document.querySelectorAll('.trash-checkbox:checked').length + ' data terpilih? Data yang dihapus permanen tidak bisa dipulihkan lagi.');">
                @csrf
                <input type="hidden" name="select_all" id="select-all-flag" value="0">
                <input type="hidden" name="jenis" value="{{ $typeFilter }}">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <button type="submit" class="btn btn-danger btn-sm" id="bulk-delete-button" disabled>
                        <i class="fas fa-trash"></i> Hapus Permanen Terpilih
                    </button>
                    <span class="text-muted" id="selected-count">Belum ada data dipilih</span>
                </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="table-light">
                        <tr class="text-center">
                            <th style="width: 40px;">
                                <input type="checkbox" class="form-check-input" id="check-all"
                                       title="Centang semua data terhapus di semua halaman">
                            </th>
                            <th>Jenis Data</th>
                            <th>Nama Data</th>
                            <th>Dihapus Oleh</th>
                            <th>Tanggal Dihapus</th>
                            <th>Sisa Waktu Restore</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr class="align-middle">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input trash-checkbox"
                                       name="selected[]" value="{{ $item->type }}:{{ $item->id }}">
                            </td>
                            <td>{{ $item->label }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->deleted_by_name }}</td>
                            <td class="text-center">
                                {{ $item->deleted_at?->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i:s') }}
                            </td>
                            <td class="text-center">
                                @if($item->expired)
                                    <span class="badge bg-danger">Lewat {{ $retentionDays }} hari</span>
                                @elseif($item->days_left <= 3)
                                    <span class="badge bg-warning text-dark">{{ $item->days_left }} hari lagi</span>
                                @else
                                    <span class="badge bg-success">{{ $item->days_left }} hari lagi</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin-gudang.trash.show', [$item->type, $item->id]) }}"
                                   class="btn btn-info btn-sm text-white mb-1">
                                    <i class="fas fa-eye"></i> Lihat Detail
                                </a>
                                @if(! $item->expired)
                                    <button type="submit" class="btn btn-success btn-sm"
                                            formaction="{{ route('admin-gudang.trash.restore', [$item->type, $item->id]) }}"
                                            onclick="return confirm('Pulihkan data ini? Data akan tampil lagi seperti sebelum dihapus.');">
                                        <i class="fas fa-undo"></i> Pulihkan
                                    </button>
                                @else
                                    <span class="text-muted">Tidak bisa dipulihkan</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data terhapus.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </form>

            <script>
                (function () {
                    var checkAll = document.getElementById('check-all');
                    var boxes = Array.prototype.slice.call(document.querySelectorAll('.trash-checkbox'));
                    var button = document.getElementById('bulk-delete-button');
                    var counter = document.getElementById('selected-count');
                    var selectAllFlag = document.getElementById('select-all-flag');
                    var totalTrashed = {{ $totalTrashed }};

                    function refresh() {
                        var checked = boxes.filter(function (box) { return box.checked; }).length;
                        var selectAll = selectAllFlag.value === '1';
                        button.disabled = checked === 0 && !selectAll;
                        counter.textContent = selectAll
                            ? 'Semua ' + totalTrashed + ' data terhapus dipilih (semua halaman)'
                            : (checked === 0 ? 'Belum ada data dipilih' : checked + ' data dipilih');
                        if (checkAll) {
                            checkAll.checked = selectAll;
                            checkAll.indeterminate = !selectAll && checked > 0 && checked < boxes.length;
                        }
                    }

                    if (checkAll) {
                        checkAll.addEventListener('change', function () {
                            // Centang semua berarti semua data terhapus di semua
                            // halaman langsung ikut terhapus permanen.
                            selectAllFlag.value = checkAll.checked ? '1' : '0';
                            boxes.forEach(function (box) { box.checked = checkAll.checked; });
                            refresh();
                        });
                    }
                    boxes.forEach(function (box) {
                        box.addEventListener('change', function () {
                            // Mengurangi satu centang membatalkan mode semua.
                            if (!box.checked) selectAllFlag.value = '0';
                            refresh();
                        });
                    });
                    refresh();
                })();
            </script>

            <div class="d-flex justify-content-center mt-3">
                {{ $items->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
