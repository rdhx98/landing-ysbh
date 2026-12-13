<?php

namespace App\Content\Blocks;

/**
 * Gaya gambar bersama (rilis 144). Murni, tanpa Laravel. Dipakai blok Gambar (data.*) DAN elemen Gambar di kartu (data.style.*):
 * kedua panel punya kontrol yang sama, jadi nilai dan aturannya hidup di satu tempat.
 *
 * Semua kunci BARU opsional. Kunci belum ada = tampilan sebelum rilis 144 persis (tidak ada kelas atau markup tambahan).
 * Nilai dari browser TIDAK dicetak apa adanya: tiap nilai dicocokkan ke daftar di bawah (atau pola kelas palet), sisanya jatuh ke bawaan.
 *
 * Ukuran (blok memakai kunci yang sudah ada: width, align, height, max_height; elemen kartu memakai kunci yang sama di data.style)
 *   width       w-full (Penuh, bawaan) | w-3/4 | w-1/2 | w-1/3          (blok juga: w-screen = banner layar penuh)
 *   align       mr-auto Kiri | mx-auto Tengah (bawaan) | ml-auto Kanan  (terlihat bila lebar tidak penuh atau ada lebar maksimum)
 *   max_width   max-w-none Bebas (bawaan) | max-w-xs 20rem | max-w-md 28rem | max-w-xl 36rem | max-w-3xl 48rem | max-w-5xl 64rem
 *   height      h-auto Auto (bawaan) | h-full Penuh (mengisi tinggi kolom) | h-48 | h-72 | h-96 | h-[32rem]   (LayoutStyle::IMAGE_HEIGHT)
 *   max_height  max-h-none Bebas (bawaan) | max-h-64 | max-h-96 | max-h-[32rem] | max-h-[40rem]
 *   ratio       auto Asli (bawaan) | 1/1 | 5/4 | 4/3 | 3/2 | 16/9 | 4/5 | 3/4   (hanya bila Tinggi = Auto)
 * Dekorasi
 *   frame       "" Tanpa (bawaan) | br kanan-bawah | bl kiri-bawah | tr kanan-atas | tl kiri-atas: blok warna di BELAKANG gambar, bergeser ke arah itu
 *   frame_size  sm 12px | md 20px (bawaan) | lg 32px
 *   frame_color bg-{warna palet}
 *   border / border_style / border_color   garis tepi gambar: border-0 (bawaan) | border | border-2 | border-4 | border-8 ; solid | dashed | dotted ; border-{palet}
 * Keterangan (cap_*), dicetak di <figcaption>
 *   cap_font    "" Bawaan (font situs) | font-{nama} dari config('cms.fonts')
 *   cap_size    text-xs Small | text-sm Reguler (bawaan) | text-base Large
 *   cap_style   italic Miring (bawaan; tampilan lama) | not-italic Normal
 *   cap_color   text-{warna palet}, bawaan text-gray-500
 *   cap_pill    sakelar (bawaan mati). Bila menyala: keterangan dibungkus kapsul
 *   cap_pad     sm | md (bawaan) | lg ;  cap_radius  rounded-none | rounded-md | rounded-xl | rounded-full (bawaan)
 *   cap_bg      bg-{palet} (bawaan bg-aurum-soft) ;  cap_border  border-0 (bawaan) | border | border-2 | border-4 ;  cap_border_style ;  cap_border_color
 *
 * Kelas yang harus terbaca pemindai Tailwind (ditulis utuh):
 * w-full w-3/4 w-1/2 w-1/3 mr-auto mx-auto ml-auto max-w-none max-w-xs max-w-md max-w-xl max-w-3xl max-w-5xl
 * h-auto h-full h-48 h-72 h-96 h-[32rem] max-h-none max-h-64 max-h-96 max-h-[32rem] max-h-[40rem] min-h-0 flex-1 flex flex-col relative absolute
 * aspect-square aspect-[5/4] aspect-[4/3] aspect-[3/2] aspect-video aspect-[4/5] aspect-[3/4] object-cover object-contain
 * border-0 border border-2 border-4 border-8 border-solid border-dashed border-dotted
 * text-xs text-sm text-base italic not-italic inline-block px-2 py-0.5 px-3 py-1 px-4 py-1.5 rounded-none rounded-md rounded-xl rounded-full
 */
final class ImageStyle
{
    public const WIDTH_DEFAULT = 'w-full';

    /** Lebar gambar elemen kartu; blok menambah w-screen (lihat BlockRegistry). */
    public const WIDTHS = [
        'w-full' => 'Penuh',
        'w-3/4' => '3/4',
        'w-1/2' => '1/2',
        'w-1/3' => '1/3',
    ];

    public const ALIGN_DEFAULT = 'mx-auto';

    public const ALIGNS = [
        'mr-auto' => 'Kiri',
        'mx-auto' => 'Tengah',
        'ml-auto' => 'Kanan',
    ];

    public const MAX_WIDTH_DEFAULT = 'max-w-none';

    /** Label angka = rem (sama dengan Tinggi di panel). */
    public const MAX_WIDTHS = [
        'max-w-none' => 'Bebas',
        'max-w-xs' => '20',
        'max-w-md' => '28',
        'max-w-xl' => '36',
        'max-w-3xl' => '48',
        'max-w-5xl' => '64',
    ];

    public const MAX_HEIGHT_DEFAULT = 'max-h-none';

    public const MAX_HEIGHTS = [
        'max-h-none' => 'Bebas',
        'max-h-64' => '16rem',
        'max-h-96' => '24rem',
        'max-h-[32rem]' => '32rem',
        'max-h-[40rem]' => '40rem',
    ];

    public const RATIO_DEFAULT = 'auto';

    public const RATIOS = [
        'auto' => 'Asli',
        '1/1' => '1:1',
        '5/4' => '5:4',
        '4/3' => '4:3',
        '3/2' => '3:2',
        '16/9' => '16:9',
        '4/5' => '4:5',
        '3/4' => '3:4',
    ];

    public const RATIO_CLASS = [
        'auto' => '',
        '1/1' => 'aspect-square',
        '5/4' => 'aspect-[5/4]',
        '4/3' => 'aspect-[4/3]',
        '3/2' => 'aspect-[3/2]',
        '16/9' => 'aspect-video',
        '4/5' => 'aspect-[4/5]',
        '3/4' => 'aspect-[3/4]',
    ];

    // ---------------------------------------------------------------------------------------------------------------------
    // Dekorasi: blok warna bergeser (bingkai foto) dan garis tepi
    // ---------------------------------------------------------------------------------------------------------------------

    public const FRAME_DEFAULT = '';

    /** Arah geser blok warna: nilai tersimpan => [judul tombol, simbol]. */
    public const FRAMES = [
        '' => ['Tanpa bingkai', '–'],
        'br' => ['Bergeser ke kanan-bawah', '↘'],
        'bl' => ['Bergeser ke kiri-bawah', '↙'],
        'tr' => ['Bergeser ke kanan-atas', '↗'],
        'tl' => ['Bergeser ke kiri-atas', '↖'],
    ];

    public const FRAME_SIZE_DEFAULT = 'md';

    /** Geseran dalam piksel. */
    public const FRAME_SIZES = ['sm' => 12, 'md' => 20, 'lg' => 32];

    public const FRAME_SIZE_LABELS = ['sm' => 'Kecil', 'md' => 'Sedang', 'lg' => 'Besar'];

    public const FRAME_COLOR_DEFAULT = 'bg-aurum-soft';

    /** sisi yang diberi ruang (padding) => [sisi blok warna yang menempel ke tepi, sisi yang bergeser]. */
    private const FRAME_SIDES = [
        'br' => [['right', 'bottom'], ['left', 'top']],
        'bl' => [['left', 'bottom'], ['right', 'top']],
        'tr' => [['right', 'top'], ['left', 'bottom']],
        'tl' => [['left', 'top'], ['right', 'bottom']],
    ];

    public const BORDER_DEFAULT = 'border-0';

    public const BORDERS = [
        'border-0' => 'Tanpa',
        'border' => '1',
        'border-2' => '2',
        'border-4' => '4',
        'border-8' => '8',
    ];

    public const BORDER_STYLE_DEFAULT = 'border-solid';

    public const BORDER_STYLES = [
        'border-solid' => 'Lurus',
        'border-dashed' => 'Putus-putus',
        'border-dotted' => 'Titik',
    ];

    public const BORDER_COLOR_DEFAULT = 'border-forest';

    // ---------------------------------------------------------------------------------------------------------------------
    // Keterangan (caption)
    // ---------------------------------------------------------------------------------------------------------------------

    public const CAP_SIZE_DEFAULT = 'text-sm';

    public const CAP_SIZES = ['text-xs' => 'Small', 'text-sm' => 'Reguler', 'text-base' => 'Large'];

    public const CAP_STYLE_DEFAULT = 'italic';

    public const CAP_STYLES = ['italic' => 'Miring', 'not-italic' => 'Normal'];

    public const CAP_COLOR_DEFAULT = 'text-gray-500';

    public const CAP_PAD_DEFAULT = 'md';

    public const CAP_PADS = ['sm' => 'px-2 py-0.5', 'md' => 'px-3 py-1', 'lg' => 'px-4 py-1.5'];

    public const CAP_PAD_LABELS = ['sm' => 'Small', 'md' => 'Reguler', 'lg' => 'Large'];

    public const CAP_RADIUS_DEFAULT = 'rounded-full';

    /** [judul, bentuk mini di panel]. */
    public const CAP_RADII = [
        'rounded-none' => ['Siku', 'rounded-none'],
        'rounded-md' => ['Agak Bulat', 'rounded-md'],
        'rounded-xl' => ['Bulat', 'rounded-xl'],
        'rounded-full' => ['Kapsul', 'rounded-full'],
    ];

    public const CAP_BG_DEFAULT = 'bg-aurum-soft';

    public const CAP_BORDER_DEFAULT = 'border-0';

    public const CAP_BORDERS = ['border-0' => 'Tanpa', 'border' => '1', 'border-2' => '2', 'border-4' => '4'];

    // ---------------------------------------------------------------------------------------------------------------------
    // Pembersih nilai
    // ---------------------------------------------------------------------------------------------------------------------

    public static function width(mixed $v, bool $allowScreen = false): string
    {
        if ($allowScreen && $v === 'w-screen') {
            return 'w-screen';
        }

        return self::pick($v, self::WIDTHS, self::WIDTH_DEFAULT);
    }

    public static function align(mixed $v): string
    {
        return self::pick($v, self::ALIGNS, self::ALIGN_DEFAULT);
    }

    public static function maxWidth(mixed $v): string
    {
        return self::pick($v, self::MAX_WIDTHS, self::MAX_WIDTH_DEFAULT);
    }

    public static function maxHeight(mixed $v): string
    {
        return self::pick($v, self::MAX_HEIGHTS, self::MAX_HEIGHT_DEFAULT);
    }

    public static function ratio(mixed $v): string
    {
        return self::pick($v, self::RATIOS, self::RATIO_DEFAULT);
    }

    /** Kelas aspect-* untuk rasio yang sah; '' untuk Asli. */
    public static function ratioClass(mixed $v): string
    {
        return self::RATIO_CLASS[self::ratio($v)];
    }

    /**
     * Kelas letak/lebar kotak gambar (di <figure>). Tanpa pilihan lebar/lebar maksimum, rata tidak dicetak (tampilan lama).
     * $block = true: blok mandiri (boleh w-screen).
     */
    public static function figureBox(array $src, bool $block = false): string
    {
        $width = self::width($src['width'] ?? null, $block);
        $max = self::maxWidth($src['max_width'] ?? null);
        $parts = [$width];
        if ($block) {
            $parts[] = self::pick($src['align'] ?? null, self::ALIGNS, self::ALIGN_DEFAULT);
        } elseif ($width !== self::WIDTH_DEFAULT || $max !== self::MAX_WIDTH_DEFAULT) {
            $parts[] = self::align($src['align'] ?? null);
        }
        if ($max !== self::MAX_WIDTH_DEFAULT) {
            $parts[] = $max;
        }

        return implode(' ', $parts);
    }

    /**
     * Blok warna bergeser di belakang gambar. null bila Tanpa.
     *  - pad:  gaya (ruang) untuk pembungkus luar, supaya blok warna yang menonjol tetap di dalam kolom
     *  - deco: gaya posisi blok warna (absolute) di pembungkus luar
     *  - color: kelas bg-*
     * Angka hanya dari FRAME_SIZES (bilangan bulat tetap), jadi aman dicetak ke atribut style.
     *
     * @return array{pad:string,deco:string,color:string,dir:string,px:int}|null
     */
    public static function frame(array $src): ?array
    {
        $dir = is_string($src['frame'] ?? null) ? $src['frame'] : '';
        if ($dir === '' || ! isset(self::FRAME_SIDES[$dir])) {
            return null;
        }
        $sizeKey = is_string($src['frame_size'] ?? null) && isset(self::FRAME_SIZES[$src['frame_size']]) ? $src['frame_size'] : self::FRAME_SIZE_DEFAULT;
        $px = self::FRAME_SIZES[$sizeKey];
        [$padSides, $offSides] = self::FRAME_SIDES[$dir];

        $pad = [];
        foreach ($padSides as $s) {
            $pad[] = 'padding-' . $s . ':' . $px . 'px';
        }
        // blok warna menempel ke dua sisi pembungkus, dan menjauh $px dari dua sisi lainnya
        $deco = [];
        foreach ($offSides as $s) {
            $deco[] = $s . ':' . $px . 'px';
        }
        foreach ($padSides as $s) {
            $deco[] = $s . ':0';
        }

        return [
            'pad' => implode(';', $pad),
            'deco' => implode(';', $deco),
            'color' => self::paletteClass($src['frame_color'] ?? null, 'bg', self::FRAME_COLOR_DEFAULT),
            'dir' => $dir,
            'px' => $px,
        ];
    }

    /** Kelas garis tepi gambar ("border-4 border-solid border-forest"); '' bila Tanpa. */
    public static function border(array $src): string
    {
        $w = self::pick($src['border'] ?? null, self::BORDERS, self::BORDER_DEFAULT);
        if ($w === self::BORDER_DEFAULT) {
            return '';
        }

        return implode(' ', [
            $w,
            self::pick($src['border_style'] ?? null, self::BORDER_STYLES, self::BORDER_STYLE_DEFAULT),
            self::paletteClass($src['border_color'] ?? null, 'border', self::BORDER_COLOR_DEFAULT),
        ]);
    }

    /**
     * Kelas keterangan. text = untuk <figcaption>; pill = untuk <span> kapsul di dalamnya ('' bila bukan kapsul).
     * Font: "" = font situs; selain itu harus ada di config('cms.fonts') bila config itu ada.
     *
     * @return array{text:string,pill:string,pilled:bool}
     */
    public static function caption(array $src, ?array $fonts = null): array
    {
        $font = '';
        $f = $src['cap_font'] ?? null;
        if (is_string($f) && preg_match('/^font-[a-z0-9-]+$/D', $f) === 1) {
            $font = ($fonts === null || $fonts === [] || isset($fonts[$f])) ? $f : '';
        }
        // Urutan = urutan kelas keterangan sebelum rilis 144 ("text-sm leading-relaxed text-gray-500 italic"), supaya keluaran bawaan tidak berubah
        $text = array_filter([
            $font,
            self::pick($src['cap_size'] ?? null, self::CAP_SIZES, self::CAP_SIZE_DEFAULT),
            'leading-relaxed',
            self::paletteClass($src['cap_color'] ?? null, 'text', self::CAP_COLOR_DEFAULT),
            self::pick($src['cap_style'] ?? null, self::CAP_STYLES, self::CAP_STYLE_DEFAULT),
        ], fn ($c) => $c !== '');

        $pilled = LayoutStyle::flag($src['cap_pill'] ?? null, false);
        $pill = '';
        if ($pilled) {
            $padKey = is_string($src['cap_pad'] ?? null) && isset(self::CAP_PADS[$src['cap_pad']]) ? $src['cap_pad'] : self::CAP_PAD_DEFAULT;
            $bw = self::pick($src['cap_border'] ?? null, self::CAP_BORDERS, self::CAP_BORDER_DEFAULT);
            $pillParts = [
                'inline-block',
                self::CAP_PADS[$padKey],
                self::pick($src['cap_radius'] ?? null, self::CAP_RADII, self::CAP_RADIUS_DEFAULT),
                self::paletteClass($src['cap_bg'] ?? null, 'bg', self::CAP_BG_DEFAULT),
            ];
            if ($bw !== self::CAP_BORDER_DEFAULT) {
                $pillParts[] = $bw;
                $pillParts[] = self::pick($src['cap_border_style'] ?? null, self::BORDER_STYLES, self::BORDER_STYLE_DEFAULT);
                $pillParts[] = self::paletteClass($src['cap_border_color'] ?? null, 'border', self::BORDER_COLOR_DEFAULT);
            }
            $pill = implode(' ', $pillParts);
        }

        return ['text' => implode(' ', $text), 'pill' => $pill, 'pilled' => $pilled];
    }

    /**
     * Kelas warna dari palet ("bg-forest", "border-aurum-soft", "text-ink"). Nama slot palet bebas (termasuk "custom-1"), jadi yang dicek
     * bentuknya: awalan yang diminta + huruf kecil/angka/strip; selain itu bawaan. Kelas yang dicetak tetap terbaca pemindai Tailwind
     * lewat daftar palet (opsional/palette-safelist), sama dengan pemilih warna lain.
     */
    public static function paletteClass(mixed $v, string $prefix, string $default): string
    {
        return is_string($v) && preg_match('/^' . preg_quote($prefix, '/') . '-[a-z0-9]+(?:-[a-z0-9]+)*(?:\/\d{1,3})?$/D', $v) === 1 ? $v : $default;
    }

    /** @param array<string,mixed> $allowed kunci = nilai sah */
    private static function pick(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && isset($allowed[$value]) ? $value : $default;
    }
}
