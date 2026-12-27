@extends('layouts.kai')

@section('title', 'Log Aktivitas')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-history"></i> Log Aktivitas Sistem
            </h6>

            @if($canClear ?? false)
            <form action="{{ route('activity.logs.clear') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus semua log? Tindakan ini tidak bisa dibatalkan.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i> Hapus Semua Log
                </button>
            </form>
            @endif
        </div>

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="jenis" class="form-select">
                        <option value="semua" {{ ($filter ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua aktivitas</option>
                        <option value="tambah" {{ ($filter ?? '') === 'tambah' ? 'selected' : '' }}>Menambah data</option>
                        <option value="hapus" {{ ($filter ?? '') === 'hapus' ? 'selected' : '' }}>Menghapus data</option>
                        <option value="update" {{ ($filter ?? '') === 'update' ? 'selected' : '' }}>Mengupdate data</option>
                        <option value="pulih" {{ ($filter ?? '') === 'pulih' ? 'selected' : '' }}>Memulihkan data</option>
                        <option value="masuk" {{ ($filter ?? '') === 'masuk' ? 'selected' : '' }}>Masuk / keluar sistem</option>
                        <option value="akses" {{ ($filter ?? '') === 'akses' ? 'selected' : '' }}>Mengakses halaman</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <input type="text" name="cari" value="{{ $search ?? '' }}" class="form-control"
                           placeholder="Cari nama akun, aktivitas, atau IP address...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>

            <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                <thead class="table-light">
                    <tr class="text-center">
                        <th>Tanggal &amp; Jam</th>
                        <th>Nama Akun</th>
                        <th>Aktivitas</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                        $activityText = \App\Support\ActivityDescription::humanize($log->activity);
                        $activityLower = strtolower($activityText);
                        if (str_contains($activityLower, 'menghapus') || str_starts_with($activityLower, 'delete ke')) {
                            $badgeClass = 'bg-danger text-white';
                        } elseif (str_contains($activityLower, 'memulihkan')) {
                            $badgeClass = 'bg-success text-white';
                        } elseif ((str_contains($activityLower, 'mengupdate') || str_contains($activityLower, 'mengubah') || str_contains($activityLower, 'memverifikasi')) || str_contains($activityLower, 'mengedit') || str_contains($activityLower, 'mengusulkan')) {
                            $badgeClass = 'bg-warning text-dark';
                        } elseif ((str_contains($activityLower, 'menambah') || str_contains($activityLower, 'mengimpor') || str_contains($activityLower, 'mengajukan')) || str_contains($activityLower, 'menyetujui') || str_starts_with($activityLower, 'post ke')) {
                            $badgeClass = 'bg-success text-white';
                        } elseif ((str_contains($activityLower, 'mengakses') || str_contains($activityLower, 'membuka halaman') || str_contains($activityLower, 'memuat data')) || str_starts_with($activityLower, 'get ke')) {
                            $badgeClass = 'bg-info text-white';
                        } else {
                            $badgeClass = 'bg-primary text-white';
                        }
                    @endphp

                    <tr class="align-middle">
                        <td class="text-center">{{ \Carbon\Carbon::parse($log->created_at)->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i:s') }}</td>
                        <td>
                            {{ $log->user_name ?? 'Akun terhapus' }}
                            @if(!empty($log->user_role))
                                <br><small class="text-muted">{{ $log->user_role }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">
                                {{ $activityText }}
                            </span>
                        </td>
                        <td class="text-center"><code>{{ $log->ip_address }}</code></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center">Belum ada aktivitas yang terekam.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
