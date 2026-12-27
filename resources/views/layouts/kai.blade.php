<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>@yield('title') - Inventaris App</title>
    <meta content='width=device-width, initial-scale=1.0, shrink-to-fit=no' name='viewport' />
    <link rel="icon" href="{{ asset('template') }}/assets/img/kaiadmin/favicon.ico" type="image/x-icon"/>

    <!-- Fonts and icons -->
    <script src="{{ asset('template') }}/assets/js/plugin/webfont/webfont.min.js"></script>
    <script>
        WebFont.load({
            google: {"families":["Public+Sans:300,400,600,700"]},
            custom: {"families":["Space Grotesk"],"urls":["{{ asset('template') }}/assets/css/fonts/custom.css"]},
            active: function() {
                sessionStorage.fonts = true;
            }
        });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="{{ asset('template') }}/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('template') }}/assets/css/plugins.min.css">
    <link rel="stylesheet" href="{{ asset('template') }}/assets/css/kaiadmin.min.css">

    <!-- CSS Just for demo purpose, don't include it in your project -->
    <link rel="stylesheet" href="{{ asset('template') }}/assets/css/demo.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS Override -->
    <style>
        .sidebar .nav-item a i, 
        .sidebar .nav-collapse li a .sub-item i {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 900 !important;
            display: inline-block !important;
            font-style: normal !important;
            font-variant: normal !important;
            text-rendering: auto !important;
            line-height: 1 !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        
        /* Spacing untuk konten utama agar tidak tertutup navbar */
        .main-panel {
            min-height: 100vh;
        }
        
        .main-header {
            position: fixed;
            top: 0;
            left: 250px;
            right: 0;
            z-index: 1000;
            background: #fff;
        }
        
        /* Container content dengan padding-top agar tidak tertutup navbar */
        .container-fluid.px-4.py-3 {
            padding-top: 80px !important;
        }
        
        .page-header {
            margin-bottom: 1.5rem;
            margin-top: 1rem;
        }
        
        .card {
            margin-bottom: 1.5rem;
        }
        
        /* Responsive untuk mobile */
        @media (max-width: 991px) {
            .main-header {
                left: 0;
            }
            .container-fluid.px-4.py-3 {
                padding-top: 120px !important;
            }
        }
    </style>

    @stack('css')
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        @if(auth()->check() && auth()->user()->role === 'pegawai')
            @include('components.pegawai_sidebar')
        @else
            @include('components.sidebar')
        @endif
        <!-- End Sidebar -->

        <div class="main-panel">
            <!-- Main Header -->
            <div class="main-header">
                
                <!-- LOGO & TOGGLER KHUSUS MOBILE (Wajib ada untuk HP) -->
                <div class="main-header-logo">
                    <div class="logo-header" data-background-color="white">
                        <a href="{{ url('/') }}" class="logo text-decoration-none d-flex align-items-center">
                            <!-- Anda bisa mengganti ini dengan tag <img> jika punya file logo -->
                            <h4 class="fw-bold mb-0 text-primary">
                                <i class="fas fa-infinity me-2"></i> SoGud
                            </h4>
                        </a>
                        <div class="nav-toggle">
                            <button class="btn btn-toggle toggle-sidebar">
                                <i class="fas fa-bars"></i>
                            </button>
                            <button class="btn btn-toggle sidenav-toggler">
                                <i class="fas fa-bars"></i>
                            </button>
                        </div>
                        <button class="topbar-toggler more">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
                </div>
                <!-- END LOGO & TOGGLER MOBILE -->

                <!-- Navbar Header -->
                <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
                    <div class="container-fluid">
                        <nav class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <button type="submit" class="btn btn-search pe-1">
                                        <i class="fa fa-search search-icon"></i>
                                    </button>
                                </div>
                                <input type="text" placeholder="Search ..." class="form-control" />
                            </div>
                        </nav>

                        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                            @auth
                            <li class="nav-item topbar-user dropdown hidden-caret">
                                <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                                    <div class="avatar-sm">
                                        <img @php
                                            $photoFileSmall = auth()->user()->photo ? public_path('image/' . auth()->user()->photo) : null;
                                            $photoSrcSmall = ($photoFileSmall && file_exists($photoFileSmall)) ? asset('image/' . auth()->user()->photo) : asset('template/assets/img/profile.jpg');
                                        @endphp
                                        src="{{ $photoSrcSmall }}"
                                        alt="..."
                                        class="avatar-img rounded-circle"
                                        />
                                    </div>
                                    <span class="profile-username">
                                        <span class="op-7">Hi,</span>
                                        <span class="fw-bold">{{ auth()->user()->name }}</span>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-user animated fadeIn">
                                    <div class="dropdown-user-scroll scrollbar-outer">
                                        <li>
                                            <div class="user-box">
                                                <div class="avatar-lg">
                                                    <img @php
                                                        $photoFileLarge = auth()->user()->photo ? public_path('image/' . auth()->user()->photo) : null;
                                                        $photoSrcLarge = ($photoFileLarge && file_exists($photoFileLarge)) ? asset('image/' . auth()->user()->photo) : asset('template/assets/img/profile.jpg');
                                                    @endphp
                                                    src="{{ $photoSrcLarge }}"
                                                    alt="image profile"
                                                    class="avatar-img rounded"
                                                    />
                                                </div>
                                                <div class="u-text">
                                                    <h4>{{ auth()->user()->name }}</h4>
                                                    <p class="text-muted">{{ auth()->user()->email }}</p>
                                                    <a href="{{ route('profile.index') }}" class="btn btn-xs btn-secondary btn-sm">View Profile</a>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item" href="{{ route('profile.index') }}">My Profile</a>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item" href="{{ route('logout') }}"
                                                onclick="event.preventDefault();
                                                        document.getElementById('logout-form').submit();">
                                                {{ __('Logout') }}
                                            </a>

                                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                                @csrf
                                            </form>
                                        </li>
                                    </div>
                                </ul>
                            </li>
                            @endauth
                        </ul>
                    </div>
                </nav>
                <!-- End Navbar -->
            </div>
            <!-- End Main Header -->

            <!-- Content -->
            <div class="container-fluid px-4 py-3">
                @include('layouts.partials.alerts')

                @yield('content')
            </div>
            
            <!-- Footer -->
            <footer class="footer">
                <div class="container-fluid">
                    <div class="copyright ms-auto">
                        &copy; {{ date('Y') }} Sistem Inventarisasi. All rights reserved.
                    </div>
                </div>
            </footer>
        </div>
        <!-- End Main Panel -->
    </div>
    <!-- End Wrapper -->

    <!-- Core JS Files -->
    <script src="{{ asset('template') }}/assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('template') }}/assets/js/core/popper.min.js"></script>
    <script src="{{ asset('template') }}/assets/js/core/bootstrap.min.js"></script>

    <!-- jQuery Scrollbar -->
    <script src="{{ asset('template') }}/assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>

    <!-- Chart JS -->
    <script src="{{ asset('template') }}/assets/js/plugin/chart.js/chart.min.js"></script>

    <!-- jQuery Sparkline -->
    <script src="{{ asset('template') }}/assets/js/plugin/jquery.sparkline/jquery.sparkline.min.js"></script>

    <!-- Chart Circle -->
    <script src="{{ asset('template') }}/assets/js/plugin/chart-circle/circles.min.js"></script>

    <!-- Datatables -->
    <script src="{{ asset('template') }}/assets/js/plugin/datatables/datatables.min.js"></script>

    <!-- Bootstrap Notify -->
    <script src="{{ asset('template') }}/assets/js/plugin/bootstrap-notify/bootstrap-notify.min.js"></script>

    <!-- Sweet Alert -->
    <script src="{{ asset('template') }}/assets/js/plugin/sweetalert/sweetalert.min.js"></script>

    <!-- Kaiadmin JS -->
    <script src="{{ asset('template') }}/assets/js/kaiadmin.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Add active class to current page in sidebar
            var currentUrl = window.location.href;
            $('.sidebar .nav-item a').each(function() {
                if (this.href === currentUrl) {
                    $(this).closest('.nav-item').addClass('active');
                }
            });
        });
    </script>
    
    @stack('js')
</body>
</html>