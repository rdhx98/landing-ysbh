<?php

namespace App\Content\Blocks;

/**
 * Sembunyikan seksi (rilis 146). MURNI: tanpa basis data, tanpa Laravel.
 *
 * Pemisah Seksi bukan wadah: "seksi" = pemisah + semua blok tingkat atas sesudahnya sampai pemisah berikutnya (lihat SectionBuilder).
 * Sakelar `data.hidden` pada PEMISAH menyembunyikan pemisah itu beserta seluruh isi seksinya (blok tingkat atas, dan anak di kolom/langkah).
 * Di situs publik dan pratinjau penuh seksi tersembunyi TIDAK dirender sama sekali (bukan disembunyikan CSS), sehingga tidak ikut terkirim,
 * tidak diindeks, tidak masuk daftar isi, dan anchor-nya tidak ada di halaman. Di kanvas editor seksi tetap tampil, diredupkan.
 * Blok sebelum pemisah pertama ("Awal halaman") tidak punya pemisah, jadi tidak bisa disembunyikan.
 */
final class SectionVisibility
{
    public const KEY = 'hidden';

    private static function dividerType(mixed $type): bool
    {
        return str_replace('_', '-', strtolower(is_string($type) ? $type : '')) === 'section-divider';
    }

    private static function truthy(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on';
    }

    /** true bila $block adalah Pemisah Seksi yang bertanda tersembunyi. */
    public static function isHidden(mixed $block): bool
    {
        if (!is_array($block) || !self::dividerType($block['type'] ?? '')) {
            return false;
        }
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];

        return self::truthy($data[self::KEY] ?? false);
    }

    /** Pembersih data pemisah: `hidden` hanya ada (true) bila menyala; nilai lain dibuang. Idempoten. */
    public static function keep(array $data): array
    {
        if (self::truthy($data[self::KEY] ?? false)) {
            $data[self::KEY] = true;
        } else {
            unset($data[self::KEY]);
        }

        return $data;
    }

    /**
     * ID blok TINGKAT ATAS yang berada di seksi tersembunyi (pemisahnya sendiri ikut), menurut urutan dokumen.
     *
     * @param array<string,array> $blocks id => blok
     * @param array<int,mixed>    $order  urutan ID tingkat atas
     * @return list<string>
     */
    public static function hiddenRootIds(array $blocks, array $order): array
    {
        $out = [];
        $hidden = false;
        foreach ($order as $id) {
            if (!is_string($id) || !isset($blocks[$id]) || !is_array($blocks[$id])) {
                continue;
            }
            if (self::dividerType($blocks[$id]['type'] ?? '')) {
                $hidden = self::isHidden($blocks[$id]);
            }
            if ($hidden) {
                $out[] = $id;
            }
        }

        return $out;
    }

    /**
     * Semua ID (tingkat atas DAN anak di kolom/langkah) yang berada di seksi tersembunyi. Dipakai ringkasan daftar isi dan peringatan anchor.
     *
     * @return array<string,true>
     */
    public static function hiddenTreeIds(array $blocks, array $order): array
    {
        $seen = [];
        $stack = self::hiddenRootIds($blocks, $order);
        while ($stack) {
            $id = array_pop($stack);
            if (!is_string($id) || isset($seen[$id]) || !isset($blocks[$id]) || !is_array($blocks[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach (is_array($blocks[$id]['data'] ?? null) ? $blocks[$id]['data'] : [] as $key => $value) {
                if (is_array($value) && ($key === 'children' || str_ends_with((string) $key, '_zone'))) {
                    foreach ($value as $child) {
                        if (is_string($child)) {
                            $stack[] = $child;
                        }
                    }
                }
            }
        }

        return $seen;
    }

    /** Urutan tingkat atas TANPA seksi tersembunyi (yang akan benar-benar dirender di situs). @return list<mixed> */
    public static function visibleOrder(array $blocks, array $order): array
    {
        $drop = array_flip(self::hiddenRootIds($blocks, $order));

        return array_values(array_filter($order, fn ($id) => !is_string($id) || !isset($drop[$id])));
    }
}
