<!-- resources/views/reports/stock/pdf.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <title>{{ $title }}</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid black; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
   <h2>{{ $title }}</h2>
<table border="1" width="100%" style="border-collapse: collapse;">
    <thead>
        <tr>
            <th>Nama</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Sisa</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data as $row)
        <tr>
            <td>{{ $row['item']->nama_barang ?? $row['item']->nama_bahan ?? $row['item']->nama_perlengkapan }}</td>
            <td>{{ $row['incoming'] }}</td>
            <td>{{ $row['outgoing'] }}</td>
            <td>{{ $row['remaining'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>