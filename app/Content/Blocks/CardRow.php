<?php

namespace App\Content\Blocks;

/**
 * Elemen kartu "Baris" (rilis 145, elementType `row`). Murni, tanpa Laravel.
 *
 * Wadah yang menjajarkan beberapa elemen kartu SEJAJAR (menyamping), mis. Ikon + Teks, angka besar + label, Foto Profil + nama.
 * Elemen di dalamnya tetap elemen biasa dengan panel dan fitur penuh masing-masing; Baris hanya mengatur tata letaknya. Melepas satu
 * elemen dari Baris = menghapus elemen itu dari daftar Baris.
 *
 * Bentuk data (tanpa migrasi; elemen lain tidak berubah). Baris satu tingkat saja: Baris tidak boleh memuat Baris.
 *   {id, type:"element", elementType:"row", data:{
 *       items: [{id, type:"element", elementType, data{content, style}, grow?:bool}, ...]   (paling banyak MAX_ITEMS; jenis di ALLOWED)
 *       style: {valign, justify, gap, wrap, width, look, bg, radius, pad, margin}
 *   }}
 *   grow (per item): true = item mengisi sisa lebar baris; kosong / false = selebar isinya (bawaan).
 *
 * Renderer memakai flatten(): daftar elemen sebuah kolom diubah menjadi urutan datar dengan penanda row-open / item-open / item-close /
 * row-close, jadi satu berkas renderer cukup (tanpa berkas bagian tambahan). Semua nilai gaya berasal dari daftar tertutup atau kelas
 * palet yang divalidasi bentuknya; kelas ditulis lengkap supaya terbaca pemindai Tailwind:
 * flex items-start items-center items-end items-baseline justify-start justify-center justify-end justify-between gap-2 gap-3 gap-5
 * flex-nowrap flex-wrap w-full w-fit rounded-md rounded-xl rounded-full px-3 py-1.5 px-4 py-2.5 px-5 py-4 min-w-min shrink-0 flex-1 min-w-[10rem]
 * [&>*]:mb-0!
 */
final class CardRow
{
    public const TYPE = 'row';

    public const MAX_ITEMS = 6;

    /** Jenis elemen yang boleh berada di dalam Baris (bukan Baris, Lipat, Akordeon, Garis pemisah). */
    public const ALLOWED = ['text', 'icon', 'initials', 'profile_photo', 'image', 'button-builder'];

    public const VALIGNS = ['items-start' => 'Atas', 'items-center' => 'Tengah', 'items-end' => 'Bawah', 'items-baseline' => 'Garis dasar teks'];

    public const VALIGN_DEFAULT = 'items-center';

    public const JUSTIFIES = ['' => 'Ikuti kolom', 'justify-start' => 'Kiri', 'justify-center' => 'Tengah', 'justify-end' => 'Kanan', 'justify-between' => 'Tersebar'];

    public const JUSTIFY_DEFAULT = '';

    public const GAPS = ['gap-2' => 'Kecil', 'gap-3' => 'Sedang', 'gap-5' => 'Besar'];

    public const GAP_DEFAULT = 'gap-3';

    public const WRAPS = ['flex-nowrap' => 'Tetap satu baris', 'flex-wrap' => 'Boleh turun'];

    public const WRAP_DEFAULT = 'flex-nowrap';

    public const WIDTHS = ['w-full' => 'Penuh', 'w-fit' => 'Sesuai isi'];

    public const WIDTH_DEFAULT = 'w-full';

    public const LOOKS = ['plain' => 'Polos', 'box' => 'Berlatar'];

    public const LOOK_DEFAULT = 'plain';

    public const RADII = ['rounded-md' => 'Agak bulat', 'rounded-xl' => 'Bulat', 'rounded-full' => 'Pil'];

    public const RADIUS_DEFAULT = 'rounded-xl';

    public const PADS = ['px-3 py-1.5' => 'Kecil', 'px-4 py-2.5' => 'Sedang', 'px-5 py-4' => 'Besar'];

    public const PAD_DEFAULT = 'px-4 py-2.5';

    public const BG_DEFAULT = 'bg-aurum-soft';

    /** Nilai gaya (kunci data.style) yang sudah disaring ke daftar tertutup. */
    public static function style(mixed $style): array
    {
        $s = is_array($style) ? $style : [];
        $pick = static fn (mixed $v, array $allowed, string $d): string => is_string($v) && isset($allowed[$v]) ? $v : $d;

        return [
            'valign' => $pick($s['valign'] ?? null, self::VALIGNS, self::VALIGN_DEFAULT),
            'justify' => $pick($s['justify'] ?? null, self::JUSTIFIES, self::JUSTIFY_DEFAULT),
            'gap' => $pick($s['gap'] ?? null, self::GAPS, self::GAP_DEFAULT),
            'wrap' => $pick($s['wrap'] ?? null, self::WRAPS, self::WRAP_DEFAULT),
            'width' => $pick($s['width'] ?? null, self::WIDTHS, self::WIDTH_DEFAULT),
            'look' => $pick($s['look'] ?? null, self::LOOKS, self::LOOK_DEFAULT),
            'bg' => ImageStyle::paletteClass($s['bg'] ?? null, 'bg', self::BG_DEFAULT),
            'radius' => $pick($s['radius'] ?? null, self::RADII, self::RADIUS_DEFAULT),
            'pad' => $pick($s['pad'] ?? null, self::PADS, self::PAD_DEFAULT),
        ];
    }

    /** Rata horizontal efektif: pilihan Baris, atau (Ikuti kolom) mengikuti rata isi kolom. */
    public static function justify(array $style, string $colAlign): string
    {
        $j = $style['justify'];
        if ($j !== '') {
            return $j;
        }

        return str_contains($colAlign, 'items-center') ? 'justify-center' : (str_contains($colAlign, 'items-end') ? 'justify-end' : 'justify-start');
    }

    /** Kelas pembungkus Baris. */
    public static function rowClass(mixed $style, string $colAlign = ''): string
    {
        $s = self::style($style);
        $parts = ['flex', $s['width'], $s['valign'], self::justify($s, $colAlign), $s['gap'], $s['wrap']];
        if ($s['look'] === 'box') {
            $parts[] = $s['bg'];
            $parts[] = $s['radius'];
            $parts[] = $s['pad'];
        }
        $parts[] = ElementStyle::margin(is_array($style) ? ($style['margin'] ?? null) : null);

        return implode(' ', $parts);
    }

    /**
     * Kelas pembungkus SATU item: teks boleh mengecil dan membungkus per kata tetapi tidak lebih sempit dari kata terpanjangnya (min-w-min; angka besar tidak tertimpa label); elemen berukuran tetap (ikon, foto, inisial, gambar, tombol) tidak
     * boleh terjepit (shrink-0). "Isi sisa" membuat item mengambil sisa lebar (di mode Boleh turun, item turun bila sisa kurang dari 10rem).
     * Jarak bawah elemen di dalam Baris dinolkan: jarak antar item diatur Baris (gap), jarak bawah diatur Baris.
     */
    public static function itemClass(string $elementType, bool $grow, string $wrap): string
    {
        if ($grow) {
            return ($wrap === 'flex-wrap' ? 'min-w-[10rem]' : 'min-w-min') . ' flex-1 [&>*]:mb-0!';
        }

        return ($elementType === 'text' ? 'min-w-min' : 'shrink-0') . ' [&>*]:mb-0!';
    }

    // ------------------------------------------------------------------ untuk renderer

    /**
     * Daftar elemen satu kolom → urutan datar untuk renderer. Elemen biasa lewat apa adanya. Sebuah Baris menjadi:
     *   {elementType:'row-open', row:{class}}, lalu per item {elementType:'item-open', itemClass} + item + {elementType:'item-close'},
     *   lalu {elementType:'row-close'}.
     * Item dengan jenis di luar ALLOWED dibuang (juga Baris di dalam Baris); selebihnya paling banyak MAX_ITEMS. Baris tanpa item tidak dicetak
     * di situs; di editor ($editor) diganti penanda 'row-empty' supaya tetap terlihat.
     *
     * @param  list<mixed>  $children
     * @return list<array<string,mixed>>
     */
    public static function flatten(array $children, string $colAlign = '', bool $editor = false): array
    {
        $out = [];
        foreach ($children as $el) {
            if (! is_array($el)) {
                continue;
            }
            if (($el['elementType'] ?? null) !== self::TYPE) {
                $out[] = $el;

                continue;
            }
            $data = is_array($el['data'] ?? null) ? $el['data'] : [];
            $style = self::style($data['style'] ?? null);
            $items = self::validItems($data['items'] ?? null);
            if ($items === []) {
                if ($editor) {
                    $out[] = ['elementType' => 'row-empty'];
                }

                continue;
            }
            $out[] = ['elementType' => 'row-open', 'id' => $el['id'] ?? '', 'row' => ['class' => self::rowClass($data['style'] ?? null, $colAlign)]];
            foreach ($items as $item) {
                $out[] = ['elementType' => 'item-open', 'itemClass' => self::itemClass((string) $item['elementType'], ($item['grow'] ?? false) === true, $style['wrap'])];
                $out[] = $item;
                $out[] = ['elementType' => 'item-close'];
            }
            $out[] = ['elementType' => 'row-close'];
        }

        return $out;
    }

    /** @return list<array<string,mixed>> item sah: larik, jenis di ALLOWED, paling banyak MAX_ITEMS */
    public static function validItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }
        $out = [];
        foreach (array_values($items) as $it) {
            if (is_array($it) && is_string($it['elementType'] ?? null) && in_array($it['elementType'], self::ALLOWED, true)) {
                $out[] = $it;
            }
            if (count($out) >= self::MAX_ITEMS) {
                break;
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ pembersih (dipanggil saat simpan)

    /**
     * Bersihkan data Baris: item di luar ALLOWED dibuang, paling banyak MAX_ITEMS, tiap item dibersihkan oleh $cleanItem (pembersih elemen kartu
     * biasa, jadi tautan / ikon / alamat gambar di dalam Baris disaring sama seperti di luar), `grow` menjadi bool, gaya Baris disaring.
     *
     * @param  callable(array):array  $cleanItem
     */
    public static function clean(array $data, callable $cleanItem): array
    {
        if (array_key_exists('items', $data)) {
            $items = [];
            foreach (self::validItems($data['items']) as $it) {
                $it = $cleanItem($it);
                $it['type'] = 'element';
                if (array_key_exists('grow', $it)) {
                    $it['grow'] = $it['grow'] === true;
                }
                $items[] = $it;
            }
            $data['items'] = $items;
        }
        if (is_array($data['style'] ?? null)) {
            $clean = self::style($data['style']);
            foreach ($clean as $k => $v) {
                if (array_key_exists($k, $data['style'])) {
                    $data['style'][$k] = $v;
                }
            }
        }

        return $data;
    }
}
