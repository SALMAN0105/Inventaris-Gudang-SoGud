<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bukti Permintaan Bahan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 5px;
            vertical-align: top;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .detail-table th, .detail-table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
        .detail-table th {
            background-color: #f2f2f2;
        }
        .signature-section {
            margin-top: 40px;
        }
        .signature-box {
            width: 200px;
            margin-top: 60px;
            text-align: center;
        }
        .date-place {
            float: left;
        }
        .signature {
            float: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>BUKTI PERMINTAAN BAHAN</h2>
    </div>
    
    <table class="info-table">
        <tr>
            <td width="20%"><strong>ID Permintaan</strong></td>
            <td width="2%">:</td>
            <td width="28%">{{ $permintaanBahan->id }}</td>
            <td width="20%"><strong>Tanggal Permintaan</strong></td>
            <td width="2%">:</td>
            <td width="28%">{{ \Carbon\Carbon::parse($permintaanBahan->tanggal_permintaan)->format('d F Y') }}</td>
        </tr>
        <tr>
            <td><strong>Nama Pegawai</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->user->name ?? '-' }}</td>
            <td><strong>Status</strong></td>
            <td>:</td>
            <td>
                <span style="padding: 2px 8px; background-color: 
                    @if($permintaanBahan->status == 'menunggu') #ffc107; color: #212529;
                    @elseif($permintaanBahan->status == 'disetujui') #28a745; color: white;
                    @elseif($permintaanBahan->status == 'ditolak') #dc3545; color: white;
                    @endif">
                    {{ ucfirst($permintaanBahan->status) }}
                </span>
            </td>
        </tr>
        <tr>
            <td><strong>Nama Bahan</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->bahan->nama_bahan ?? '-' }}</td>
            <td><strong>Jumlah</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->jumlah }} {{ $permintaanBahan->satuan }}</td>
        </tr>
        <tr>
            <td><strong>Kejuruan</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->bahan->kejuruan->nama_kejuruan ?? '-' }}</td>
            <td><strong>Program Pelatihan</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->bahan->programPelatihan->nama_program ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Paket</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->bahan->paket->nama_paket ?? '-' }}</td>
            <td><strong>Tanggal Keluar</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->tanggal_keluar ? \Carbon\Carbon::parse($permintaanBahan->tanggal_keluar)->format('d F Y') : '-' }}</td>
        </tr>
        <tr>
            <td><strong>Instruktur</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->instruktur ?? '-' }}</td>
            <td><strong>Tanggal Disetujui</strong></td>
            <td>:</td>
            <td>{{ $permintaanBahan->tanggal_disetujui ? \Carbon\Carbon::parse($permintaanBahan->tanggal_disetujui)->format('d F Y') : '-' }}</td>
        </tr>
    </table>
    
    <table class="detail-table">
        <thead>
            <tr>
                <th width="5%" style="text-align: center;">No</th>
                <th width="30%" style="text-align: center;">Nama Bahan</th>
                <th width="15%" style="text-align: center;">Jumlah</th>
                <th width="10%" style="text-align: center;">Satuan</th>
                <th width="20%" style="text-align: center;">Kejuruan</th>
                <th width="20%" style="text-align: center;">Program Pelatihan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align: center;">1</td>
                <td>{{ $permintaanBahan->bahan->nama_bahan ?? '-' }}</td>
                <td style="text-align: center;">{{ $permintaanBahan->jumlah }}</td>
                <td style="text-align: center;">{{ $permintaanBahan->satuan }}</td>
                <td>{{ $permintaanBahan->bahan->kejuruan->nama_kejuruan ?? '-' }}</td>
                <td>{{ $permintaanBahan->bahan->programPelatihan->nama_program ?? '-' }}</td>
            </tr>
        </tbody>
    </table>
    
    <div style="margin-bottom: 20px;">
        <strong>Keterangan:</strong><br>
        {{ $permintaanBahan->keterangan ?? '-' }}
    </div>
    
    <div class="signature-section">
        <div class="date-place">
            <p>Dibuat di: _______________<br>
            Tanggal: {{ \Carbon\Carbon::parse(now())->format('d F Y') }}</p>
        </div>
        <div class="signature" style="text-align: center;">
            <p>Pegawai,<br><br><br><br><br>(_______________________)</p>
        </div>
        <div style="clear: both;"></div>
    </div>
    
    @if($permintaanBahan->tanggal_disetujui)
    <div class="signature-section" style="margin-top: 60px;">
        <div class="signature" style="text-align: center;">
            <p>Disetujui oleh,<br><br><br><br><br>(_______________________)</p>
        </div>
        <div style="clear: both;"></div>
    </div>
    @endif
</body>
</html>