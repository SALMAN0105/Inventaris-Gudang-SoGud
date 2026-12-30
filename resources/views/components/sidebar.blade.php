<div class="sidebar" data-background-color="white">
  <div class="sidebar-logo">
    <!-- Logo Header -->
    <div class="logo-header" data-background-color="white">
      <a href="#" class="logo">
        <img src="{{ asset('template') }}/assets/img/kaiadmin/logo_dark.svg" alt="navbar brand" class="navbar-brand" height="20" />
      </a>
      <div class="nav-toggle">
        <button class="btn btn-toggle toggle-sidebar"><i class="gg-menu-right"></i></button>
        <button class="btn btn-toggle sidenav-toggler"><i class="gg-menu-left"></i></button>
      </div>
      <button class="topbar-toggler more"><i class="gg-more-vertical-alt"></i></button>
    </div>
  </div>

  <div class="sidebar-wrapper scrollbar scrollbar-inner">
    <div class="sidebar-content">
      <ul class="nav nav-secondary">
   
        {{-- ========================================================= --}}
        {{-- DASHBOARD (Semua Role Bisa Akses)                          --}}
        {{-- ========================================================= --}}
        <li class="nav-item {{ request()->routeIs('home') || request()->routeIs('pegawai.dashboard') ? 'active' : '' }}">
            <a href="{{ (auth()->user()->isInstruktur() || auth()->user()->role == 'pegawai_biasa') ? route('pegawai.dashboard') : route('home') }}">
                <i class="fas fa-home"></i>
                <p>Dashboard</p>
            </a>
        </li>
        
        {{-- ========================================================= --}}
        {{-- MENU ADMIN SAJA (Disembunyikan dari Super Admin)         --}}
        {{-- ========================================================= --}}
        @if(auth()->user()->role == 'admin') 
            <li class="nav-section">
              <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
              <h4 class="text-section">Data Master</h4>
            </li>
            
            <li class="nav-item {{ request()->routeIs('kejuruan.*') || request()->routeIs('program-pelatihan.*') || request()->routeIs('paket.*') ? 'active' : '' }}">
              <a data-bs-toggle="collapse" href="#training-structure" class="{{ request()->routeIs('kejuruan.*') || request()->routeIs('program-pelatihan.*') || request()->routeIs('paket.*') ? '' : 'collapsed' }}">
                <i class="fas fa-layer-group"></i><p>Struktur Pelatihan</p><span class="caret"></span>
              </a>
              <div class="collapse {{ request()->routeIs('kejuruan.*') || request()->routeIs('program-pelatihan.*') || request()->routeIs('paket.*') ? 'show' : '' }}" id="training-structure">
                <ul class="nav nav-collapse">
                  <li class="{{ request()->routeIs('kejuruan.*') ? 'active' : '' }}"><a href="{{ route('kejuruan.index') }}"><span class="sub-item">Kejuruan</span></a></li>
                  <li class="{{ request()->routeIs('program-pelatihan.*') ? 'active' : '' }}"><a href="{{ route('program-pelatihan.index') }}"><span class="sub-item">Program Pelatihan</span></a></li>
                  <li class="{{ request()->routeIs('paket.*') ? 'active' : '' }}"><a href="{{ route('paket.index') }}"><span class="sub-item">Paket</span></a></li>
                </ul>
              </div>
            </li>

            <li class="nav-item {{ request()->routeIs('barang.*') ? 'active' : '' }}">
              <a href="{{ route('barang.index') }}"><i class="fas fa-box"></i><p>Data Barang</p></a>
            </li>
            <li class="nav-item {{ request()->routeIs('bahan.*') ? 'active' : '' }}">
              <a href="{{ route('bahan.index') }}"><i class="fas fa-vials"></i><p>Data Bahan</p></a>
            </li>
            <li class="nav-item {{ request()->routeIs('perlengkapan-pelatihan.*') ? 'active' : '' }}">
              <a href="{{ route('perlengkapan-pelatihan.index') }}"><i class="fas fa-toolbox"></i><p>Perlengkapan Pelatihan</p></a>
            </li>
            <li class="nav-item {{ request()->routeIs('barang-persediaan.*') ? 'active' : '' }}">
              <a href="{{ route('barang-persediaan.index') }}"><i class="fas fa-warehouse"></i><p>Barang Persediaan</p></a>
            </li>

            <li class="nav-section">
              <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
              <h4 class="text-section">Transaksi</h4>
            </li>

            {{-- MENU TRANSAKSI BAHAN --}}
            <li class="nav-item {{ request()->routeIs('bahan-masuk.*') || request()->routeIs('bahan-keluar.*') ? 'active' : '' }}">
                <a data-bs-toggle="collapse" href="#bahan-transaksi" class="{{ request()->routeIs('bahan-masuk.*') || request()->routeIs('bahan-keluar.*') ? '' : 'collapsed' }}">
                  <i class="fas fa-exchange-alt"></i><p>Transaksi Bahan</p><span class="caret"></span>
                </a>
                <div class="collapse {{ request()->routeIs('bahan-masuk.*') || request()->routeIs('bahan-keluar.*') ? 'show' : '' }}" id="bahan-transaksi">
                  <ul class="nav nav-collapse subnav">
                    <li class="{{ request()->routeIs('bahan-masuk.transaksi.*') ? 'active' : '' }}"><a href="{{ route('bahan-masuk.transaksi.index') }}"><span class="sub-item">Record Masuk</span></a></li>
                    <li class="{{ request()->routeIs('bahan-keluar.transaksi.*') ? 'active' : '' }}"><a href="{{ route('bahan-keluar.transaksi.index') }}"><span class="sub-item">Record Keluar</span></a></li>
                    <li class="nav-item {{ request()->routeIs('bahan-masuk.index') || request()->routeIs('bahan-keluar.index') ? 'active' : '' }}">
                      <a data-bs-toggle="collapse" href="#bahan-old-feature" class="{{ request()->routeIs('bahan-masuk.index') || request()->routeIs('bahan-keluar.index') ? '' : 'collapsed' }}">
                        <span class="sub-item">Fitur Old</span><span class="caret"></span>
                      </a>
                      <div class="collapse {{ request()->routeIs('bahan-masuk.index') || request()->routeIs('bahan-keluar.index') ? 'show' : '' }}" id="bahan-old-feature">
                        <ul class="nav nav-collapse">
                          <li class="{{ request()->routeIs('bahan-masuk.index') ? 'active' : '' }}"><a href="{{ route('bahan-masuk.index') }}"><span class="sub-item">Masuk</span></a></li>
                          <li class="{{ request()->routeIs('bahan-keluar.index') ? 'active' : '' }}"><a href="{{ route('bahan-keluar.index') }}"><span class="sub-item">Keluar</span></a></li>
                        </ul>
                      </div>
                    </li>
                  </ul>
                </div>
            </li>

            {{-- MENU TRANSAKSI PERLENGKAPAN --}}
            <li class="nav-item {{ request()->routeIs('perlengkapan-transactions.*') ? 'active' : '' }}">
                <a data-bs-toggle="collapse" href="#perlengkapan-transaksi" class="{{ request()->routeIs('perlengkapan-transactions.*') ? '' : 'collapsed' }}">
                  <i class="fas fa-tools"></i><p>Transaksi Perlengkapan</p><span class="caret"></span>
                </a>
                <div class="collapse {{ request()->routeIs('perlengkapan-transactions.*') ? 'show' : '' }}" id="perlengkapan-transaksi">
                  <ul class="nav nav-collapse subnav">
                    <li class="{{ request()->routeIs('perlengkapan-transactions.masuk.*') ? 'active' : '' }}">
                        <a href="{{ route('perlengkapan-transactions.masuk.index') }}"><span class="sub-item">Masuk</span></a>
                    </li>
                    <li class="{{ request()->routeIs('perlengkapan-transactions.keluar.*') ? 'active' : '' }}">
                        <a href="{{ route('perlengkapan-transactions.keluar.index') }}"><span class="sub-item">Keluar</span></a>
                    </li>
                  </ul>
                </div>
            </li>

            {{-- MENU TRANSAKSI PERSEDIAAN --}}
            <li class="nav-item {{ request()->routeIs('barang-persediaan-transactions.*') ? 'active' : '' }}">
                <a data-bs-toggle="collapse" href="#persediaan-transaksi" class="{{ request()->routeIs('barang-persediaan-transactions.*') ? '' : 'collapsed' }}">
                  <i class="fas fa-boxes"></i><p>Transaksi Persediaan</p><span class="caret"></span>
                </a>
                <div class="collapse {{ request()->routeIs('barang-persediaan-transactions.*') ? 'show' : '' }}" id="persediaan-transaksi">
                  <ul class="nav nav-collapse subnav">
                    <li class="{{ request()->routeIs('barang-persediaan-transactions.masuk.*') ? 'active' : '' }}">
                        <a href="{{ route('barang-persediaan-transactions.masuk.index') }}"><span class="sub-item">Masuk</span></a>
                    </li>
                    <li class="{{ request()->routeIs('barang-persediaan-transactions.keluar.*') ? 'active' : '' }}">
                        <a href="{{ route('barang-persediaan-transactions.keluar.index') }}"><span class="sub-item">Keluar</span></a>
                    </li>
                  </ul>
                </div>
            </li>
            
            <li class="nav-section">
              <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
              <h4 class="text-section">Transaksi & Verifikasi</h4>
            </li>

            {{-- MENU VERIFIKASI --}}
            <li class="nav-item {{ request()->routeIs('permintaan-bahan.verifikasi') ? 'active' : '' }}">
              <a href="{{ route('permintaan-bahan.verifikasi') }}">
                <i class="fas fa-clipboard-check"></i>
                <p>Verifikasi Bahan
                  @if(($pendingVerificationCount ?? 0) > 0)
                    <span class="badge badge-danger" style="position: absolute; right: 10px; top: 8px; font-size: 0.7em;">{{ $pendingVerificationCount }}</span>
                  @endif
                </p>
              </a>
            </li>
            <li class="nav-item {{ request()->routeIs('permintaan-perlengkapan.verifikasi') ? 'active' : '' }}">
              <a href="{{ route('permintaan-perlengkapan.verifikasi') }}">
                <i class="fas fa-tasks"></i>
                <p>Verifikasi Perlengkapan
                  @if(($pendingVerificationCountPerlengkapan ?? 0) > 0)
                    <span class="badge badge-danger" style="position: absolute; right: 10px; top: 8px; font-size: 0.7em;">{{ $pendingVerificationCountPerlengkapan }}</span>
                  @endif
                </p>
              </a>
            </li>
            <li class="nav-item {{ request()->routeIs('permintaan-persediaan.verifikasi') ? 'active' : '' }}">
              <a href="{{ route('permintaan-persediaan.verifikasi') }}">
                <i class="fas fa-clipboard-list"></i>
                <p>Verifikasi Persediaan
                  @if(($pendingVerificationCountPersediaan ?? 0) > 0)
                    <span class="badge badge-danger" style="position: absolute; right: 10px; top: 8px; font-size: 0.7em;">{{ $pendingVerificationCountPersediaan }}</span>
                  @endif
                </p>
              </a>
            </li>

            {{-- MENU KHUSUS ADMIN GUDANG (admin biasa tidak melihat ini) --}}
            @if(auth()->user()->isAdminGudang())
            <li class="nav-section">
              <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
              <h4 class="text-section">Pengelolaan Sistem</h4>
            </li>
            <li class="nav-item {{ request()->routeIs('admin-gudang.activity-logs') ? 'active' : '' }}">
              <a href="{{ route('admin-gudang.activity-logs') }}">
                <i class="fas fa-history"></i>
                <p>Log Aktivitas</p>
              </a>
            </li>
            <li class="nav-item {{ request()->routeIs('admin-gudang.trash.*') ? 'active' : '' }}">
              <a href="{{ route('admin-gudang.trash.index') }}">
                <i class="fas fa-trash-restore"></i>
                <p>Data Terhapus</p>
              </a>
            </li>
            <li class="nav-item {{ request()->routeIs('admin-gudang.konversi.*') ? 'active' : '' }}">
              <a href="{{ route('admin-gudang.konversi.index') }}">
                <i class="fas fa-file-excel"></i>
                <p>Konversi ke Format Master</p>
              </a>
            </li>
            @endif
        @endif

        {{-- ========================================================= --}}
        {{-- MENU LAPORAN (Admin & Super Admin)                          --}}
        {{-- ========================================================= --}}
        @if(auth()->user()->role == 'admin' || auth()->user()->isSuperAdmin())
            <li class="nav-section"><h4 class="text-section">Laporan</h4></li>
            <li class="nav-item {{ request()->routeIs('reports.stock.*') ? 'active' : '' }}">
              <a href="{{ route('reports.stock.index') }}"><i class="fas fa-file-invoice"></i><p>Laporan Stok</p></a>
            </li>
        @endif

        {{-- ========================================================= --}}
        {{-- MENU PERMINTAAN (Instruktur & Pegawai Biasa)               --}}
        {{-- ========================================================= --}}
        @if(auth()->user()->isInstruktur() || auth()->user()->role == 'pegawai_biasa')
          <li class="nav-section"><h4 class="text-section">Permintaan</h4></li>
          <li class="nav-item {{ request()->routeIs('permintaan-bahan.index') ? 'active' : '' }}">
            <a href="{{ route('permintaan-bahan.index') }}"><i class="fas fa-box-open"></i><p>Permintaan Bahan</p></a>
          </li>
          <li class="nav-item {{ request()->routeIs('permintaan-persediaan.index') ? 'active' : '' }}">
            <a href="{{ route('permintaan-persediaan.index') }}"><i class="fas fa-archive"></i><p>Permintaan Persediaan</p></a>
          </li>
        @endif

        {{-- ========================================================= --}}
        {{-- MENU PROFIL (Semua Role Punya Profil)                        --}}
        {{-- ========================================================= --}}
        <li class="nav-section"><h4 class="text-section">Pengaturan Akun</h4></li>
        <li class="nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <a href="{{ route('profile.index') }}"><i class="fas fa-user"></i><p>Profil Saya</p></a>
        </li>
        
        {{-- ========================================================= --}}
        {{-- MENU SUPER ADMIN SAJA                                      --}}
        {{-- ========================================================= --}}
        @if(auth()->user()->isSuperAdmin())
        <li class="nav-section"><h4 class="text-section">Verifikasi & Keamanan Sistem</h4></li>
        <li class="nav-item {{ request()->routeIs('edit-requests.index') ? 'active' : '' }}">
            <a href="{{ route('edit-requests.index') }}">
                <i class="fas fa-edit"></i>
                <p>Perubahan Bahan Masuk
                    @if(($pendingEditCount ?? 0) > 0)
                        <span class="badge badge-danger" style="position: absolute; right: 20px;">{{ $pendingEditCount }}</span>
                    @endif
                </p>
            </a>
        </li>
        <li class="nav-item {{ request()->routeIs('user-management.*') ? 'active' : '' }}">
            <a href="{{ route('user-management.index') }}"><i class="fas fa-users-cog"></i><p>Manajemen User</p></a>
        </li>
        <li class="nav-item {{ request()->routeIs('activity.logs') ? 'active' : '' }}">
            <a href="{{ route('activity.logs') }}"><i class="fas fa-history"></i><p>Log Aktivitas</p></a>
        </li>
        @endif

      </ul>
    </div>
  </div>
</div>