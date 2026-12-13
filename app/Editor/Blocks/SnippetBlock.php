<?php

namespace App\Editor\Blocks;

use App\Editor\BlockType;
use App\Editor\Field;

/**
 * Blok Snippet (tipe "snippet", rilis 146): memanggil sebuah snippet di TENGAH halaman sebagai TAUTAN. Isi snippet tidak disalin; setiap kali
 * halaman tampil, blok ini diganti isi snippet versi terbaru (satu sumber kebenaran): lihat PublicLookup::document, yang membuang blok ini dan
 * menyambung blok-blok snippet di tempatnya. Hanya snippet ONLINE yang tampil di situs; yang offline membuat blok ini kosong.
 *
 * Batasan (dari PublicLookup::document, tidak diubah rilis ini): hanya blok di tingkat atas yang diperluas, dan satu snippet tampil paling
 * banyak sekali per halaman. Snippet tidak boleh memuat snippet lain, jadi blok ini tidak ditawarkan di editor snippet.
 *
 * Di kanvas editor blok ini hanya berupa penanda (judul, status, jumlah blok); isinya disunting di menu Snippet. Untuk MENYALIN isi snippet
 * (tanpa tautan), pakai "Salin dari snippet" di outline.
 */
final class SnippetBlock implements BlockModule
{
    public static function definition(): BlockType
    {
        return new BlockType('snippet', 'Snippet (tautan)', 'puzzle', 'block', [
            Field::select('data.snippet_id', 'Snippet yang dipanggil', self::options(), ''),
        ], defaults: [
            'snippet_id' => '',
        ]);
    }

    public static function placement(): array
    {
        return ['group' => 'Layout', 'root' => true, 'columns' => false];
    }

    /** snippet_id: bilangan bulat positif atau null. Nilai lain dibuang. */
    public static function sanitize(array $data, array $locales): array
    {
        return ['snippet_id' => self::id($data['snippet_id'] ?? null)];
    }

    public static function id(mixed $raw): ?int
    {
        return (is_int($raw) || (is_string($raw) && ctype_digit($raw))) && (int) $raw > 0 ? (int) $raw : null;
    }

    /**
     * Pilihan snippet untuk inspektur: [{value,label}] dengan "belum dipilih" di depan. Dibaca dari basis data; gagal = hanya "belum dipilih"
     * (tidak pernah melempar galat). Registri blok diingat selama proses; setelah snippet dibuat, BlockRegistry::reset() membacanya ulang.
     *
     * @return list<array{value:string,label:string}>
     */
    public static function options(): array
    {
        $out = [['value' => '', 'label' => '— pilih snippet —']];
        try {
            // Model Snippet memakai paket terjemahan; tanpa paket itu (alat uji murni) memuat kelasnya akan fatal, jadi diperiksa dulu.
            // Hanya bila Eloquent sudah menyala (dispatcher terpasang): menyentuh model SEBELUM itu membuat model "booted" tanpa pendengar peristiwa
            // (kunci tidak dinormalkan, pencatatan pemakaian media hilang). Di aplikasi sungguhan dispatcher selalu sudah ada.
            if (trait_exists(\Spatie\Translatable\HasTranslations::class) && class_exists(\App\Models\Snippet::class)
                && \App\Models\Snippet::getEventDispatcher() !== null) {
                foreach (\App\Models\Snippet::query()->orderBy('key')->get(['id', 'key', 'title', 'status']) as $s) {
                    $title = $s->label();
                    $out[] = ['value' => (string) $s->id, 'label' => ($title !== $s->key ? $title . ' (' . $s->key . ')' : $s->key) . ($s->status === 'online' ? '' : ' — offline')];
                }
            }
        } catch (\Throwable) {
            // tabel belum ada / tanpa basis data: hanya pilihan kosong
        }

        return $out;
    }
}
