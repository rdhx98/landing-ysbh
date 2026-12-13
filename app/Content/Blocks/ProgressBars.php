<?php

namespace App\Content\Blocks;

/**
 * Elemen kartu "Bilah Progres" (rilis 145, elementType `progress`). Murni, tanpa Laravel.
 *
 * Diagram bilah mendatar sederhana: tiap baris = label + angka + satu bilah berwarna. Dipakai untuk membandingkan beberapa angka
 * (mis. 1.170 / 326 / 65 kasus per 100.000 penduduk) atau menunjukkan kemajuan (mis. 40 dari 100).
 *
 * Data (tanpa migrasi; elemen lain tidak berubah):
 *   data.content.title / note : judul di atas dan catatan sumber di bawah, per bahasa ({id,en}); boleh kosong
 *   data.items[]              : {id, label{id,en}, value (angka), shown{id,en} (teks angka yang ditampilkan, opsional), color (bg-… palet)}
 *   data.style.scale          : auto (angka terbesar = bilah penuh) | percent (0 sampai 100) | max (maksimum diisi sendiri, style.max)
 *   data.style.layout         : atas (label dan angka di atas bilah) | samping (label, bilah, angka sebaris)
 *   data.style.height / radius / track / gap / size / font / value_size / label_color / value_color / margin
 *
 * Keamanan: lebar bilah dihitung di sini sebagai angka (2 desimal) dan hanya angka itu yang masuk atribut style; semua nilai lain berasal
 * dari daftar tertutup atau kelas palet yang divalidasi bentuknya. Teks (label, angka, judul, catatan) dicetak ter-escape oleh Blade.
 *
 * Kelas ditulis lengkap supaya terbaca pemindai Tailwind:
 * h-2 h-3 h-5 h-8 rounded-full rounded-md rounded-none gap-3 gap-4 gap-6 text-[13px] text-[15px] text-[18px] text-[22px] text-[28px]
 * grid grid-cols-[minmax(0,1fr)_auto] grid-cols-[minmax(5rem,30%)_minmax(0,1fr)_auto] col-span-2 col-start-2 col-start-3 row-start-1
 * items-baseline items-center gap-x-3 gap-y-1.5 overflow-hidden h-full w-full min-w-0 font-bold leading-[1.4] text-[17px] text-[14px] leading-[1.55]
 */
final class ProgressBars
{
    public const TYPE = 'progress';

    public const MAX_ITEMS = 12;

    public const LABEL_MAX = 80;

    public const SHOWN_MAX = 24;

    public const TITLE_MAX = 120;

    public const NOTE_MAX = 240;

    /** Batas atas angka yang diterima (menjaga perhitungan tetap waras). */
    public const VALUE_LIMIT = 1.0e12;

    public const SCALES = ['auto' => 'Otomatis', 'percent' => 'Persen', 'max' => 'Maksimum sendiri'];

    public const SCALE_DEFAULT = 'auto';

    public const LAYOUTS = ['atas' => 'Label di atas', 'samping' => 'Label di samping'];

    public const LAYOUT_DEFAULT = 'atas';

    public const HEIGHTS = ['h-2' => 'Tipis', 'h-3' => 'Sedang', 'h-5' => 'Tebal', 'h-8' => 'Sangat tebal'];

    public const HEIGHT_DEFAULT = 'h-3';

    public const RADII = ['rounded-full' => 'Bulat', 'rounded-md' => 'Agak bulat', 'rounded-none' => 'Siku'];

    public const RADIUS_DEFAULT = 'rounded-full';

    public const GAPS = ['gap-3' => 'Rapat', 'gap-4' => 'Sedang', 'gap-6' => 'Lega'];

    public const GAP_DEFAULT = 'gap-4';

    public const SIZES = ['text-[13px]' => 'S', 'text-[15px]' => 'R', 'text-[18px]' => 'L'];

    public const SIZE_DEFAULT = 'text-[15px]';

    public const VALUE_SIZES = ['text-[18px]' => 'S', 'text-[22px]' => 'R', 'text-[28px]' => 'L'];

    public const VALUE_SIZE_DEFAULT = 'text-[22px]';

    public const BAR_COLOR_DEFAULT = 'bg-forest';

    public const TRACK_DEFAULT = 'bg-gray-200';

    public const LABEL_COLOR_DEFAULT = 'text-ink-soft';

    public const VALUE_COLOR_DEFAULT = 'text-forest';

    public const FONT_DEFAULT = 'font-fraunces';

    /** Isi satu item baru (urutan sama dengan keluaran clean()). */
    public static function itemDefaults(): array
    {
        return ['id' => '@id', 'label' => '@locales', 'value' => '', 'shown' => '@locales', 'color' => self::BAR_COLOR_DEFAULT];
    }

    // ------------------------------------------------------------------ angka

    /** Angka dari isian ("1170", 1170, "12,5", " 40 "): float 0..VALUE_LIMIT, atau null bila kosong / bukan angka / negatif. */
    public static function number(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            $f = (float) $v;
        } elseif (is_string($v) && trim($v) !== '') {
            $s = str_replace(',', '.', trim($v));
            if (preg_match('/^\d{1,15}(?:\.\d{1,6})?$/D', $s) !== 1) {
                return null;
            }
            $f = (float) $s;
        } else {
            return null;
        }

        return is_finite($f) && $f >= 0 && $f <= self::VALUE_LIMIT ? $f : null;
    }

    /** Angka untuk dibaca: pemisah ribuan menurut bahasa (id: 1.170, bahasa lain: 1,170), paling banyak 2 desimal. */
    public static function format(float $v, string $lang): string
    {
        $id = $lang === 'id';
        $dec = abs($v - round($v)) < 0.005 ? 0 : 2;
        $out = number_format($v, $dec, $id ? ',' : '.', $id ? '.' : ',');
        if ($dec === 2) {
            $out = rtrim(rtrim($out, '0'), $id ? ',' : '.');
        }

        return $out;
    }

    /** Teks satu bahasa dari peta {id,en} (atau string): bahasa diminta, lalu id, lalu bahasa mana pun yang terisi. */
    public static function pick(mixed $v, string $lang): string
    {
        if (is_string($v)) {
            return trim($v);
        }
        if (! is_array($v)) {
            return '';
        }
        foreach ([$lang, 'id'] as $k) {
            if (isset($v[$k]) && is_string($v[$k]) && trim($v[$k]) !== '') {
                return trim($v[$k]);
            }
        }
        foreach ($v as $x) {
            if (is_string($x) && trim($x) !== '') {
                return trim($x);
            }
        }

        return '';
    }

    // ------------------------------------------------------------------ tampilan

    /**
     * Semua yang dibutuhkan renderer, siap cetak.
     *
     * @return array{rows: list<array{label:string,shown:string,width:string,color:string}>, title:string, note:string, list:string, row:string,
     *               label:string, value:string, bar:string, track:string, fill:string, titleClass:string, noteClass:string, margin:string, layout:string}
     */
    public static function view(array $data, string $lang): array
    {
        $style = is_array($data['style'] ?? null) ? $data['style'] : [];
        $content = is_array($data['content'] ?? null) ? $data['content'] : [];
        $items = is_array($data['items'] ?? null) ? array_slice(array_values($data['items']), 0, self::MAX_ITEMS) : [];

        $scale = self::pick2($style['scale'] ?? null, self::SCALES, self::SCALE_DEFAULT);
        $layout = self::pick2($style['layout'] ?? null, self::LAYOUTS, self::LAYOUT_DEFAULT);

        $parsed = [];
        foreach ($items as $it) {
            if (! is_array($it)) {
                continue;
            }
            $label = self::pick($it['label'] ?? null, $lang);
            $shown = self::pick($it['shown'] ?? null, $lang);
            $value = self::number($it['value'] ?? null);
            if ($label === '' && $shown === '' && $value === null) {
                continue; // item kosong tidak dirender (tidak ada isi palsu)
            }
            $parsed[] = [
                'label' => $label,
                'shown' => $shown,
                'value' => $value,
                'color' => ImageStyle::paletteClass($it['color'] ?? null, 'bg', self::BAR_COLOR_DEFAULT),
            ];
        }

        $max = 100.0;
        if ($scale === 'auto' || ($scale === 'max' && (self::number($style['max'] ?? null) ?? 0.0) <= 0)) {
            $max = 0.0;
            foreach ($parsed as $p) {
                $max = max($max, $p['value'] ?? 0.0);
            }
        } elseif ($scale === 'max') {
            $max = (float) self::number($style['max'] ?? null);
        }

        $rows = [];
        foreach ($parsed as $p) {
            $v = $p['value'] ?? 0.0;
            $w = $max > 0 ? min(100.0, $v / $max * 100) : 0.0;
            if ($v > 0 && $w < 1) {
                $w = 1.0; // angka kecil tetap tampak sebagai garis tipis
            }
            $shown = $p['shown'];
            if ($shown === '' && $p['value'] !== null) {
                $shown = self::format($p['value'], $lang) . ($scale === 'percent' ? '%' : '');
            }
            $rows[] = [
                'label' => $p['label'],
                'shown' => $shown,
                'width' => rtrim(rtrim(number_format($w, 2, '.', ''), '0'), '.') ?: '0',
                'color' => $p['color'],
            ];
        }

        $height = self::pick2($style['height'] ?? null, self::HEIGHTS, self::HEIGHT_DEFAULT);
        $radius = self::pick2($style['radius'] ?? null, self::RADII, self::RADIUS_DEFAULT);
        $gap = self::pick2($style['gap'] ?? null, self::GAPS, self::GAP_DEFAULT);
        $size = self::pick2($style['size'] ?? null, self::SIZES, self::SIZE_DEFAULT);
        $valueSize = self::pick2($style['value_size'] ?? null, self::VALUE_SIZES, self::VALUE_SIZE_DEFAULT);
        $labelColor = ImageStyle::paletteClass($style['label_color'] ?? null, 'text', self::LABEL_COLOR_DEFAULT);
        $valueColor = ImageStyle::paletteClass($style['value_color'] ?? null, 'text', self::VALUE_COLOR_DEFAULT);
        $track = ImageStyle::paletteClass($style['track'] ?? null, 'bg', self::TRACK_DEFAULT);
        $font = self::font($style['font'] ?? null);

        $atas = $layout === 'atas';

        return [
            'rows' => $rows,
            'title' => self::pick($content['title'] ?? null, $lang),
            'note' => self::pick($content['note'] ?? null, $lang),
            'layout' => $layout,
            'list' => 'flex flex-col ' . $gap,
            'row' => $atas
                ? 'grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3 gap-y-1.5'
                : 'grid grid-cols-[minmax(5rem,30%)_minmax(0,1fr)_auto] items-center gap-x-3',
            'label' => 'min-w-0 leading-[1.4] ' . $size . ' ' . $labelColor,
            'value' => ($atas ? '' : 'col-start-3 row-start-1 ') . 'font-bold leading-[1.4] ' . $valueSize . ' ' . $valueColor . ' ' . $font,
            'bar' => $atas ? 'col-span-2' : 'col-start-2 row-start-1',
            'track' => 'w-full overflow-hidden ' . $height . ' ' . $radius . ' ' . $track,
            'fill' => 'h-full ' . $radius,
            'titleClass' => 'mb-4 font-bold leading-[1.4] text-[17px] ' . $valueColor,
            'noteClass' => 'mt-5 leading-[1.55] text-[14px] ' . $labelColor,
            'margin' => ElementStyle::margin($style['margin'] ?? null),
        ];
    }

    // ------------------------------------------------------------------ pembersih (dipanggil saat simpan)

    /**
     * Bersihkan data elemen: judul / catatan / label / teks angka = teks polos dipotong; angka = angka sah atau kosong; warna = kelas palet.
     * Kunci lain tidak disentuh. Item di atas MAX_ITEMS dibuang.
     */
    public static function clean(array $data): array
    {
        $plain = static function (mixed $v, int $max): string {
            $s = is_scalar($v) ? trim(strip_tags((string) $v)) : '';

            return mb_substr(preg_replace('/\s+/u', ' ', $s) ?? '', 0, $max);
        };
        $perLang = static function (mixed $v, int $max) use ($plain): mixed {
            if (is_array($v)) {
                foreach ($v as $k => $x) {
                    $v[$k] = $plain($x, $max);
                }

                return $v;
            }

            return $plain($v, $max);
        };

        if (is_array($data['content'] ?? null)) {
            foreach (['title' => self::TITLE_MAX, 'note' => self::NOTE_MAX] as $k => $max) {
                if (array_key_exists($k, $data['content'])) {
                    $data['content'][$k] = $perLang($data['content'][$k], $max);
                }
            }
        }
        if (is_array($data['items'] ?? null)) {
            $items = [];
            foreach (array_slice(array_values($data['items']), 0, self::MAX_ITEMS) as $it) {
                if (! is_array($it)) {
                    continue;
                }
                if (array_key_exists('label', $it)) {
                    $it['label'] = $perLang($it['label'], self::LABEL_MAX);
                }
                if (array_key_exists('shown', $it)) {
                    $it['shown'] = $perLang($it['shown'], self::SHOWN_MAX);
                }
                if (array_key_exists('value', $it)) {
                    $n = self::number($it['value']);
                    $it['value'] = $n === null ? '' : (string) $it['value'];
                }
                if (array_key_exists('color', $it)) {
                    $it['color'] = ImageStyle::paletteClass($it['color'], 'bg', self::BAR_COLOR_DEFAULT);
                }
                $items[] = $it;
            }
            $data['items'] = $items;
        }
        if (is_array($data['style'] ?? null) && array_key_exists('max', $data['style'])) {
            $n = self::number($data['style']['max']);
            $data['style']['max'] = $n === null ? '' : (string) $data['style']['max'];
        }

        return $data;
    }

    // ------------------------------------------------------------------ pembantu

    /** @param array<string,string> $allowed kunci = nilai sah */
    private static function pick2(mixed $v, array $allowed, string $default): string
    {
        return is_string($v) && isset($allowed[$v]) ? $v : $default;
    }

    private static function font(mixed $v): string
    {
        return is_string($v) && preg_match('/^font-[a-z0-9-]+$/D', $v) === 1 ? $v : self::FONT_DEFAULT;
    }
}
