<?php

return [
    /*
     * Pembaca foto surat jalan memakai AI vision lewat HTTP.
     * Isi salah satu API key di .env server agar fitur foto aktif:
     * GEMINI_API_KEY (Google AI Studio) atau OPENAI_API_KEY.
     * Tanpa key, konversi Excel tetap jalan penuh dan halaman foto
     * menampilkan penjelasan kebutuhan key ini.
     */
    'gemini_api_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'openai_api_key' => env('OPENAI_API_KEY'),
    'openai_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
];
