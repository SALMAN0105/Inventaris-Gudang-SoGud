@extends('layouts.kai')

@section('title', 'Log Aktivitas')

@section('content')
<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Log Aktivitas Sistem (Auto-Record)</h6>
            
            <form action="{{ route('activity.logs.clear') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus semua log? Tindakan ini tidak bisa dibatalkan.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i> Hapus Semua Log
                </button>
            </form>
        </div>
        
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="table-responsive">
            <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                <thead class="table-light">
                    <tr class="text-center">
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aktivitas</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    {{-- LOGIKA WARNA BADGE DITARUH DI SINI --}}
                    @php
                        $activityLower = strtolower($log->activity);
                        // Tentukan warna berdasarkan kata kunci
                        if (str_contains($activityLower, 'menghapus')) {
                            $badgeClass = 'bg-danger text-white';
                        } elseif (str_contains($activityLower, 'mengupdate') || str_contains($activityLower, 'mengusulkan')) {
                            $badgeClass = 'bg-warning text-dark';
                        } elseif (str_contains($activityLower, 'menambah') || str_contains($activityLower, 'menyetujui')) {
                            $badgeClass = 'bg-success text-white';
                        } elseif (str_contains($activityLower, 'mengakses')) {
                            $badgeClass = 'bg-info text-white';
                        } else {
                            $badgeClass = 'bg-primary text-white';
                        }
                    @endphp

                    <tr class="text-center align-middle">
                        <td>{{ \Carbon\Carbon::parse($log->created_at)->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i:s') }}</td>
                        <td>{{ $log->user_name ?? 'Guest' }}</td>
                        <td>
                            <span class="badge {{ $badgeClass }}">
                                {{ $log->activity }}
                            </span>
                        </td>
                        <td><code>{{ $log->ip_address }}</code></td>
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