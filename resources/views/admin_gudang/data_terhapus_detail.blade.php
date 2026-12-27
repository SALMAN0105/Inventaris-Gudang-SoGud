@extends('layouts.kai')

@section('title', 'Detail Data Terhapus')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-eye"></i> Detail Data Terhapus
            </h6>
            <span class="badge bg-secondary">{{ $label }}</span>
        </div>

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <h5 class="mb-1">{{ $name }}</h5>
            <p class="text-muted mb-3">
                Jenis data: <strong>{{ $label }}</strong> &middot;
                Dihapus oleh <strong>{{ $deletedByName }}</strong> pada
                <strong>{{ $model->deleted_at?->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i:s') }}</strong>
                @if($expired)
                    &middot; <span class="badge bg-danger">Sudah lewat {{ $retentionDays }} hari, tidak bisa dipulihkan</span>
                @else
                    &middot; sisa waktu restore
                    <span class="badge {{ $daysLeft <= 3 ? 'bg-warning text-dark' : 'bg-success' }}">{{ $daysLeft }} hari lagi</span>
                    (batas {{ $expiresAt?->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }})
                @endif
            </p>

            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <tbody>
                        @foreach($fields as $field)
                        <tr>
                            <th class="table-light" style="width: 260px;">{{ $field['label'] }}</th>
                            <td>
                                @if($field['image'])
                                    <img src="{{ asset('storage/' . $field['image']) }}" alt="{{ $field['label'] }}"
                                         class="img-thumbnail" style="max-height: 160px;"
                                         onerror="this.outerHTML='{{ $field['value'] }}'">
                                @else
                                    {{ $field['value'] }}
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(!empty($items))
                <h6 class="mt-4 mb-2">
                    <i class="fas fa-list"></i> Isi Record Ini ({{ count($items) }} item)
                </h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                        <thead class="table-light">
                            <tr class="text-center">
                                <th>No</th>
                                <th>Nama Bahan</th>
                                <th>Jumlah</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $i => $item)
                            <tr class="align-middle">
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $item['name'] }}</td>
                                <td class="text-center">{{ $item['jumlah'] }} {{ $item['satuan'] }}</td>
                                <td class="text-center">
                                    {{ $item['tanggal'] ? \Illuminate\Support\Carbon::parse($item['tanggal'])->locale('id')->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="text-center">
                                    @if($item['trashed'])
                                        <span class="badge bg-danger">Ikut terhapus</span>
                                    @else
                                        <span class="badge bg-success">Masih aktif</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-muted">
                    Item yang ikut terhapus bersama record ini akan kembali juga saat record dipulihkan.
                </p>
            @endif

            <div class="d-flex gap-2 mt-4">
                <a href="{{ route('admin-gudang.trash.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Data Terhapus
                </a>
                @if(! $expired)
                    <form action="{{ route('admin-gudang.trash.restore', [$type, $model->getKey()]) }}"
                          method="POST"
                          onsubmit="return confirm('Pulihkan data ini? Data akan tampil lagi seperti sebelum dihapus.');">
                        @csrf
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-undo"></i> Pulihkan Data Ini
                        </button>
                    </form>
                @endif
                <form action="{{ route('admin-gudang.trash.force-delete', [$type, $model->getKey()]) }}"
                      method="POST"
                      onsubmit="return confirm('Hapus permanen data ini? Data tidak bisa dipulihkan lagi.');">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Hapus Permanen
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
