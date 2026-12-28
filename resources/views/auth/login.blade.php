@extends('layouts.auth_modern')

@section('title', 'Login - Inventaris App')
@section('form-title', 'Selamat Datang Kembali')
@section('form-subtitle', 'Silakan masuk ke akun Anda')

@section('content')
{{-- Load Font Poppins --}}
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    /* =========================================
       1. SETTING BACKGROUND & GRADASI
       ========================================= */
    body {
        font-family: 'Poppins', sans-serif !important;
        background: linear-gradient(135deg, #003399 0%, #ffffff 50%, #cc0000 100%);
        background-attachment: fixed;
        background-size: cover;
        min-height: 100vh;
        overflow-x: hidden;
    }

    .auth-layout-container, .card, .main-wrapper {
        background: transparent !important;
        box-shadow: none !important;
    }

    /* Glassmorphism Card */
    .login-card-custom {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 20px;
        padding: 2.5rem;
        box-shadow: 0 15px 35px rgba(0, 51, 153, 0.2);
        max-width: 100%;
        position: relative;
        z-index: 10;
    }

    /* =========================================
       2. FORM STYLING
       ========================================= */
    :root {
        --primary-blue: #0044cc;
        --accent-red: #d32f2f;
        --dark-text: #1e293b;
    }

    .modern-form-group { margin-bottom: 1.5rem; }
    .modern-label {
        font-weight: 600;
        color: var(--dark-text);
        margin-bottom: 8px;
        display: block;
        font-size: 0.9rem;
    }
    .input-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }
    .input-wrapper .icon-box {
        position: absolute;
        left: 16px;
        color: var(--primary-blue);
        z-index: 10;
        font-size: 1.1rem;
        transition: color 0.3s;
    }
    .modern-input {
        width: 100%;
        padding: 14px 14px 14px 50px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        background-color: rgba(255, 255, 255, 0.9);
        transition: all 0.3s ease;
        font-size: 0.95rem;
        color: #333;
    }
    .modern-input:focus {
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 4px rgba(0, 68, 204, 0.15);
        outline: none;
        background-color: #fff;
    }
    .password-toggle {
        position: absolute;
        right: 16px;
        cursor: pointer;
        color: #94a3b8;
        transition: 0.3s;
    }
    .password-toggle:hover { color: var(--primary-blue); }
    .btn-modern-submit {
        width: 100%;
        padding: 15px;
        margin-top: 10px;
        background: linear-gradient(90deg, #003399 0%, #0055ff 100%);
        border: none;
        border-radius: 12px;
        color: white;
        font-weight: 600;
        font-size: 1rem;
        box-shadow: 0 5px 15px rgba(0, 51, 153, 0.3);
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
    }
    .btn-modern-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 51, 153, 0.4);
    }
    .custom-link {
        color: var(--primary-blue);
        font-weight: 600;
        text-decoration: none;
    }
    .custom-link:hover { color: var(--accent-red); text-decoration: underline; }
    .invalid-feedback {
        font-size: 0.85rem;
        color: var(--accent-red);
        margin-top: 5px;
        display: block;
        font-weight: 500;
    }

    /* =========================================
       3. ANIMASI ROKET TEGAK LURUS
       ========================================= */
    #success-overlay {
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: #0d1117; /* Gelap angkasa */
        z-index: 99999;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.5s ease;
        overflow: hidden;
    }

    #success-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    /* Wrapper Pembungkus */
    .rocket-wrapper {
        position: relative;
        width: 120px;
        height: 180px;
        display: flex;
        flex-direction: column; /* Susun vertikal: Roket atas, Api bawah */
        align-items: center;    /* Tengah horizontal */
        justify-content: flex-end;
        margin-bottom: 30px;
        z-index: 20;
    }

    /* BODY ROKET */
    .rocket-body {
        font-size: 6rem;
        color: #fff;
        filter: drop-shadow(0 0 15px rgba(0, 153, 255, 0.6));
        z-index: 2;
        /* PENTING: Rotate -45deg agar roket tegak lurus ke atas */
        transform: rotate(-45deg);
        /* Koreksi margin agar terlihat pas di tengah */
        margin-bottom: -15px; 
    }

    /* API KNALPOT (EXHAUST) */
    .rocket-exhaust {
        width: 20px;
        height: 0; /* Awalnya mati */
        background: linear-gradient(to bottom, 
            rgba(255,255,255,0.8) 0%, 
            rgba(255,255,0,0.8) 20%, 
            rgba(255,100,0,0.8) 60%, 
            transparent 100%);
        border-radius: 50%;
        opacity: 0;
        transition: height 0.1s ease-out; /* Respon cepat saat flicker */
        z-index: 1;
        filter: blur(4px);
    }

    /* TEKS */
    .success-text {
        font-size: 1.8rem;
        font-weight: 700;
        color: #fff;
        text-shadow: 0 2px 10px rgba(0,0,0,0.5);
        z-index: 20;
        opacity: 0;
        transform: translateY(20px);
        transition: opacity 0.5s ease 0.2s, transform 0.5s ease 0.2s;
    }
    #success-overlay.active .success-text {
        opacity: 1;
        transform: translateY(0);
    }

    /* STAR BACKGROUND (Speed Lines) */
    .speed-lines {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        pointer-events: none;
    }
    .star {
        position: absolute;
        top: -50px;
        width: 2px;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 2px;
    }

    /* --- ANIMATION STATES --- */

    /* 1. STATE: IDLE (Diam Melayang) */
    .rocket-wrapper {
        animation: idle-hover 2s ease-in-out infinite alternate;
    }

    /* 2. STATE: IGNITION (Mesin Nyala & Getar) */
    .rocket-wrapper.igniting {
        animation: rocket-rumble 0.08s infinite !important; /* Getar cepat */
    }
    
    .rocket-wrapper.igniting .rocket-exhaust {
        height: 50px; /* Api mulai keluar */
        width: 25px;
        opacity: 0.8;
        animation: flame-pulse 0.1s infinite alternate;
    }

    /* 3. STATE: LAUNCH (Terbang Lurus) */
    .rocket-wrapper.launching {
        /* Terbang lurus ke atas tanpa rotasi */
        animation: rocket-fly-straight-up 1.5s cubic-bezier(0.6, 0.05, 0.8, 0.2) forwards !important;
    }
    
    .rocket-wrapper.launching .rocket-exhaust {
        height: 150px; /* Api panjang (Full Thrust) */
        width: 35px;
        opacity: 1;
        background: linear-gradient(to bottom, #fff 10%, #ffeb3b 30%, #ff5722 70%, transparent 100%);
    }

    /* --- KEYFRAMES --- */

    @keyframes idle-hover {
        0% { transform: translateY(0); }
        100% { transform: translateY(-10px); }
    }

    @keyframes flame-pulse {
        0% { transform: scaleX(0.9); opacity: 0.7; }
        100% { transform: scaleX(1.1); opacity: 1; }
    }

    /* Getaran hanya X/Y, tidak ada rotasi agar tetap tegak */
    @keyframes rocket-rumble {
        0%   { transform: translate(1px, 1px); }
        25%  { transform: translate(-1px, -2px); }
        50%  { transform: translate(-2px, 1px); }
        75%  { transform: translate(2px, -1px); }
        100% { transform: translate(-1px, -1px); }
    }

    /* Terbang Lurus Vertikal */
    @keyframes rocket-fly-straight-up {
        0% { 
            transform: translateY(0) scale(1); 
        }
        15% {
            /* Ancang-ancang turun sedikit */
            transform: translateY(30px) scale(0.95); 
        }
        100% { 
            /* Melesat Lurus ke Atas (Y Axis negatif) */
            transform: translateY(-150vh) scale(0.8); 
        }
    }

    @keyframes star-fall {
        0% { transform: translateY(-50px); opacity: 0; }
        20% { opacity: 1; }
        100% { transform: translateY(110vh); opacity: 0; }
    }
</style>

{{-- Container Form --}}
<div class="login-card-custom">
    <form method="POST" action="{{ route('login') }}" id="loginForm">
        @csrf

        {{-- Input Email --}}
        <div class="modern-form-group">
            <label for="email" class="modern-label">Email atau NIP</label>
            <div class="input-wrapper">
                <span class="icon-box"><i class="fas fa-envelope"></i></span>
                <input id="email" type="text" class="modern-input @error('email') is-invalid @enderror" 
                       name="email" value="{{ old('email') }}" required autocomplete="email" autofocus 
                       placeholder="Masukkan email/NIP Anda">
            </div>
            @error('email')
            <span class="invalid-feedback" role="alert">
                <strong>{{ $message }}</strong>
            </span>
            @enderror
        </div>

        {{-- Input Password --}}
        <div class="modern-form-group">
            <label for="password" class="modern-label">Kata Sandi</label>
            <div class="input-wrapper">
                <span class="icon-box"><i class="fas fa-lock"></i></span>
                <input id="password" type="password" class="modern-input @error('password') is-invalid @enderror" 
                       name="password" required autocomplete="current-password" 
                       placeholder="••••••••">
                <span class="password-toggle">
                    <i class="fas fa-eye" id="toggleIcon"></i>
                </span>
            </div>
            @error('password')
            <span class="invalid-feedback" role="alert">
                <strong>{{ $message }}</strong>
            </span>
            @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check d-flex align-items-center">
                <input class="form-check-input me-2" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }} style="cursor: pointer;">
                <label class="form-check-label small text-muted" for="remember" style="cursor: pointer;">
                    Ingat Saya
                </label>
            </div>
            @if (Route::has('password.request'))
                <a class="custom-link small" href="{{ route('password.request') }}">
                    Lupa Password?
                </a>
            @endif
        </div>

        <button type="submit" class="btn-modern-submit">
            Masuk Sekarang
        </button>

        <div class="text-center mt-4 small text-muted">
            Belum punya akun? <a href="{{ route('pegawai.register') }}" class="custom-link">Daftar Pegawai</a>
        </div>
    </form>
</div>

{{-- Overlay Animasi Roket Lurus --}}
<div id="success-overlay">
    <div class="speed-lines" id="starField"></div>

    <div class="rocket-wrapper" id="rocketWrapper">
        {{-- Ikon Roket --}}
        <i class="fas fa-rocket rocket-body"></i>
        {{-- Api --}}
        <div class="rocket-exhaust"></div>
    </div>

    <div class="success-text">Login Berhasil!</div>
    <p class="small text-white mt-2" style="opacity: 0.8">Meluncur ke Dashboard...</p>
</div>

<script>
    // 1. Buat Efek Bintang (Speed Lines)
    function createStars() {
        const container = document.getElementById('starField');
        const starCount = 40; 
        
        for(let i=0; i<starCount; i++) {
            const star = document.createElement('div');
            star.classList.add('star');
            star.style.left = Math.random() * 100 + '%';
            star.style.height = (Math.random() * 100 + 50) + 'px'; // Panjang garis variatif
            const duration = Math.random() * 0.5 + 0.3; // Sangat cepat
            star.style.animation = `star-fall ${duration}s linear infinite`;
            star.style.animationDelay = Math.random() * 1 + 's';
            container.appendChild(star);
        }
    }

    // 3. Logic Animasi
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        if (this.checkValidity()) {
            e.preventDefault(); 
            const form = this;
            const overlay = document.getElementById('success-overlay');
            const rocketWrapper = document.getElementById('rocketWrapper');
            
            // Tampilkan Overlay
            overlay.classList.add('active');
            createStars();

            // STEP 1: IGNITION (Mesin Nyala & Getar 800ms)
            rocketWrapper.classList.add('igniting');

            // STEP 2: LAUNCH (Terbang Lurus setelah 800ms)
            setTimeout(() => {
                rocketWrapper.classList.remove('igniting');
                rocketWrapper.classList.add('launching');
            }, 800);

            // STEP 3: SUBMIT FORM (Setelah roket hilang dari layar)
            setTimeout(() => {
                form.submit();
            }, 2000); 
        }
    });
</script>
@endsection