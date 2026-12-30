<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Membaca foto surat jalan cetak dengan AI vision (Gemini/OpenAI)
 * menjadi baris bahan terstruktur. Aktif hanya bila API key terisi
 * di .env (lihat config/konversi.php); tanpa key fitur foto
 * menampilkan penjelasan, bukan pura-pura berhasil.
 */
class SuratJalanPhotoReader
{
    public function isConfigured(): bool
    {
        return filled(config('konversi.gemini_api_key')) || filled(config('konversi.openai_api_key'));
    }

    /**
     * @return array{kejuruan:?string, program:?string,
     *     items:array<int, array{nama:string, spesifikasi:string, jumlah:float|int, satuan:string}>}
     */
    public function read(string $path, string $mime): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('API key AI belum diisi di .env server (GEMINI_API_KEY atau OPENAI_API_KEY).');
        }

        $base64 = base64_encode(file_get_contents($path));
        $prompt = 'Ini foto surat jalan / lampiran pengiriman bahan pelatihan. '
            .'Baca kopnya (kejuruan dan program pelatihan bila ada) dan seluruh tabel bahannya. '
            .'Balas HANYA JSON valid tanpa markdown, bentuk persis: '
            .'{"kejuruan": string|null, "program": string|null, "items": [{"nama_bahan": string, "spesifikasi": string, "jumlah": number, "satuan": string}]}. '
            .'jumlah diambil dari kolom VOLUME/JUMLAH. Spesifikasi yang murni angka tetap tulis sebagai string. '
            .'Jangan mengarang baris yang tidak terbaca; lewati baris total dan tanda tangan.';

        $text = filled(config('konversi.gemini_api_key'))
            ? $this->askGemini($prompt, $base64, $mime)
            : $this->askOpenAi($prompt, $base64, $mime);

        return $this->parseJson($text);
    }

    private function askGemini(string $prompt, string $base64, string $mime): string
    {
        $model = config('konversi.gemini_model', 'gemini-2.0-flash');
        $response = Http::timeout(90)
            ->withHeaders(['x-goog-api-key' => config('konversi.gemini_api_key')])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $mime, 'data' => $base64]],
                    ],
                ]],
                'generationConfig' => ['response_mime_type' => 'application/json'],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Layanan AI (Gemini) menolak permintaan, kode '.$response->status().'. Periksa API key dan kuotanya.');
        }

        return (string) $response->json('candidates.0.content.parts.0.text', '');
    }

    private function askOpenAi(string $prompt, string $base64, string $mime): string
    {
        $response = Http::timeout(90)
            ->withToken(config('konversi.openai_api_key'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('konversi.openai_model', 'gpt-4o-mini'),
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => ['url' => "data:{$mime};base64,{$base64}"]],
                    ],
                ]],
                'response_format' => ['type' => 'json_object'],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Layanan AI (OpenAI) menolak permintaan, kode '.$response->status().'. Periksa API key dan kuotanya.');
        }

        return (string) $response->json('choices.0.message.content', '');
    }

    private function parseJson(string $text): array
    {
        $text = trim(preg_replace('/^```(json)?|```$/m', '', trim($text)));
        $data = json_decode($text, true);

        if (! is_array($data) || ! isset($data['items']) || ! is_array($data['items'])) {
            throw new RuntimeException('Hasil bacaan AI tidak berbentuk data bahan yang valid. Coba foto yang lebih jelas dan tegak.');
        }

        $items = [];
        foreach ($data['items'] as $item) {
            $nama = trim((string) ($item['nama_bahan'] ?? $item['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $jumlah = $item['jumlah'] ?? 0;
            $jumlah = is_numeric($jumlah) ? $jumlah + 0 : 0;

            $items[] = [
                'nama' => $nama,
                'spesifikasi' => trim((string) ($item['spesifikasi'] ?? '')),
                'jumlah' => floor((float) $jumlah) === (float) $jumlah ? (int) $jumlah : (float) $jumlah,
                'satuan' => trim((string) ($item['satuan'] ?? '')),
            ];
        }

        if ($items === []) {
            throw new RuntimeException('AI tidak menemukan baris bahan pada foto itu. Coba foto yang lebih jelas dan tegak.');
        }

        return [
            'kejuruan' => filled($data['kejuruan'] ?? null) ? trim((string) $data['kejuruan']) : null,
            'program' => filled($data['program'] ?? null) ? trim((string) $data['program']) : null,
            'items' => $items,
        ];
    }
}
