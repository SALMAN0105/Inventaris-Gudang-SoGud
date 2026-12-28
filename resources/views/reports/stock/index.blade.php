@extends('layouts.kai')

@section('content')
<!-- Tambahkan Font Awesome untuk Ikon Modern -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- Modern Stats Styling --- */
    :root {
        --primary: #6366f1;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --info: #0ea5e9;
        --card-bg: #ffffff;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
    }

    .card-modern {
        background: var(--card-bg);
        border: none;
        border-radius: 16px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        transition: all 0.3s ease;
        height: 100%;
        border: 1px solid #f1f5f9;
    }

    .card-modern:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.06);
    }

    .stats-content {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 20px;
    }

    .icon-box {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
        color: white;
    }

    /* Varian Warna Ikon */
    .icon-box.orange { background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); box-shadow: 0 6px 12px rgba(245, 158, 11, 0.2); }
    .icon-box.blue { background: linear-gradient(135deg, #38bdf8 0%, #0ea5e9 100%); box-shadow: 0 6px 12px rgba(14, 165, 233, 0.2); }
    .icon-box.green { background: linear-gradient(135deg, #34d399 0%, #10b981 100%); box-shadow: 0 6px 12px rgba(16, 185, 129, 0.2); }

    .stats-label {
        color: var(--text-secondary);
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 2px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stats-value {
        font-size: 1.6rem;
        font-weight: 700;
        margin: 0;
    }
    
    .text-primary { color: #0ea5e9 !important; }
    .text-warning { color: #f59e0b !important; }
    .text-success { color: #10b981 !important; }

    /* Penyesuaian Lain */
    .page-inner { padding: 25px; }
    .breadcrumb-item i { font-size: 12px; }
</style>

<div class="page-inner">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <h4 class="page-title mb-0">Laporan Stok Inventaris</h4>
        <!-- Tombol Export Excel -->
        <button type="button" onclick="exportExcel()" class="btn btn-success btn-sm fw-bold">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </button>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="{{ route('reports.stock.index') ?? '#' }}" class="mb-4" id="filterForm">
        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-body">
                <input type="hidden" name="active_tab" id="active_tab" value="{{ $activeTab }}">
                
                <div id="filter-kelompok-bahan">
                   <div class="row">
                        <!-- Filter Kejuruan -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="fw-bold mb-1">Filter Kejuruan</label>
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
                        <!-- Filter Program -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="fw-bold mb-1">Filter Program Pelatihan</label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" onchange="document.getElementById('paket_id').value=''; this.form.submit()">
                                    <option value="">-- Semua Program --</option>
                                    @foreach($programList as $program)
                                        <option value="{{ $program->id }}" {{ request('program_pelatihan_id') == $program->id ? 'selected' : '' }}>
                                            {{ $program->nama_program }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <!-- Filter Paket -->
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="fw-bold mb-1">Filter Paket</label>
                                <select class="form-control" id="paket_id" name="paket_id" onchange="this.form.submit()">
                                    <option value="">-- Semua Paket --</option>
                                    @foreach($paketList as $paket)
                                        <option value="{{ $paket->id }}" {{ request('paket_id') == $paket->id ? 'selected' : '' }}>
                                            {{ $paket->nama_paket ?? $paket->nama ?? 'Paket '.$paket->id }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- STATS CARDS ROW WITH ICONS (3 KARTU DYNAMIC) -->
    <div class="row g-4 mb-4">
        <!-- 1. Total Masuk -->
        <div class="col-sm-12 col-md-4">
            <div class="card-modern">
                <div class="stats-content">
                    <div class="icon-box blue">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div>
                        <p class="stats-label" id="label-masuk">Total Masuk</p>
                        <h4 class="stats-value text-primary" id="stat-masuk">
                            {{ number_format($tabStats[$activeTab]['masuk'] ?? 0, 0, ',', '.') }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Total Keluar -->
        <div class="col-sm-12 col-md-4">
            <div class="card-modern">
                <div class="stats-content">
                    <div class="icon-box orange">
                        <i class="fas fa-truck-loading"></i>
                    </div>
                    <div>
                        <p class="stats-label" id="label-keluar">Total Keluar</p>
                        <h4 class="stats-value text-warning" id="stat-keluar">
                            {{ number_format($tabStats[$activeTab]['keluar'] ?? 0, 0, ',', '.') }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Sisa Stok (Kuantitas) -->
        <div class="col-sm-12 col-md-4">
            <div class="card-modern">
                <div class="stats-content">
                    <div class="icon-box green">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <p class="stats-label" id="label-sisa">Sisa Kuantitas</p>
                        <h4 class="stats-value text-success" id="stat-sisa">
                            {{ number_format($tabStats[$activeTab]['sisa'] ?? 0, 0, ',', '.') }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AREA TABEL INVENTARIS -->
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom py-3">
                    <h4 class="card-title mb-0 fw-bold"><i class="fas fa-list me-2"></i>Daftar Inventaris</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- SISI KIRI: MENU TAB -->
                        <div class="col-md-3">
                            <div class="nav flex-column nav-pills nav-secondary" id="tab-inventaris" role="tablist">
                                <a class="nav-link {{ $activeTab === 'barang' ? 'active' : '' }}" id="v-pills-barang-tab" data-bs-toggle="pill" href="#barangTab" role="tab">
                                    <i class="fas fa-box me-2"></i> Barang ({{ $barangTotal }})
                                </a>
                                <a class="nav-link {{ $activeTab === 'bahan' ? 'active' : '' }}" id="v-pills-bahan-tab" data-bs-toggle="pill" href="#bahanTab" role="tab">
                                    <i class="fas fa-vials me-2"></i> Bahan ({{ $bahanTotal }})
                                </a>
                                <a class="nav-link {{ $activeTab === 'perlengkapan' ? 'active' : '' }}" id="v-pills-perlengkapan-tab" data-bs-toggle="pill" href="#perlengkapanTab" role="tab">
                                    <i class="fas fa-tools me-2"></i> Perlengkapan ({{ $perlengkapanTotal }})
                                </a>
                                <a class="nav-link {{ $activeTab === 'persediaan' ? 'active' : '' }}" id="v-pills-persediaan-tab" data-bs-toggle="pill" href="#persediaanTab" role="tab">
                                    <i class="fas fa-warehouse me-2"></i> Persediaan ({{ $persediaanTotal }})
                                </a>
                            </div>
                        </div>

                        <!-- SISI KANAN: ISI TAB (TABEL) -->
                        <div class="col-md-9">
                            <div class="tab-content border p-3 rounded bg-light" id="v-pills-tabContent">
                                
                                <!-- 1. TAB BARANG -->
                                <div class="tab-pane fade {{ $activeTab === 'barang' ? 'show active' : '' }}" id="barangTab" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover bg-white">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Barang</th>
                                                    <th>Kode</th>
                                                    <th>Masuk</th>
                                                    <th>Keluar</th>
                                                    <th class="fw-bold">Sisa</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($barangData as $itemData)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $itemData['item']->nama_barang }}</td>
                                                    <td><code class="text-primary">{{ $itemData['item']->kode_barang }}</code></td>
                                                    <td>{{ $itemData['incoming'] }}</td>
                                                    <td>{{ $itemData['outgoing'] }}</td>
                                                    <td class="fw-bold">{{ $itemData['remaining'] }}</td>
                                                </tr>
                                                @empty
                                                <tr><td colspan="6" class="text-center p-4">Data kosong</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                        <div class="mt-3">{{ $barangPaginator->links() }}</div>
                                    </div>
                                </div>

                                <!-- 2. TAB BAHAN -->
                                <div class="tab-pane fade {{ $activeTab === 'bahan' ? 'show active' : '' }}" id="bahanTab" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover bg-white">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Bahan</th>
                                                    <th>Kode</th>
                                                    <th>Masuk</th>
                                                    <th>Keluar</th>
                                                    <th class="fw-bold">Sisa</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($bahanData as $itemData)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $itemData['item']->nama_bahan ?? $itemData['item']->nama_barang ?? '-' }}</td>
                                                    <td><code class="text-primary">{{ $itemData['item']->kode_bahan ?? $itemData['item']->kode_barang ?? '-' }}</code></td>
                                                    <td>{{ $itemData['incoming'] }}</td>
                                                    <td>{{ $itemData['outgoing'] }}</td>
                                                    <td class="fw-bold">{{ $itemData['remaining'] }}</td>
                                                </tr>
                                                @empty
                                                <tr><td colspan="6" class="text-center p-4">Data kosong</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                        <div class="mt-3">{{ $bahanPaginator->links() }}</div>
                                    </div>
                                </div>

                                <!-- 3. TAB PERLENGKAPAN -->
                                <div class="tab-pane fade {{ $activeTab === 'perlengkapan' ? 'show active' : '' }}" id="perlengkapanTab" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover bg-white">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Perlengkapan</th>
                                                    <th>Kode</th>
                                                    <th>Masuk</th>
                                                    <th>Keluar</th>
                                                    <th class="fw-bold">Sisa</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($perlengkapanData as $itemData)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $itemData['item']->nama_perlengkapan ?? $itemData['item']->nama_barang ?? '-' }}</td>
                                                    <td><code class="text-primary">{{ $itemData['item']->kode_perlengkapan ?? $itemData['item']->kode_barang ?? '-' }}</code></td>
                                                    <td>{{ $itemData['incoming'] }}</td>
                                                    <td>{{ $itemData['outgoing'] }}</td>
                                                    <td class="fw-bold">{{ $itemData['remaining'] }}</td>
                                                </tr>
                                                @empty
                                                <tr><td colspan="6" class="text-center p-4">Data kosong</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                        <div class="mt-3">{{ $perlengkapanPaginator->links() }}</div>
                                    </div>
                                </div>

                                <!-- 4. TAB PERSEDIAAN -->
                                <div class="tab-pane fade {{ $activeTab === 'persediaan' ? 'show active' : '' }}" id="persediaanTab" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover bg-white">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Persediaan</th>
                                                    <th>Kategori</th>
                                                    <th>Masuk</th>
                                                    <th>Keluar</th>
                                                    <th class="fw-bold">Sisa</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($persediaanData as $itemData)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $itemData['item']->nama_barang ?? '-' }}</td>
                                                    <td><span class="badge bg-secondary">{{ $itemData['item']->kategori ?? '-' }}</span></td>
                                                    <td>{{ $itemData['incoming'] }}</td>
                                                    <td>{{ $itemData['outgoing'] }}</td>
                                                    <td class="fw-bold">{{ $itemData['remaining'] }}</td>
                                                </tr>
                                                @empty
                                                <tr><td colspan="6" class="text-center p-4">Data kosong</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                        <div class="mt-3">{{ $persediaanPaginator->links() }}</div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Mengambil data statistik dari Controller
const tabStatsData = @json($tabStats);

function formatRibuan(angka) {
    return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

document.addEventListener('DOMContentLoaded', function() {
    const tabLinks = document.querySelectorAll('a[data-bs-toggle="pill"]');
    const activeTabInput = document.getElementById('active_tab');

    // Element untuk Update Angka Stat
    const statMasuk = document.getElementById('stat-masuk');
    const statKeluar = document.getElementById('stat-keluar');
    const statSisa = document.getElementById('stat-sisa');

    tabLinks.forEach(link => {
        link.addEventListener('shown.bs.tab', function (event) {
            let targetId = event.target.getAttribute('href');
            if(targetId) {
                // Ambil ID dari href, contoh: "#bahanTab" diubah menjadi "bahan"
                let tabName = targetId.replace('#', '').replace('Tab', '');
                activeTabInput.value = tabName;

                // Update Angka di 3 Kotak Statistik secara Live (Real-Time)
                if(tabStatsData[tabName]) {
                    statMasuk.innerText = formatRibuan(tabStatsData[tabName].masuk);
                    statKeluar.innerText = formatRibuan(tabStatsData[tabName].keluar);
                    statSisa.innerText = formatRibuan(tabStatsData[tabName].sisa);
                }
            }
        });
    });
});

// FUNGSI UNTUK EXPORT EXCEL
function exportExcel() {
    let tab = document.getElementById('active_tab').value;
    let kejuruan = document.getElementById('kejuruan_id') ? document.getElementById('kejuruan_id').value : '';
    let program = document.getElementById('program_pelatihan_id') ? document.getElementById('program_pelatihan_id').value : '';
    let paket = document.getElementById('paket_id') ? document.getElementById('paket_id').value : '';
    
    // Buka URL untuk Download Excel
    let url = "{{ route('reports.stock.export') }}?active_tab=" + tab + "&kejuruan_id=" + kejuruan + "&program_pelatihan_id=" + program + "&paket_id=" + paket;
    window.location.href = url;
}
</script>
@endsection