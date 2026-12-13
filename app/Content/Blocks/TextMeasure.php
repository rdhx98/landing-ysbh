<?php

namespace App\Content\Blocks;

/**
 * Lebar Teks blok Judul dan Paragraf (rilis 129). Murni, tanpa Laravel.
 *
 * Sama dengan "Lebar Teks" elemen Teks di kartu (rilis 127): `data.measure` = '' (Penuh, bawaan; tampilan lama utuh) | max-w-[75ch] | max-w-[60ch] | max-w-[45ch].
 * Kotak yang menyempit diletakkan oleh `data.measure_pos` = '' (ikuti: Judul mengikuti rata teksnya, Paragraf rata kiri) | left | center | right.
 *
 * Dicetak oleh PEMBUNGKUS blok (seperti LineHeight dan Align), jadi berkas renderer Judul/Paragraf milik proyek TIDAK perlu diubah:
 *   - blok tingkat atas: <div> di dalam pembungkus sections.blade.php (max-w-7xl ada di pembungkus luar; kelas ini tidak boleh ikut ke sana);
 *   - anak di dalam kolom: kelas pada pembungkus anak (LayoutStyle::columnChildClass).
 * Nilai di luar daftar dibuang, karena dicetak ke atribut class.
 *
 * Rilis 144: JUDUL memakai lebar tetap (rem), bukan ch. Satuan ch dihitung dari font PEMBUNGKUS (teks isi, sekitar 16px), bukan dari font judul,
 * sehingga "Lebar" 75ch selalu sekitar 700 px (kurang dari 60% kanvas 1200 px) berapa pun ukuran judulnya, dan judul besar terbungkus terlalu
 * cepat. Nilai tersimpan TIDAK berubah (max-w-[75ch] dst.); hanya kelas yang dicetak untuk Judul: Lebar = 56rem (896 px), Sedang = 42rem
 * (672 px), Sempit = 32rem (512 px). Paragraf tetap memakai ch (ukuran teksnya sama dengan pembungkus, jadi ch memang tepat).
 *
 * Kelas ditulis lengkap di bawah supaya terbaca pemindai Tailwind: max-w-[75ch] max-w-[60ch] max-w-[45ch] max-w-4xl max-w-2xl max-w-lg mx-auto ml-auto
 */
final class TextMeasure
{
    public const TYPES = ['heading', 'paragraph'];

    public const POSITIONS = ['' => 'Ikuti', 'left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'];

    private const POS_CLASS = ['center' => 'mx-auto', 'right' => 'ml-auto'];

    /** Judul (rilis 144): nilai tersimpan => kelas lebar tetap yang dicetak. */
    public const HEADING_WIDTH = [
        'max-w-[75ch]' => 'max-w-4xl',
        'max-w-[60ch]' => 'max-w-2xl',
        'max-w-[45ch]' => 'max-w-lg',
    ];

    public static function appliesTo(?string $type): bool
    {
        return in_array(str_replace('_', '-', strtolower((string) $type)), self::TYPES, true);
    }

    /** Batas lebar yang sah, atau '' (Penuh / tidak dikenal). */
    public static function measure(mixed $value): string
    {
        return is_string($value) && $value !== '' && isset(ElementStyle::MEASURES[$value]) ? $value : '';
    }

    public static function position(mixed $value): string
    {
        return is_string($value) && isset(self::POSITIONS[$value]) ? $value : '';
    }

    /** Kelas kotak teks untuk satu blok; '' bila bukan Judul/Paragraf, atau Penuh. */
    public static function wrapperClass(array $block): string
    {
        if (! self::appliesTo($block['type'] ?? '')) {
            return '';
        }
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
        $measure = self::measure($data['measure'] ?? null);
        if ($measure === '') {
            return '';
        }
        $pos = self::position($data['measure_pos'] ?? null);
        if ($pos === '' && Align::appliesTo($block['type'] ?? '')) {
            $pos = Align::valid($data['align'] ?? null);   // Judul: kotak mengikuti rata teksnya
        }

        if (str_replace('_', '-', strtolower((string) ($block['type'] ?? ''))) === 'heading') {
            $measure = self::HEADING_WIDTH[$measure] ?? $measure;
        }

        return trim($measure . ' ' . (self::POS_CLASS[$pos] ?? ''));
    }
}
