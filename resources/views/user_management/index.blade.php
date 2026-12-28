@extends('layouts.kai')

@section('title', 'Manajemen User')

@section('content')
<div class="page-inner">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Manajemen User</h4>
                        <!-- Tombol Tambah -->
                        <a href="{{ route('user-management.create') }}" class="btn btn-primary btn-round ms-auto">
                            <i class="fa fa-plus"></i> Tambah User
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Notifikasi sukses -->
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 5%">No</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>NIP</th>
                                    <th>Role</th>
                                    <th>Kejuruan</th>
                                    <th>Pelatihan</th>
                                    <th class="text-center text-nowrap">Status Verifikasi</th>
                                    <th class="text-nowrap">Tanggal Dibuat</th>
                                    <th class="text-center text-nowrap" style="width: 15%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td class="text-nowrap">{{ $user->name }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->nip ?? '-' }}</td>
                                        <td>
                                            <span class="badge badge-{{ $user->role === 'admin' ? 'danger' : 'info' }}">
                                                {{ ucfirst($user->role) }}
                                            </span>
                                        </td>
                                        <td>{{ $user->kejuruan ? $user->kejuruan->nama_kejuruan : '-' }}</td>
                                        <td>{{ $user->programPelatihan ? $user->programPelatihan->nama_program : '-' }}</td>
                                        <td class="text-center">
                                            @if($user->is_verified)
                                                <span class="badge badge-success">Terverifikasi</span>
                                            @else
                                                <span class="badge badge-warning">Belum Terverifikasi</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ $user->created_at->format('d M Y H:i') }}</td>
                                        <td>
                                            <!-- Container Flex untuk sejajarkan tombol -->
                                            <div class="d-flex justify-content-center align-items-center" style="gap: 5px;">
                                                
                                                <!-- Tombol Edit (Hanya Icon) -->
                                                <a href="{{ route('user-management.edit', $user->id) }}" class="btn btn-sm btn-primary" data-toggle="tooltip" title="Edit Data">
                                                    <i class="fa fa-edit"></i>
                                                </a>

                                               <!-- Tombol Verifikasi / Batal Verifikasi -->
                                                @php
                                                    // Definisikan role yang boleh diverifikasi
                                                   $rolesToVerify = ['instruktur', 'admin', 'pegawai_biasa'];  
                                                @endphp
                                                
                                                @if(in_array($user->role, $rolesToVerify))
                                                    @if(!$user->is_verified)
                                                        <form action="{{ route('user-management.verify', $user->id) }}" method="POST" class="m-0">
                                                            @csrf @method('PATCH')
                                                            <button type="submit" class="btn btn-sm btn-success" title="Verifikasi User" onclick="return confirm('Apakah Anda yakin ingin memverifikasi user ini?')">
                                                                <i class="fa fa-check-circle"></i>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <form action="{{ route('user-management.unverify', $user->id) }}" method="POST" class="m-0">
                                                            @csrf @method('PATCH')
                                                            <button type="submit" class="btn btn-sm btn-warning" title="Batalkan Verifikasi" onclick="return confirm('Apakah Anda yakin ingin membatalkan verifikasi user ini?')">
                                                                <i class="fa fa-times-circle"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endif
                                                
                                                <!-- Tombol Hapus -->
                                                @if(auth()->id() !== $user->id)
                                                    <form action="{{ route('user-management.destroy', $user->id) }}" method="POST" class="m-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger" data-toggle="tooltip" title="Hapus User" onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">Tidak ada data user</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Inisialisasi Tooltip Bootstrap (opsional, agar saat di-hover muncul teks keterangan)
    $(document).ready(function(){
        $('[data-toggle="tooltip"]').tooltip();
    });
</script>
@endpush