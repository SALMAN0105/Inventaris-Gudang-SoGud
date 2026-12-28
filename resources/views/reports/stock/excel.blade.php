<?php
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan.xls");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    <table border="1">
        <thead>
            <tr>
                <th colspan="6" style="text-align: center; font-size: 16px; font-weight: bold;">
                    Laporan Stok {{ ucfirst($activeTab) }}
                </th>
            </tr>
            <tr>
                <th style="background-color: #f8f9fa; font-weight: bold;">No</th>
                <th style="background-color: #f8f9fa; font-weight: bold;">Nama {{ ucfirst($activeTab) }}</th>
                <th style="background-color: #f8f9fa; font-weight: bold;">{{ $activeTab == 'persediaan' ? 'Kategori' : 'Kode' }}</th>
                <th style="background-color: #f8f9fa; font-weight: bold;">Masuk</th>
                <th style="background-color: #f8f9fa; font-weight: bold;">Keluar</th>
                <th style="background-color: #f8f9fa; font-weight: bold;">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $index => $row)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $row['nama'] }}</td>
                <td>{{ $row['kode'] }}</td>
                <td>{{ $row['masuk'] }}</td>
                <td>{{ $row['keluar'] }}</td>
                <td>{{ $row['sisa'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>