<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bukti Pemasukan Bahan</title>

    <style>
        /*
            Ukuran F4 / Folio (8.5 x 13 inch):
            Margin disesuaikan persis dengan export docx:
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
            text-align: center;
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

        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .ttd-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            width: 50%;
            font-size: 12pt;
        }

        .ttd-space {
            height: 65px;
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
        <h3>BUKTI PEMASUKAN BAHAN</h3>
    </div>

    {{-- PARAGRAF PEMBUKA --}}
    <div class="paragraf">
        Sehubungan akan dilaksanakan pelatihan PBK/PBL di BPVP Kendari, dengan ini kami telah menerima pemasukan barang bahan pelatihan sebagai berikut :
    </div>

    {{-- INFO PELATIHAN & TRANSAKSI --}}
    @php
        $programName = optional($referenceEntry->paket->programPelatihan)->nama_program
            ?? optional(optional($relatedEntries->first())->bahan)->programPelatihan->nama_program
            ?? optional(optional($referenceEntry->transaksi)->paket->programPelatihan)->nama_program
            ?? '-';

        $uniqueDates = $relatedEntries->pluck('tanggal_masuk')->filter()->unique()->sort();
        if ($uniqueDates->count() > 1) {
            $tglMasukDisplay = \Carbon\Carbon::parse($uniqueDates->first())->locale('id')->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($uniqueDates->last())->locale('id')->translatedFormat('d F Y');
        } elseif ($uniqueDates->count() == 1) {
            $tglMasukDisplay = \Carbon\Carbon::parse($uniqueDates->first())->locale('id')->translatedFormat('d F Y');
        } elseif (!empty($referenceEntry->tanggal_masuk)) {
            $tglMasukDisplay = \Carbon\Carbon::parse($referenceEntry->tanggal_masuk)->locale('id')->translatedFormat('d F Y');
        } else {
            $tglMasukDisplay = '-';
        }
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
            <td class="info-label">PAKET</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($referenceEntry->paket->nama_paket ?? '-') }}</td>
        </tr>
        <tr>
            <td class="info-label">TANGGAL MASUK</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($tglMasukDisplay) }}</td>
        </tr>
        <tr>
            <td class="info-label">SUPPLIER</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($referenceEntry->supplier ?? '-') }}</td>
        </tr>
        <tr>
            <td class="info-label">PENERIMA BARANG</td>
            <td class="info-colon">:</td>
            <td>{{ strtoupper($referenceEntry->penerima_barang ?? '-') }}</td>
        </tr>
    </table>

    {{-- TABEL BARANG --}}
    @php
        $totalEntries = count($relatedEntries);

        // Fallback jika $mergeInfo belum dioper dari controller
        if (!isset($mergeInfo)) {
            $mergeInfo = [];
            $getPage = function ($idx) use ($totalEntries) {
                if ($totalEntries <= 24) return 1;
                if ($idx < 27) return 1;
                return 2 + (int) floor(($idx - 27) / 27);
            };

            $i = 0;
            while ($i < $totalEntries) {
                $curDate = $relatedEntries[$i]->tanggal_masuk 
                    ? \Carbon\Carbon::parse($relatedEntries[$i]->tanggal_masuk)->format('Y-m-d') 
                    : 'EMPTY';
                $curPage = $getPage($i);
                $curSisa = (int) ($relatedEntries[$i]->sisa_peralihan ?? 0);

                if ($curSisa > 0) {
                    $mergeInfo[$i] = [
                        'is_start' => true,
                        'rowspan' => 1,
                        'date_text' => ($relatedEntries[$i]->tanggal_masuk 
                            ? \Carbon\Carbon::parse($relatedEntries[$i]->tanggal_masuk)->locale('id')->translatedFormat('d/m/Y') 
                            : '-'),
                        'sisa_peralihan' => $curSisa,
                    ];
                    $i++;
                    continue;
                }

                $sp = 1;
                while (($i + $sp) < $totalEntries) {
                    $nextD = $relatedEntries[$i + $sp]->tanggal_masuk 
                        ? \Carbon\Carbon::parse($relatedEntries[$i + $sp]->tanggal_masuk)->format('Y-m-d') 
                        : 'EMPTY';
                    $nextP = $getPage($i + $sp);
                    $nextS = (int) ($relatedEntries[$i + $sp]->sisa_peralihan ?? 0);

                    if ($nextD === $curDate && $nextP === $curPage && $nextS == 0) {
                        $sp++;
                    } else {
                        break;
                    }
                }

                $mergeInfo[$i] = [
                    'is_start' => true,
                    'rowspan' => $sp,
                    'date_text' => $relatedEntries[$i]->tanggal_masuk 
                        ? \Carbon\Carbon::parse($relatedEntries[$i]->tanggal_masuk)->locale('id')->translatedFormat('d/m/Y') 
                        : '-',
                    'sisa_peralihan' => 0,
                ];

                for ($k = 1; $k < $sp; $k++) {
                    $mergeInfo[$i + $k] = [
                        'is_start' => false,
                        'rowspan' => 0,
                        'date_text' => '',
                        'sisa_peralihan' => 0,
                    ];
                }

                $i += $sp;
            }
        }
    @endphp
    <table class="barang-table">
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 25%;">NAMA BARANG</th>
                <th style="width: 32%;">SPESIFIKASI</th>
                <th style="width: 9%;">JUMLAH</th>
                <th style="width: 12%;">SATUAN</th>
                <th style="width: 17%;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($relatedEntries as $index => $entry)
                @php
                    $pageBreakStyle = '';
                    if ($totalEntries > 24 && ($index == 27 || ($index > 27 && ($index - 27) % 27 == 0))) {
                        $pageBreakStyle = 'page-break-before: always;';
                    }
                    $info = $mergeInfo[$index] ?? [
                        'is_start' => true,
                        'rowspan' => 1,
                        'date_text' => ($entry->tanggal_masuk ? \Carbon\Carbon::parse($entry->tanggal_masuk)->locale('id')->translatedFormat('d/m/Y') : '-'),
                        'sisa_peralihan' => (int) ($entry->sisa_peralihan ?? 0),
                    ];
                @endphp
                <tr style="{{ $pageBreakStyle }}">
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $entry->nama_bahan ?? optional($entry->bahan)->nama_bahan ?? '-' }}</td>
                    <td class="text-center">{{ optional($entry->bahan)->spesifikasi ?? '-' }}</td>
                    <td class="text-center">{{ (int)$entry->jumlah + (int)($entry->sisa_peralihan ?? 0) }}</td>
                    <td class="text-center">{{ $entry->satuan ?? optional($entry->bahan)->satuan ?? '-' }}</td>
                    @if($info['is_start'])
                        <td class="text-center" @if($info['rowspan'] > 1) rowspan="{{ $info['rowspan'] }}" @endif style="vertical-align: middle;">
                            Masuk<br>
                            {{ $info['date_text'] }}
                            @if(!empty($info['sisa_peralihan']))
                                <br>(+{{ $info['sisa_peralihan'] }} Peralihan sisa)
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @php
        $namaPenerima = !empty($referenceEntry->penerima_barang) 
            ? $referenceEntry->penerima_barang 
            : ($transaksi->penerima_barang ?? '_______________________');

        $namaSupplier = !empty($referenceEntry->supplier) 
            ? $referenceEntry->supplier 
            : ($transaksi->supplier ?? '_______________________');

        $rawNipPenerima = $referenceEntry->nip_penerima 
            ?? (optional($referenceEntry->transaksi)->nip_penerima 
            ?? ($transaksi->nip_penerima ?? null));

        $nipPenerimaText = !empty($rawNipPenerima)
            ? (str_starts_with(strtoupper(trim($rawNipPenerima)), 'NIP') ? trim($rawNipPenerima) : 'NIP ' . trim($rawNipPenerima))
            : null;
    @endphp
    {{-- TANDA TANGAN --}}
    <table class="ttd-table">
        <tr>
            <td style="width: 50%;"></td>
            <td style="width: 50%; text-align: center;">Kendari, {{ $signatureDate ?? \Carbon\Carbon::parse(now())->locale('id')->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td style="text-align: center;">Penerima Barang</td>
            <td style="text-align: center;">Supplier/Pemasok</td>
        </tr>
        <tr>
            <td class="ttd-space"></td>
            <td class="ttd-space"></td>
        </tr>
        <tr>
            <td style="text-align: center;">
                <div>{{ $namaPenerima }}</div>
                @if(!empty($nipPenerimaText))
                    <div>{{ $nipPenerimaText }}</div>
                @endif
            </td>
            <td style="text-align: center;">
                <div>{{ $namaSupplier }}</div>
            </td>
        </tr>
    </table>

</body>
</html>