<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Registrasi Pegawai - Inventaris App</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .login-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100vw;
        }
        .login-left {
            flex: 0 0 55%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            padding: 40px;
            transition: all 0.3s ease;
        }
        .login-left img {
            max-width: 80%;
            max-height: 80vh;
            object-fit: contain;
            filter: drop-shadow(0 10px 15px rgba(0,0,0,0.2));
        }
        .login-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f4f7f9;
            padding: 40px;
            transition: all 0.3s ease;
        }
        .login-box {
            width: 100%;
            max-width: 420px;
            margin: 0;
        }
        .login-logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .login-logo a {
            color: #1a202c;
            font-size: 2.8rem;
            font-weight: 700;
            text-shadow: none;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            font-weight: 600;
            color: #1a202c;
        }
        .login-header p {
            color: #718096;
        }
        .card {
            background: #ffffff;
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .login-card-body {
            padding: 35px 40px;
        }
        .input-group {
            position: relative;
        }
        .input-group .form-control {
            height: 50px;
            border: 1px solid #e2e8f0;
            border-radius: 8px !important;
            padding-left: 45px;
            padding-right: 20px;
            background-color: #f7fafc;
            transition: all 0.3s ease;
        }
        .input-group .form-control:focus {
            background-color: #ffffff;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }
        .input-group .input-icon {
            position: absolute;
            top: 50%;
            left: 15px;
            transform: translateY(-50%);
            color: #a0aec0;
            z-index: 4;
        }
        #toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #a0aec0;
            z-index: 4;
        }
        .captcha-group .input-group {
            display: flex;
        }
        .captcha-group .form-control {
            border-top-right-radius: 0 !important;
            border-bottom-right-radius: 0 !important;
        }
        .captcha-group .btn {
            height: 50px;
            border-left: none;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,123,255,0.2);
            transition: all 0.3s ease-in-out;
        }
        .btn-primary:hover {
            background-color: #0069d9;
            border-color: #0062cc;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,123,255,0.3);
        }
        .or-divider {
            text-align: center;
            margin: 25px 0;
            font-size: 0.9rem;
            color: #a0aec0;
            font-weight: 600;
        }
        .btn-secondary {
            background: none;
            border: 1px solid #e2e8f0;
            color: #4a5568;
            font-weight: 600;
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            background-color: #f7fafc;
            border-color: #cbd5e0;
            color: #2d3748;
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .login-left {
                display: none;
            }
            .login-right {
                flex: 1 1 100%;
                padding: 20px;
            }
            .login-box {
                max-width: 400px;
            }
        }
    </style>
</head>
<body class="hold-transition">
<div class="login-wrapper">
    <div class="login-left">
        <img src="{{ asset('image/bpvpbg.png') }}" alt="BPVP Logo">
    </div>
    <div class="login-right">
        <div class="login-box">
            <div class="login-logo">
                <a href="#">
                    <img src="{{ asset('image/sogudremov.png') }}" alt="SoGud Logo" style="max-height: 80px;">
                </a>
            </div>
            <div class="login-header">
                <h2>Daftar Akun Pegawai</h2>
                <p>Silakan isi formulir untuk membuat akun baru.</p>
            </div>
            <div class="card">
                <div class="card-body login-card-body">
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>