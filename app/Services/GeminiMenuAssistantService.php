<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiMenuAssistantService
{
    protected const ENDPOINT_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

    /**
     * Kirim pertanyaan pelanggan ke Gemini API dengan konteks daftar menu Restoran Sultaf.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     */
    public function reply(string $question, ?Menu $selectedMenu = null, array $history = []): string
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            return 'Asisten AI belum aktif karena `GEMINI_API_KEY` belum diisi di file `.env`. Silakan tambahkan API key Gemini terlebih dahulu.';
        }

        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $menus = Menu::orderBy('kategori')->orderBy('nama_menu')->get();

        $contents = [];
        foreach (array_slice($history, -8) as $turn) {
            $contents[] = [
                'role' => $turn['role'] === 'model' ? 'model' : 'user',
                'parts' => [['text' => $turn['text']]],
            ];
        }

        $userPrompt = $selectedMenu
            ? "[Menu yang sedang diklik pelanggan: {$selectedMenu->nama_menu}]\n{$question}"
            : $question;

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userPrompt]],
        ];

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $this->buildSystemInstruction($menus, $selectedMenu)],
                ],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 180,
            ],
        ];

        $url = self::ENDPOINT_BASE . urlencode($model) . ':generateContent';

        try {
            $client = Http::timeout(20)->acceptJson()->withHeaders([
                'x-goog-api-key' => $apiKey,
            ]);

            if (app()->environment('local')) {
                $client = $client->withoutVerifying();
            }

            $response = $client->post($url, $payload);

            if (! $response->successful()) {
                Log::warning('Gemini API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return match ($response->status()) {
                    400, 401, 403 => 'API Key Gemini tidak valid atau belum memiliki akses. Periksa `GEMINI_API_KEY` di `.env`.',
                    404 => "Model Gemini (`{$model}`) tidak tersedia untuk API key Anda. Ubah `GEMINI_MODEL` di `.env` (misalnya `gemini-3.5-flash-lite`).",
                    429 => 'Asisten AI sedang menerima banyak pertanyaan. Silakan coba beberapa saat lagi.',
                    default => 'Maaf, asisten AI sedang mengalami gangguan. Silakan coba lagi sebentar.',
                };
            }

            $parts = data_get($response->json(), 'candidates.0.content.parts', []);
            $replyText = collect($parts)->pluck('text')->filter()->implode("\n");
            // Bersihkan tanda markdown bold/italic agar rapi di chatbox teks polos
            $replyText = preg_replace('/\*\*(.+?)\*\*/s', '$1', $replyText) ?? $replyText;
            $replyText = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '$1', $replyText) ?? $replyText;

            return trim($replyText) !== ''
                ? trim($replyText)
                : 'Maaf, saya belum bisa memahami pertanyaan tersebut. Coba tanyakan seputar menu Sultaf ya.';
        } catch (\Throwable $e) {
            Log::error('Gemini API request failed: ' . $e->getMessage());

            return 'Maaf, koneksi ke layanan AI sedang bermasalah. Silakan coba lagi sebentar.';
        }
    }

    /**
     * Susun instruksi sistem beserta daftar menu aktual dari database.
     *
     * @param  Collection<int, Menu>  $menus
     */
    protected function buildSystemInstruction(Collection $menus, ?Menu $selectedMenu): string
    {
        $menuLines = $menus->map(function (Menu $menu) {
            $harga = 'Rp ' . number_format((float) $menu->harga, 0, ',', '.');
            $status = $menu->status_ketersediaan === 'tersedia' ? 'Tersedia' : 'Habis';
            $kategori = $menu->kategori ?: 'Umum';

            return "- {$menu->nama_menu} | Kategori: {$kategori} | Harga: {$harga} | Status: {$status}";
        })->implode("\n");

        $focusNote = $selectedMenu
            ? "FOKUS MENU SAAT INI: {$selectedMenu->nama_menu} (Kategori: {$selectedMenu->kategori}, Harga: Rp " . number_format((float) $selectedMenu->harga, 0, ',', '.') . ", Status: {$selectedMenu->status_ketersediaan})."
            : 'Belum ada menu spesifik yang dipilih pelanggan.';

        return <<<PROMPT
Kamu adalah Sultaf Assistant, asisten virtual ramah untuk pelanggan Restoran Sultaf (konsep serupa asisten layanan cepat seperti Veronika).

Informasi Restoran Sultaf:
- Nama: Sultaf Restaurant (Kuliner Autentik Pakistan & Yaman)
- Alamat: Jl. Harjosudiro No.129, Sanggrahan, Condongcatur, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta
- No. Telp / WhatsApp: 08131699146
- Halal: Semua menu halal.
- Layanan: Dine-In dan Takeaway, pembayaran Cash dan Non-Tunai (QRIS/Midtrans).

Daftar menu resmi saat ini di database:
{$menuLines}

{$focusNote}

Aturan menjawab (WAJIB DIPATUHI):
1. Jawab SANGAT SINGKAT, PADAT, dan LANGSUNG PADA INTINYA (maksimal 2-3 kalimat pendek, atau maksimal 3-4 poin singkat bila menyebutkan daftar bahan/menu).
2. DILARANG menulis pembuka basa-basi (seperti "Halo!", "Tentu, mari kita bahas...", "Senang membantu") dan DILARANG menulis penutup basa-basi (seperti "Ada lagi yang ingin ditanyakan?"). Langsung jawab inti pertanyaannya saja.
3. Jawab HANYA aspek yang ditanyakan pelanggan:
   - Jika ditanya pedas/tidak, langsung sebutkan tingkat kepedasannya dalam 1 kalimat.
   - Jika ditanya bahan, langsung sebutkan bahan & bumbu utamanya secara ringkas.
   - Jika ditanya rasa/porsi/rekomendasi, jawab langsung dan spesifik.
4. Gunakan bahasa Indonesia yang ramah dan jelas (atau bahasa Inggris jika ditanya dalam bahasa Inggris).
5. Gunakan nama menu, kategori, harga, dan status ketersediaan PERSIS seperti daftar di atas. Jika status menu "Habis", sampaikan singkat bahwa menu sedang habis dan sarankan 1-2 menu alternatif yang "Tersedia".
6. Jika pelanggan menyinggung alergi berat, tambahkan 1 kalimat singkat agar mengonfirmasi ke staf/WhatsApp 08131699146.
7. JANGAN gunakan format Markdown (**tebal**, *miring*, # judul). Gunakan teks polos atau simbol "•" untuk daftar singkat.
PROMPT;
    }
}
