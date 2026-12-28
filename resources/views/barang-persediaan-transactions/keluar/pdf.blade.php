<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bukti Barang Persediaan Keluar</title>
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
        <h2>BUKTI PENGELUARAN BARANG PERSEDIAAN</h2>
    </div>
    
    <table class="info-table">
        <tr>
            <td width="20%"><strong>Nama Barang</strong></td>
            <td width="2%">:</td>
            <td width="38%">{{ $transaction->nama_barang }}</td>
            <td width="20%"><strong>Pengambil</strong></td>
            <td width="2%">:</td>
            <td width="18%">{{ $transaction->pengambil }}</td>
        </tr>
        <tr>
            <td><strong>Jumlah</strong></td>
            <td>:</td>
            <td>{{ $transaction->jumlah }}</td>
            <td><strong>Tanggal Keluar</strong></td>
            <td>:</td>
            <td>{{ \Carbon\Carbon::parse($transaction->tanggal_keluar)->format('d F Y') }}</td>
        </tr>
        <tr>
            <td><strong>Kategori</strong></td>
            <td>:</td>
            <td>{{ $transaction->barang->kategori ?? '-' }}</td>
            <td><strong>Keterangan</strong></td>
            <td>:</td>
            <td>{{ $transaction->keterangan ?? '-' }}</td>
        </tr>
    </table>
    
    <table class="detail-table">
        <thead>
            <tr>
                <th width="5%" style="text-align: center;">No</th>
                <th width="25%" style="text-align: center;">Nama Barang</th>
                <th width="15%" style="text-align: center;">Kategori</th>
                <th width="10%" style="text-align: center;">Jumlah</th>
                <th width="10%" style="text-align: center;">Satuan</th>
                <th width="15%" style="text-align: center;">Tanggal Keluar</th>
                <th width="10%" style="text-align: center;">Pengambil</th>
                <th width="10%" style="text-align: center;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align: center;">1</td>
                <td>{{ $transaction->nama_barang }}</td>
                <td>{{ $transaction->barang->kategori ?? '-' }}</td>
                <td style="text-align: center;">{{ $transaction->jumlah }}</td>
                <td style="text-align: center;">{{ $transaction->barang->satuan ?? '-' }}</td>
                <td style="text-align: center;">{{ \Carbon\Carbon::parse($transaction->tanggal_keluar)->format('d/m/Y') }}</td>
                <td>{{ $transaction->pengambil ?? '-' }}</td>
                <td>{{ $transaction->keterangan ?? '-' }}</td>
            </tr>
        </tbody>
    </table>
    
    <div class="signature-section">
        <div class="date-place">
            <p>Dibuat di: _______________<br>
            Tanggal: {{ \Carbon\Carbon::parse(now())->format('d F Y') }}</p>
        </div>
        <div class="signature" style="text-align: center;">
            <p>Pengambil,<br><br><br><br><br>(_______________________)</p>
        </div>
        <div style="clear: both;"></div>
    </div>
    
    <div class="signature-section" style="margin-top: 60px;">
        <div class="signature" style="text-align: center;">
            <p>Mengetahui,<br><br><br><br><br>(_______________________)</p>
        </div>
        <div style="clear: both;"></div>
    </div>
</body>
</html>