@extends('layouts.kai')

@section('title', 'Dashboard Overview')

@section('content')
<!-- Tambahkan Font Awesome untuk Ikon -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- Modern Dashboard Styling --- */
    :root {
        --primary: #6366f1;
        --primary-dark: #4f46e5;
        --secondary: #64748b;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --info: #0ea5e9;
        --purple: #8b5cf6;
        --card-bg: #ffffff;
        --body-bg: #f8fafc;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
    }

    body {
        background-color: var(--body-bg);
        font-family: 'Public Sans', sans-serif;
    }

    .container {
        padding: 24px 24px 40px 24px;
        max-width: 1400px;
    }

    /* Page Header */
    .page-header {
        margin-top: 10px;
        margin-bottom: 25px;
    }

    .page-title {
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .page-title i {
        color: var(--primary);
        font-size: 1.5rem;
    }

    /* Stats Cards */
    .card-modern {
        background: var(--card-bg);
        border: none;
        border-radius: 16px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        height: 100%;
        position: relative;
        overflow: hidden;
    }

    .stats-card {
        padding: 24px;
        background: #ffffff;
        border: 1px solid #f1f5f9;
    }

    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
    }

    .stats-content {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    /* Icon Box Styles */
    .icon-box {
        width: 60px;
        height: 60px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem; /* Ukuran ikon */
        flex-shrink: 0;
        transition: all 0.3s ease;
    }

    .stats-card:hover .icon-box {
        transform: scale(1.1);
    }

    /* Color Variants */
    .icon-box.purple { 
        background: linear-gradient(135deg, #818cf8 0%, #6366f1 100%); 
        color: white;
        box-shadow: 0 8px 16px rgba(99, 102, 241, 0.2);
    }
    .icon-box.blue { 
        background: linear-gradient(135deg, #38bdf8 0%, #0ea5e9 100%); 
        color: white;
        box-shadow: 0 8px 16px rgba(14, 165, 233, 0.2);
    }
    .icon-box.green { 
        background: linear-gradient(135deg, #34d399 0%, #10b981 100%); 
        color: white;
        box-shadow: 0 8px 16px rgba(16, 185, 129, 0.2);
    }
    .icon-box.red { 
        background: linear-gradient(135deg, #f87171 0%, #ef4444 100%); 
        color: white;
        box-shadow: 0 8px 16px rgba(239, 68, 68, 0.2);
    }

    /* Stats Typography */
    .stats-label {
        color: var(--text-secondary);
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .stats-value {
        color: var(--text-primary);
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0;
    }

    /* Layout Helpers */
    .section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .chart-container {
        position: relative;
        height: 320px;
        width: 100%;
    }

    .table-responsive-scroll {
        max-height: 400px;
        overflow-y: auto;
    }

    /* Kejuruan Item Styling */
    .kejuruan-item {
        display: flex;
        justify-content: space-between;
        padding: 15px;
        border-bottom: 1px solid #f1f5f9;
    }

    .kejuruan-stok {
        background: var(--primary);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }
    
    .table-modern td, .table-modern th {
        padding: 12px 15px;
    }

    .badge-pill {
        padding: 5px 12px;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .badge-pill.success { background: #dcfce7; color: #166534; }
    .badge-pill.danger { background: #fee2e2; color: #991b1b; }

</style>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">
            <i class="fas fa-th-large"></i>
            Dashboard Overview
        </h1>
    </div>

    <!-- STATS CARDS ROW -->
    <div class="row g-4 mb-4">
        <!-- 1. Total Kejuruan -->
        <div class="col-sm-6 col-md-3">
            <div class="card-modern stats-card">
                <div class="stats-content">
                    <div class="icon-box purple">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div>
                        <p class="stats-label">Total Kejuruan</p>
                        <h4 class="stats-value">{{ $totalKejuruan }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Total Bahan -->
        <div class="col-sm-6 col-md-3">
            <div class="card-modern stats-card">
                <div class="stats-content">
                    <div class="icon-box blue">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <p class="stats-label">Total Bahan</p>
                        <h4 class="stats-value">{{ $totalBahan }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Bahan Masuk -->
        <div class="col-sm-6 col-md-3">
            <div class="card-modern stats-card">
                <div class="stats-content">
                    <div class="icon-box green">
                        <i class="fas fa-arrow-down-long"></i>
                    </div>
                    <div>
                        <p class="stats-label">Bahan Masuk</p>
                        <h4 class="stats-value">{{ number_format($totalBahanMasuk) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Bahan Keluar -->
        <div class="col-sm-6 col-md-3">
            <div class="card-modern stats-card">
                <div class="stats-content">
                    <div class="icon-box red">
                        <i class="fas fa-arrow-up-long"></i>
                    </div>
                    <div>
                        <p class="stats-label">Bahan Keluar</p>
                        <h4 class="stats-value">{{ number_format($totalBahanKeluar) }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(!empty($peringatanStok))
    <!-- PANEL PERINGATAN STOK (Admin Gudang) -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card-modern">
                <div class="card-body p-4">
                    <h5 class="section-title">
                        <i class="fas fa-exclamation-triangle"></i>
                        Peringatan Stok
                        <a href="{{ route('admin-gudang.peringatan-stok.index') }}" class="btn btn-sm btn-primary float-end">Lihat Semua</a>
                    </h5>
                    <p>
                        <span class="badge bg-danger">Minus: {{ $peringatanStok['ringkasan']['minus'] }}</span>
                        <span class="badge bg-warning text-dark">Habis: {{ $peringatanStok['ringkasan']['habis'] }}</span>
                    </p>
                    @if($peringatanStok['teratas']->isEmpty())
                        <p class="mb-0">Tidak ada stok habis atau minus. Aman.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead><tr><th>Jenis</th><th>Nama</th><th>Kejuruan / Program / Paket</th><th class="text-end">Sisa</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach($peringatanStok['teratas'] as $item)
                                    <tr>
                                        <td>{{ ucfirst($item['jenis']) }}</td>
                                        <td>{{ $item['nama'] }}</td>
                                        <td>{{ $item['konteks'] ?? '-' }}</td>
                                        <td class="text-end">{{ $item['stok'] }} {{ $item['satuan'] ?? '' }}</td>
                                        <td>{{ ucfirst($item['status']) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- CHART & TABLE ROW -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card-modern">
                <div class="card-body p-4">
                    <h5 class="section-title">
                            <i class="fas fa-chart-bar"></i>
                        Statistik Transaksi Bulan Ini
                    </h5>
                    <div class="chart-container">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-modern">
                <div class="card-body p-0">
                    <div class="p-4">
                        <h5 class="section-title mb-0">
                            <i class="fas fa-warehouse"></i>
                            Stok Kejuruan
                        </h5>
                    </div>
                    <div class="table-responsive-scroll">
                        <table class="table w-100">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Nama Kejuruan</th>
                                    <th class="text-end pe-4">Sisa Stok</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stokPerKejuruan as $kejuruan)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $kejuruan->nama_kejuruan }}</div>
                                        <small class="text-muted">In: {{ $kejuruan->total_masuk }} | Out: {{ $kejuruan->total_keluar }}</small>
                                    </td>
                                    <td class="text-end pe-4">
                                        <span class="kejuruan-stok">{{ number_format($kejuruan->stok_tersedia) }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="2" class="text-center p-4">Data tidak tersedia</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RECENT TRANSACTIONS -->
    <div class="row">
        <div class="col-12">
            <div class="card-modern">
                <div class="card-body p-4">
                    <h5 class="section-title">
                        <i class="fas fa-history"></i>
                        Transaksi Terbaru
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Item Bahan</th>
                                    <th>Kejuruan</th>
                                    <th class="text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transaksiTerbaru as $transaksi)
                                <tr>
                                    <td>
                                        @if($transaksi['jenis'] == 'Masuk')
                                            <span class="badge-pill success"><i class="fas fa-arrow-down me-1"></i> Masuk</span>
                                        @else
                                            <span class="badge-pill danger"><i class="fas fa-arrow-up me-1"></i> Keluar</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($transaksi['tanggal'])->format('d M Y') }}</td>
                                    <td class="fw-bold">{{ $transaksi['bahan'] }}</td>
                                    <td>{{ $transaksi['kejuruan'] }}</td>
                                    <td class="text-end fw-bold">{{ number_format($transaksi['jumlah']) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center p-4">Belum ada transaksi</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    var ctx = document.getElementById('barChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Bahan Masuk', 'Bahan Keluar'],
            datasets: [{
                label: 'Jumlah Transaksi', 
                data: [{{ $bahanMasukBulanIni }}, {{ $bahanKeluarBulanIni }}],
                backgroundColor: ['#10b981', '#ef4444'],
                borderRadius: 8,
                barThickness: 60
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: true } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endsection