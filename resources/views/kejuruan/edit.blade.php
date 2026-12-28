@extends('layouts.kai')

@section('title', 'Edit Kejuruan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Form Edit Kejuruan</h4>
                    <a href="{{ route('kejuruan.index') }}" class="btn btn-secondary btn-sm ms-auto">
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

                <form action="{{ route('kejuruan.update', $kejuruan->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="kode_kejuruan">Kode Kejuruan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kode_kejuruan" name="kode_kejuruan" 
                                       value="{{ old('kode_kejuruan', $kejuruan->kode_kejuruan) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nama_kejuruan">Nama Kejuruan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_kejuruan" name="nama_kejuruan" 
                                       value="{{ old('nama_kejuruan', $kejuruan->nama_kejuruan) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi', $kejuruan->deskripsi) }}</textarea>
                    </div>

                    <div class="form-group mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Update
                        </button>
                        <a href="{{ route('kejuruan.index') }}" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection