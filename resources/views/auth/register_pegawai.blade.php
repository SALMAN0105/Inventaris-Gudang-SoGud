@extends('layouts.pegawai_registration_modern')

@section('content')
<form method="POST" action="{{ route('pegawai.register.submit') }}">
    @csrf

    <div class="form-group">
        <label for="name" class="form-label">Nama Lengkap</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-user"></i></span>
            <input id="name" type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autocomplete="name" autofocus placeholder="Masukkan nama lengkap Anda">
        </div>
        @error('name')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group">
        <label for="nip" class="form-label">NIP (Nomor Induk Pegawai)</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-id-card"></i></span>
            <input id="nip" type="text" class="form-control @error('nip') is-invalid @enderror" name="nip" value="{{ old('nip') }}" required autocomplete="off" placeholder="Masukkan NIP Anda">
        </div>
        @error('nip')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group">
        <label for="email" class="form-label">Alamat Email</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-envelope"></i></span>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="Masukkan alamat email Anda">
        </div>
        @error('email')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="form-label">Kata Sandi</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-lock"></i></span>
            <input type="password" name="password" id="password-field" class="form-control @error('password') is-invalid @enderror" placeholder="Buat kata sandi Anda" required>
            <span class="password-toggle"><i class="fas fa-eye"></i></span>
        </div>
        <div class="password-requirements mt-1">
            <small class="text-muted"><i class="fas fa-info-circle me-1"></i> Syarat kata sandi: minimal 8 karakter</small>
        </div>
        @error('password')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password-confirm" class="form-label">Konfirmasi Kata Sandi</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-lock"></i></span>
            <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="Ketik ulang kata sandi Anda">
            <span class="password-toggle"><i class="fas fa-eye"></i></span>
        </div>
    </div>

  
<div class="form-group">
    <label for="user_type" class="form-label">Jabatan</label>
    <div class="input-group-custom">
        <span class="input-icon"><i class="fas fa-briefcase"></i></span>
        <select name="user_type" id="user_type" class="form-control @error('user_type') is-invalid @enderror" required>
            <option value="" disabled {{ old('user_type') ? '' : 'selected' }}>-- Pilih Jabatan --</option>
            <option value="instruktur" {{ old('user_type') == 'instruktur' ? 'selected' : '' }}>Instruktur</option>
            <option value="pegawai_biasa" {{ old('user_type') == 'pegawai_biasa' ? 'selected' : '' }}>Pegawai Biasa</option>
        </select>
    </div>
    @error('user_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<!-- Field khusus Instruktur (Kejuruan) -->
<div id="instructor-fields" style="{{ old('user_type') == 'instruktur' ? 'display: block;' : 'display: none;' }}">
    <div class="form-group">
        <label for="kejuruan_id" class="form-label">Kejuruan</label>
        <div class="input-group-custom">
            <span class="input-icon"><i class="fas fa-book"></i></span>
            <select name="kejuruan_id" id="kejuruan_id" class="form-control @error('kejuruan_id') is-invalid @enderror">
                <option value="">-- Pilih Kejuruan --</option>
                @foreach($kejuruanList as $kejuruan)
                    <option value="{{ $kejuruan->id }}" {{ old('kejuruan_id') == $kejuruan->id ? 'selected' : '' }}>
                        {{ $kejuruan->nama_kejuruan }}
                    </option>
                @endforeach
            </select>
        </div>
        @error('kejuruan_id')
        <div class="invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>
</div>

    <button type="submit" class="btn btn-register">Daftar Sekarang</button>
    
    <div class="back-to-login">
        Sudah punya akun? <a href="{{ route('login') }}">Login disini</a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const userTypeSelect = document.getElementById('user_type');
    const instructorFields = document.getElementById('instructor-fields');
    const kejuruanSelect = document.getElementById('kejuruan_id');
    
    function toggleInstructorFields() {
        if (userTypeSelect.value === 'instruktur') {
            // Tampilkan field kejuruan dan buat menjadi required
            instructorFields.style.display = 'block';
            kejuruanSelect.setAttribute('required', 'required');
        } else {
            // Sembunyikan field kejuruan dan hapus required
            instructorFields.style.display = 'none';
            kejuruanSelect.removeAttribute('required');
            kejuruanSelect.value = ''; // Reset pilihan kejuruan jika pilih pegawai
        }
    }

    // Jalankan saat ada perubahan pada select
    userTypeSelect.addEventListener('change', toggleInstructorFields);
    
    // Jalankan saat halaman pertama kali dimuat (untuk menangani old input/error validation)
    toggleInstructorFields();
});
</script>
@endsection
