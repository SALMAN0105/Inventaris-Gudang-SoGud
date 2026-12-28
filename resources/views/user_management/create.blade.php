@extends('layouts.kai')

@section('title', 'Tambah User')

@section('content')
<div class="page-inner">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Tambah User Baru</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('user-management.store') }}" method="POST">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name">Nama Lengkap</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="email">Email</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required>
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="nip">NIP</label>
                                <input type="text" class="form-control @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}">
                                @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="password">Password</label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required>
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="role">Role</label>
                                <select class="form-control @error('role') is-invalid @enderror" id="role" name="role" required>
                                    <option value="">-- Pilih Role --</option>
                                    <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                                    <option value="pegawai_biasa" {{ old('role') == 'pegawai_biasa' ? 'selected' : '' }}>Pegawai</option>
                                </select>
                                @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="kejuruan_id">Kejuruan (Opsional)</label>
                                <select class="form-control" id="kejuruan_id" name="kejuruan_id">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($kejuruans as $kejuruan)
                                        <option value="{{ $kejuruan->id }}" {{ old('kejuruan_id') == $kejuruan->id ? 'selected' : '' }}>{{ $kejuruan->nama_kejuruan }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="program_pelatihan_id">Program Pelatihan (Opsional)</label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($programs as $program)
                                        <option value="{{ $program->id }}" {{ old('program_pelatihan_id') == $program->id ? 'selected' : '' }}>{{ $program->nama_program }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Simpan Data</button>
                            <a href="{{ route('user-management.index') }}" class="btn btn-danger">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection