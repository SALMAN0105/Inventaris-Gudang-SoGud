<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surat Pengeluaran Bahan</title>

    <style>
        /*
            Ukuran F4 / Folio (8.5 x 13 inch):
            Margin disesuaikan persis dengan export bukti pemasukan bahan:
            Kiri/Kanan: 2.0cm (1134 twips)
            Atas: 0.62cm (350 twips)
            Bawah: 0.60cm (300 twips)
        */
        @page {
            size: 8.5in 13in;
            margin: 0.62cm 2.0cm 0.60cm 2.0cm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12pt;
            color: #000;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }

        .kop {
            width: 100%;
            margin: 0 0 10px 0;
            padding: 0;
            text-align: center;
        }

        .kop img {
            display: block;
            width: 100%;
            max-width: 500pt;
            height: auto;
            margin: 0 auto;
            padding: 0;
        }

        .judul {
            text-align: center;
            margin-top: 8px;
            margin-bottom: 12px;
        }

        .judul h3 {
            font-size: 12pt;
            font-weight: bold;
            margin: 0;
            padding: 0;
            letter-spacing: 0.5px;
        }

        .judul .nomor {
            font-size: 12pt;
            margin-top: 4px;
        }

        .paragraf {
            text-align: justify;
            margin-bottom: 10px;
            line-height: 1.35;
            font-size: 12pt;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .info-table td {
            border: none;
            padding: 2px 0;
            vertical-align: top;
            font-size: 12pt;
        }

        .info-label {
            width: 180px;
            font-weight: normal;
        }

        .info-colon {
            width: 20px;
            text-align: center;
        }

        .barang-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-top: 5px;
            page-break-inside: auto;
        }

        .barang-table thead {
            display: table-header-group;
        }

        .barang-table tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        .barang-table th,
        .barang-table td {
            border: 1px solid #000;
            padding: 5px 4px;
            vertical-align: middle;
            font-size: 9pt;
        }

        .barang-table th {
            background-color: #5dade2;
            color: #000;
            font-weight: bold;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        .penutup {
            margin-top: 14px;
            line-height: 1.35;
            font-size: 12pt;
            text-align: justify;
        }

        /* Bagian Tanda Tangan: Seluruh TTD dalam 1 blok agar tidak terpisah halaman */
        .ttd-wrapper-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
            margin-top: 25px;
        }

        .ttd-wrapper-table tr {
            page-break-inside: avoid;
        }

        .ttd-wrapper-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            font-size: 12pt;
            line-height: 1.3;
        }

        /* Posisi & Perataan Placeholder TTD Digital (TTE) - Persis seperti export DOCX */
        .ttd-placeholder {
            padding-top: 25pt;
            padding-bottom: 25pt;
            font-size: 11pt;
            color: #000;
            vertical-align: middle;
            text-align: center;
        }

        /* Indentasi / pergeseran posisi TTE persis seperti pada DOCX (900 twips = 45pt) */
        .ttd-penerima span {
            position: relative;
            left: 35pt; /* Geser ke kanan sesuai $pStyleTtdPenerima (900 twips ≈ 45pt) */
        }

        .ttd-petugas span {
            position: relative;
            left: 35pt; /* Geser ke kanan sesuai $pStyleTTE (900 twips ≈ 45pt) */
        }

        .ttd-mengetahui span {
            position: relative;
            left: 35pt; /* Geser ke kanan sesuai $pStyleTtdMengetahui (900 twips ≈ 45pt) */
        }
    </style>
</head>

<body>

    {{-- KOP SURAT --}}
    <div class="kop">
        @if(!empty($kopBase64))
            <img src="{{ $kopBase64 }}" alt="Kop Surat">
        @elseif(file_exists(public_path('image/kop-new.png')))
            <img src="{{ asset('image/kop-new.png') }}" alt="Kop Surat">
        @else
            <div style="color:red; font-size: 11px;">Kop surat tidak ditemukan</div>
        @endif
    </div>

    {{-- JUDUL DOKUMEN --}}
    <div class="judul">
        <h3>SURAT PENGELUARAN BAHAN</h3>
        <div class="nomor">Nomor :</div>
    </div>

    {{-- PARAGRAF PEMBUKA --}}
    <div class="paragraf">
        Sehubungan akan dilaksanakan pelatihan PBK/PBL di BPVP Kendari, dengan ini kami Mengeluarkan barang digudang sebagai berikut :
    </div>

    {{-- INFO PELATIHAN --}}
    @php
        $programName = optional($referenceEntry->paket->programPelatihan)->nama_program
            ?? optional(optional($relatedEntries->first())->bahan)->programPelatihan->nama_program
            ?? optional(optional($referenceEntry->transaksi)->paket->programPelatihan)->nama_program
            ?? '-';
    @endphp
    <table class="info-table">
        <tr>
            <td class="info-label">KEJURUAN</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($referenceEntry->kejuruan->nama_kejuruan ?? '-') }}</td>
        </tr>
        <tr>
            <td class="info-label">PROGRAM</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($programName) }}</td>
        </tr>
        <tr>
            <td class="info-label">PAKET / TAHAP</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($referenceEntry->paket->nama_paket ?? '-') }}</td>
        </tr>
        <tr>
            <td class="info-label">TAHUN</td>
            <td class="info-colon">:</td>
            <td>{{ $year }}</td>
        </tr>
    </table>

    {{-- TABEL BARANG --}}
    <table class="barang-table">
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 28%;">NAMA BARANG</th>
                <th style="width: 27%;">SPESIFIKASI</th>
                <th style="width: 10%;">JUMLAH</th>
                <th style="width: 15%;">SISA BAHAN</th>
                <th style="width: 15%;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($relatedEntries as $index => $entry)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $entry->nama_bahan ?? optional($entry->bahan)->nama_bahan ?? '-' }}</td>
                    <td>{{ optional($entry->bahan)->spesifikasi ?? '-' }}</td>
                    <td class="text-center">{{ $entry->jumlah }}</td>
                    <td class="text-center">{{ $entry->sisa_bahan ?? 0 }}</td>
                    <td>{{ $entry->keterangan ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- PENUTUP --}}
    <div class="penutup">
        Demikianlah surat permintaan ini kami buat, atas perhatian dan kerjasamanya kami ucapkan terimakasih
    </div>

    {{-- HALAMAN 2: TANDA TANGAN --}}
    @php
        $namaPenerima = $referenceEntry->instruktur ?? ($transaksi->instruktur ?? 'xxxx');
        $rawNipPenerima = $referenceEntry->nip_instruktur ?? ($transaksi->nip_instruktur ?? '19910122 202012 2 016');
        $nipPenerimaText = !empty($rawNipPenerima) 
            ? (str_starts_with(strtoupper(trim($rawNipPenerima)), 'NIP') ? trim($rawNipPenerima) : 'NIP ' . trim($rawNipPenerima))
            : 'NIP 19910122 202012 2 016';

        $namaPetugas = $referenceEntry->petugas_gudang ?? ($transaksi->petugas_gudang ?? 'Yuslan, S.T');
        $rawNipPetugas = $referenceEntry->nip_petugas_gudang ?? ($transaksi->nip_petugas_gudang ?? '19950408 202505 1 002');
        $nipPetugasText = !empty($rawNipPetugas)
            ? (str_starts_with(strtoupper(trim($rawNipPetugas)), 'NIP') ? trim($rawNipPetugas) : 'NIP. ' . trim($rawNipPetugas))
            : 'NIP. 19950408 202505 1 002';

        $namaMengetahui = $referenceEntry->mengetahui ?? ($transaksi->mengetahui ?? 'Anshari, S.Sos., M.Ak');
        $rawNipMengetahui = $referenceEntry->nip_mengetahui ?? ($transaksi->nip_mengetahui ?? '19770731 200312 1 007');
        $nipMengetahuiText = !empty($rawNipMengetahui)
            ? (str_starts_with(strtoupper(trim($rawNipMengetahui)), 'NIP') ? trim($rawNipMengetahui) : 'NIP. ' . trim($rawNipMengetahui))
            : 'NIP. 19770731 200312 1 007';
    @endphp

    {{-- BAGIAN TANDA TANGAN (SEMUA DALAM 1 TABEL AGAR SELALU BERSATU & MENGIKUTI KE ATAS SECARA DINAMIS) --}}
    <table class="ttd-wrapper-table">
        <!-- Baris 1: Tanggal Kendari -->
        <tr>
            <td style="width: 50%;"></td>
            <td style="width: 50%; padding-bottom: 4px;">Kendari, {{ $signatureDate }}</td>
        </tr>
        <!-- Baris 2: Jabatan -->
        <tr>
            <td style="width: 50%;">Penerima Barang</td>
            <td style="width: 50%;">Petugas Gudang</td>
        </tr>
        <!-- Baris 3: Placeholder TTD Digital (${ttd_pengirim2} & ${ttd_pengirim1}) -->
        <tr>
            <td class="ttd-placeholder ttd-penerima" style="width: 50%;">
                <br>
                <span>${ttd_pengirim2}</span>
                <br>
                <br>
            </td>
            <td class="ttd-placeholder ttd-petugas" style="width: 50%;">
                <br>
                <span>${ttd_pengirim1}</span>
                <br>
                <br>
            </td>
        </tr>
        <!-- Baris 4: Nama & NIP Penerima dan Petugas -->
        <tr>
            <td style="width: 50%;">
                <div>{{ $namaPenerima }}</div>
                <div>{{ $nipPenerimaText }}</div>
            </td>
            <td style="width: 50%;">
                <div>{{ $namaPetugas }}</div>
                <div>{{ $nipPetugasText }}</div>
            </td>
        </tr>
        <!-- Baris 5: Spasi vertikal pemisah sebelum Mengetahui (300 twip ≈ 15pt) -->
        <tr style="height: 15pt;">
            <td colspan="2" style="height: 15pt;"></td>
        </tr>
        <!-- Baris 6: Mengetahui, -->
        <tr>
            <td colspan="2">Mengetahui,</td>
        </tr>
        <!-- Baris 7: Placeholder TTD Mengetahui (${ttd_pengirim3}) -->
        <tr>
            <td colspan="2" class="ttd-placeholder ttd-mengetahui">
                <br>
                <span>${ttd_pengirim3}</span>
                <br>
                <br>
            </td>
        </tr>
        <!-- Baris 8: Nama & NIP Mengetahui -->
        <tr>
            <td colspan="2">
                <div>{{ $namaMengetahui }}</div>
                <div>{{ $nipMengetahuiText }}</div>
            </td>
        </tr>
    </table>

</body>
</html>