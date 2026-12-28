@extends('layouts.kai')

@section('content')
<div class="container-fluid">
    <div class="card shadow">
        <div class="card-header">
            <h4 class="card-title">Verifikasi Perubahan Data Bahan Masuk</h4>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ADMIN</th>
                            <th>DATA SEBELUMNYA</th>
                            <th>DATA PERUBAHAN (BARU)</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                       
                    @foreach($requests as $req)
                    <tr>
                        <td class="fw-bold">{{ $req->admin_name }}</td>
                        <td>
                            <ul class="list-unstyled text-danger">
                                @foreach($req->old as $key => $val)
                                    @if(isset($req->new[$key]) && $req->new[$key] != $val)
                                        <li><strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $val }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </td>
                        <td>
                            <ul class="list-unstyled text-success">
                                @foreach($req->new as $key => $val)
                                    @if(isset($req->old[$key]) && $req->old[$key] != $val)
                                        <li><strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $val }}</li>
                                    @endif
                                @endforeach
                            </td>
                            <td>
                                <form action="{{ route('edit-requests.approve', $req->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-success btn-sm mb-1">Setujui</button>
                                </form>
                                <form action="{{ route('edit-requests.reject', $req->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-danger btn-sm">Tolak</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection