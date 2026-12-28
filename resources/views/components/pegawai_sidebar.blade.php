<div class="sidebar" data-background-color="white">
    <div class="sidebar-logo">
        <!-- Logo Header -->
        <div class="logo-header" data-background-color="white">
            <a href="{{ route('pegawai.dashboard') }}" class="logo">
                <img
                    src="{{ asset('template') }}/assets/img/kaiadmin/logo_dark.svg"
                    alt="navbar brand"
                    class="navbar-brand"
                    height="20"
                />
            </a>
            <div class="nav-toggle">
                <button class="btn btn-toggle toggle-sidebar">
                    <i class="gg-menu-right"></i>
                </button>
                <button class="btn btn-toggle sidenav-toggler">
                    <i class="gg-menu-left"></i>
                </button>
            </div>
            <button class="topbar-toggler more">
                <i class="gg-more-vertical-alt"></i>
            </button>
        </div>
        <!-- End Logo Header -->
    </div>

    <!-- Menu Navigasi Sidebar Khusus Pegawai -->
    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <ul class="nav nav-secondary">
         
                <li class="nav-item {{ request()->routeIs('pegawai.dashboard') ? 'active' : '' }}">
                    <a href="{{ 
                        (auth()->user()->isInstruktur() || auth()->user()->role == 'pegawai_biasa') ? route('pegawai.dashboard') : route('home') 
                    }}">
                        <i class="fas fa-home"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <li class="nav-item {{ request()->routeIs('permintaan-bahan.*') ? 'active' : '' }}">
                    <a href="{{ route('permintaan-bahan.index') }}">
                        <i class="fas fa-box-open"></i> <!-- Tambahkan ini -->
                        <p>Permintaan Bahan</p>
                    </a>
                </li>
                
                <li class="nav-item {{ request()->routeIs('permintaan-persediaan.*') ? 'active' : '' }}">
                    <a href="{{ route('permintaan-persediaan.index') }}">
                        <i class="fas fa-archive"></i> <!-- Tambahkan ini -->
                        <p>Permintaan Persediaan</p>
                    </a>
                </li>
                
                <li class="nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <a href="{{ route('profile.index') }}">
                        <i class="fas fa-user"></i> <!-- Tambahkan ini -->
                        <p>Profil Saya</p>
                    </a>
                </li>

            </ul>
        </div>
    </div>
</div>
