@extends('layouts.kai')

@section('title', 'Data Paket')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Data Master Paket</h4>
                    <a href="{{ route('paket.create') }}" class="btn btn-primary btn-sm ms-auto">
                        <i class="fa fa-plus"></i> Tambah Paket
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form method="GET" action="{{ route('paket.index') }}" class="row g-2 mb-3">
                    <div class="col-md-5">
                        <input type="text" name="cari" class="form-control"
                               placeholder="Cari nama atau kode paket..."
                               value="{{ $cari ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <select name="program_pelatihan_id" class="form-select">
                            <option value="">Semua Program Pelatihan</option>
                            @foreach($programList as $program)
                                <option value="{{ $program->id }}" {{ (string) ($programId ?? '') === (string) $program->id ? 'selected' : '' }}>
                                    {{ $program->nama_program }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-search"></i> Filter
                        </button>
                        @if(($cari ?? '') !== '' || !empty($programId))
                            <a href="{{ route('paket.index') }}" class="btn btn-secondary">Reset</a>
                        @endif
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th>Kode Paket</th>
                                <th>Nama Paket</th>
                                <th>Program Pelatihan</th>
                                <th>Deskripsi</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paket as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($paket->currentPage() - 1) * $paket->perPage() }}</td>
                                    <td>{{ $item->kode_paket }}</td>
                                    <td>{{ $item->nama_paket }}</td>
                                    <td>{{ $item->programPelatihan->nama_program ?? '-' }}</td>
                                    <td>{{ $item->deskripsi ?? '-' }}</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('paket.edit', $item->id) }}" 
                                               class="btn btn-warning btn-sm" title="Edit">
                                                <i class="fa fa-edit" style="color: white;"></i> Edit
                                            </a>
                                            <form action="{{ route('paket.destroy', $item->id) }}" 
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fa fa-trash" style="color: white;"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">Tidak ada data paket yang cocok dengan filter</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0 text-muted">
                        Showing {{ $paket->firstItem() ?: 0 }} to {{ $paket->lastItem() ?: 0 }} of {{ $paket->total() }} entries
                    </div>
                    <div>
                        {{ $paket->links('vendor.pagination.bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection