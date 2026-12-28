@extends('layouts.kai')

@section('title', 'Edit Paket')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Edit Paket</h4>
                    <a href="{{ route('paket.index') }}" class="btn btn-secondary btn-sm ms-auto">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('paket.update', $paket->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="program_pelatihan_id">Program Pelatihan <span class="text-danger">*</span></label>
                                <select class="form-control" id="program_pelatihan_id" name="program_pelatihan_id" required>
                                    <option value="">-- Pilih Program Pelatihan --</option>
                                    @foreach($programList as $program)
                                        <option value="{{ $program->id }}" {{ old('program_pelatihan_id', $paket->program_pelatihan_id) == $program->id ? 'selected' : '' }}>
                                            {{ $program->kode_program }} - {{ $program->nama_program }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kode_paket">Kode Paket <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kode_paket" name="kode_paket" 
                                       value="{{ old('kode_paket', $paket->kode_paket) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama_paket">Nama Paket <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_paket" name="nama_paket" 
                                       value="{{ old('nama_paket', $paket->nama_paket) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi', $paket->deskripsi) }}</textarea>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update
                        </button>
                        <a href="{{ route('paket.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection