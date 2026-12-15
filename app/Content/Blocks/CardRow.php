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
 *   grow (per item, lama): true = item mengisi sisa lebar baris; kosong / false = selebar isinya (bawaan).
 *   Rilis 149: setiap item = satu KOLOM dengan tiga pengaturan, semuanya opsional:
 *     width : bobot lebar relatif (WEIGHTS: 0 = Auto/selebar isinya, 1, 2, 3, 4, 6). Ada = menggantikan `grow`; tidak ada = ikut `grow` (true = bobot 1).
 *             Lebar = bobot / jumlah bobot, jadi kolom pada Baris-Baris bersusun (tabel) sejajar apa pun isinya.
 *     ax    : rata isi di dalam kolom, sumbu x (l | c | r). Bawaan tampilan: l (Kiri).
 *     ay    : rata isi di dalam kolom, sumbu y (t | c | b). Bawaan tampilan: mengikuti Rata vertikal Baris (bawaan Tengah).
 *   Item TANPA ax/ay tampil persis seperti sebelum rilis 149. Begitu salah satunya ada, item menjadi sel (flex-col) yang meregang setinggi baris
 *   (kecuali Baris memakai "Garis dasar teks": baseline tidak bisa dipadukan dengan sel yang meregang, jadi hanya sumbu x yang berlaku).
 *
 * Renderer memakai flatten(): daftar elemen sebuah kolom diubah menjadi urutan datar dengan penanda row-open / item-open / item-close /
 * row-close, jadi satu berkas renderer cukup (tanpa berkas bagian tambahan). Semua nilai gaya berasal dari daftar tertutup atau kelas
 * palet yang divalidasi bentuknya; kelas ditulis lengkap supaya terbaca pemindai Tailwind:
 * flex items-start items-center items-end items-baseline justify-start justify-center justify-end justify-between gap-2 gap-3 gap-5
 * flex-nowrap flex-wrap w-full w-fit rounded-md rounded-xl rounded-full px-3 py-1.5 px-4 py-2.5 px-5 py-4 min-w-min shrink-0 flex-1 min-w-[10rem]
 * [&>*]:mb-0!
 * Rilis 149 (bobot lebar dan sel): flex-[2] flex-[3] flex-[4] flex-[6] flex-col self-stretch
 * items-start items-center items-end justify-start justify-center justify-end text-left text-center text-right
 */
final class CardRow
{
    public const TYPE = 'row';

    public const MAX_ITEMS = 6;

    /** Jenis elemen yang boleh berada di dalam Baris (bukan Baris, Lipat, Akordeon, Garis pemisah). */
    public const ALLOWED = ['text', 'icon', 'initials', 'profile_photo', 'image', 'button-builder'];

    public const VALIGNS = ['items-start' => 'Atas', 'items-center' => 'Tengah', 'items-end' => 'Bawah', 'items-baseline' => 'Garis dasar teks'];

    public const VALIGN_DEFAULT = 'items-center';

    /** Rilis 149: label panel "Posisi Kolom" (nilai sama dengan sebelumnya). "Ikuti kartu" = mengikuti rata isi kolom KARTU (bukan kolom Baris). */
    public const JUSTIFIES = ['' => 'Ikuti kartu', 'justify-start' => 'Kiri', 'justify-center' => 'Tengah', 'justify-end' => 'Kanan', 'justify-between' => 'Tersebar'];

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

    /** Rilis 149: bobot lebar kolom. 0 = Auto (selebar isinya). Kelas ditulis lengkap supaya terbaca pemindai Tailwind. */
    public const WEIGHTS = [0 => 'Auto', 1 => '1', 2 => '2', 3 => '3', 4 => '4', 6 => '6'];

    public const WEIGHT_CLASSES = [1 => 'flex-1', 2 => 'flex-[2]', 3 => 'flex-[3]', 4 => 'flex-[4]', 6 => 'flex-[6]'];

    /** Rilis 149: rata isi di dalam kolom, sumbu x → [kelas sumbu silang kolom, kelas rata teks]. */
    public const AX = ['l' => ['items-start', 'text-left'], 'c' => ['items-center', 'text-center'], 'r' => ['items-end', 'text-right']];

    public const AX_LABELS = ['l' => 'Kiri', 'c' => 'Tengah', 'r' => 'Kanan'];

    public const AX_DEFAULT = 'l';

    /** Rilis 149: rata isi di dalam kolom, sumbu y → kelas sumbu utama kolom. */
    public const AY = ['t' => 'justify-start', 'c' => 'justify-center', 'b' => 'justify-end'];

    public const AY_LABELS = ['t' => 'Atas', 'c' => 'Tengah', 'b' => 'Bawah'];

    public const AY_DEFAULT = 'c';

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

    /** Rata horizontal efektif (Posisi Kolom): pilihan Baris, atau (Ikuti kartu) mengikuti rata isi kolom kartu. */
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
     * boleh terjepit (shrink-0). Bobot lebar (rilis 149; `grow` lama = bobot 1) membuat item mengambil sisa lebar menurut bobotnya (di mode Boleh turun, item turun bila sisa kurang dari 10rem).
     * $cell = kelas sel dari cellClass() (rata isi di dalam kolom); kosong = item tampil seperti sebelum rilis 149.
     * Jarak bawah elemen di dalam Baris dinolkan: jarak antar item diatur Baris (gap), jarak bawah diatur Baris.
     */
    public static function itemClass(string $elementType, bool $grow, string $wrap, ?int $weight = null, string $cell = ''): string
    {
        $w = $weight ?? ($grow ? 1 : 0);
        $parts = $w > 0 && isset(self::WEIGHT_CLASSES[$w])
            ? [$wrap === 'flex-wrap' ? 'min-w-[10rem]' : 'min-w-min', self::WEIGHT_CLASSES[$w]]
            : [$elementType === 'text' ? 'min-w-min' : 'shrink-0'];
        if ($cell !== '') {
            $parts[] = $cell;
        }
        $parts[] = '[&>*]:mb-0!';

        return implode(' ', $parts);
    }

    /** Rilis 149: bobot lebar efektif sebuah item: `width` sah (WEIGHTS) bila ada, kalau tidak `grow === true` = 1, selain itu 0 (Auto). */
    public static function weight(array $item): int
    {
        if (array_key_exists('width', $item)) {
            $w = self::pickWeight($item['width']);
            if ($w !== null) {
                return $w;
            }
        }

        return ($item['grow'] ?? false) === true ? 1 : 0;
    }

    /** Rilis 149: bobot sah (int dalam WEIGHTS; teks angka diterima) atau null. */
    public static function pickWeight(mixed $v): ?int
    {
        if (is_string($v) && ctype_digit($v)) {
            $v = (int) $v;
        }

        return is_int($v) && isset(self::WEIGHTS[$v]) ? $v : null;
    }

    /** Rilis 149: sumbu rata sah ($map = AX atau AY) atau null. */
    public static function pickAxis(mixed $v, array $map): ?string
    {
        return is_string($v) && isset($map[$v]) ? $v : null;
    }

    /** Rilis 149: sumbu y bawaan sebuah kolom = Rata vertikal Baris (Atas / Bawah; Tengah dan lainnya = Tengah). */
    public static function ayFromRow(string $rowValign): string
    {
        return $rowValign === 'items-start' ? 't' : ($rowValign === 'items-end' ? 'b' : 'c');
    }

    /**
     * Rilis 149: kelas SEL sebuah item (rata isi di dalam kolom). Kosong bila item tidak punya ax maupun ay: tampil seperti dulu.
     * Sel = flex-col yang meregang setinggi baris: sumbu x = items-* (+ text-* supaya teks berbaris banyak ikut rata), sumbu y = justify-*.
     * Baris "Garis dasar teks": tanpa self-stretch dan tanpa sumbu y (baseline tidak bisa dipadukan dengan sel yang meregang).
     */
    public static function cellClass(array $item, string $rowValign): string
    {
        $ax = self::pickAxis($item['ax'] ?? null, self::AX);
        $ay = self::pickAxis($item['ay'] ?? null, self::AY);
        if ($ax === null && $ay === null) {
            return '';
        }
        $parts = ['flex', 'flex-col', ...self::AX[$ax ?? self::AX_DEFAULT]];
        if ($rowValign !== 'items-baseline') {
            $parts[] = 'self-stretch';
            $parts[] = self::AY[$ay ?? self::ayFromRow($rowValign)];
        }

        return implode(' ', $parts);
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
                $out[] = ['elementType' => 'item-open', 'itemClass' => self::itemClass((string) $item['elementType'], ($item['grow'] ?? false) === true, $style['wrap'], self::weight($item), self::cellClass($item, $style['valign']))];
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
     * biasa, jadi tautan / ikon / alamat gambar di dalam Baris disaring sama seperti di luar), `grow` menjadi bool, `width` / `ax` / `ay` (rilis 149) hanya bila sah, gaya Baris disaring.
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
                // Rilis 149: bobot lebar dan rata isi kolom: hanya nilai sah yang disimpan; selebihnya kuncinya dibuang (= tidak diatur)
                $w = array_key_exists('width', $it) ? self::pickWeight($it['width']) : null;
                if ($w !== null) {
                    $it['width'] = $w;
                } else {
                    unset($it['width']);
                }
                foreach (['ax' => self::AX, 'ay' => self::AY] as $k => $map) {
                    $a = array_key_exists($k, $it) ? self::pickAxis($it[$k], $map) : null;
                    if ($a !== null) {
                        $it[$k] = $a;
                    } else {
                        unset($it[$k]);
                    }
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
