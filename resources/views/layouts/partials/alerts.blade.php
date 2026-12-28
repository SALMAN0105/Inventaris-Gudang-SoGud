@php
    $allErrors = [];
    if ($errors->any()) {
        $allErrors = array_values(array_unique($errors->all()));
    }

    $sessionError = session('error');
    if ($sessionError && !in_array($sessionError, $allErrors, true)) {
        array_unshift($allErrors, $sessionError);
    }

    $sessionWarning = session('warning');

    // Bangun ringkasan judul error yang intuitif berdasarkan isi pesan
    $summaryTitle = 'Tidak dapat memproses input Anda';
    $summaryDetail = null;

    if (count($allErrors) > 0) {
        $missingColumns = [];
        $hasNegativeOrMin = false;
        $hasFileError = false;
        $hasStockError = false;
        $hasFormatError = false;

        foreach ($allErrors as $msg) {
            if (preg_match('/Kolom\s+([a-zA-Z0-9_]+)\s+wajib diisi/i', $msg, $m)) {
                $missingColumns[] = $m[1];
            } elseif (preg_match('/The\s+([a-zA-Z0-9_]+)\s+field is required/i', $msg, $m)) {
                $missingColumns[] = $m[1];
            }

            if (stripos($msg, 'negatif') !== false || stripos($msg, 'minimal 1') !== false) {
                $hasNegativeOrMin = true;
            }
            if (stripos($msg, 'Format file') !== false || stripos($msg, 'Ukuran file') !== false || stripos($msg, 'harus berupa gambar') !== false) {
                $hasFileError = true;
            }
            if (stripos($msg, 'Stok tidak mencukupi') !== false || stripos($msg, 'stok menjadi negatif') !== false) {
                $hasStockError = true;
            }
            if (stripos($msg, 'angka bulat') !== false || stripos($msg, 'harus berupa angka') !== false) {
                $hasFormatError = true;
            }
        }

        $missingColumns = array_values(array_unique($missingColumns));
        $reasons = [];

        if (!empty($missingColumns)) {
            $colsLabel = implode(', ', $missingColumns);
            $reasons[] = "ada baris data pada kolom <strong>{$colsLabel}</strong> yang kosong";
        }
        if ($hasNegativeOrMin) {
            $reasons[] = 'terdapat nilai jumlah/sisa yang tidak valid (nol atau negatif)';
        }
        if ($hasFormatError) {
            $reasons[] = 'terdapat kolom angka yang formatnya tidak sesuai';
        }
        if ($hasFileError) {
            $reasons[] = 'format atau ukuran file yang diunggah tidak sesuai';
        }
        if ($hasStockError) {
            $reasons[] = 'stok bahan tidak mencukupi';
        }

        if (!empty($reasons)) {
            $summaryDetail = 'Tidak dapat melakukan input karena ' . implode(', serta ', $reasons) . '.';
        } elseif (count($allErrors) > 1) {
            $summaryDetail = 'Terdapat beberapa kesalahan pada data yang Anda masukkan. Silakan periksa detail di bawah ini.';
        } else {
            $summaryDetail = $allErrors[0];
        }
    }
@endphp

@if($sessionWarning)
    <div class="alert alert-warning alert-dismissible fade show shadow-sm mb-3" role="alert">
        <div class="d-flex align-items-start gap-2">
            <i class="fas fa-exclamation-circle mt-1 fs-5"></i>
            <div class="flex-grow-1">
                <strong class="d-block">Perhatian</strong>
                <span>{{ $sessionWarning }}</span>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(count($allErrors) > 0)
    @php
        $collapseId = 'errorDetails_' . substr(md5(implode('|', $allErrors)), 0, 8);
    @endphp
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3 border-start border-4 border-danger" role="alert">
        <div class="d-flex align-items-start gap-3">
            <i class="fas fa-exclamation-triangle mt-1 fs-4 text-danger"></i>
            <div class="flex-grow-1">
                <h6 class="alert-heading fw-bold mb-1">{{ $summaryTitle }}</h6>
                <p class="mb-0">{!! $summaryDetail !!}</p>

                @if(count($allErrors) > 1)
                    <div class="mt-2">
                        <button
                            class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#{{ $collapseId }}"
                            aria-expanded="false"
                            aria-controls="{{ $collapseId }}"
                        >
                            <i class="fas fa-chevron-down small"></i>
                            <span>Lihat detail error ({{ count($allErrors) }} baris)</span>
                        </button>

                        <div class="collapse mt-2" id="{{ $collapseId }}">
                            <div class="bg-white bg-opacity-75 border border-danger-subtle rounded p-2" style="max-height: 240px; overflow-y: auto;">
                                <ul class="mb-0 ps-3 small text-dark">
                                    @foreach($allErrors as $error)
                                        <li class="py-1">{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
