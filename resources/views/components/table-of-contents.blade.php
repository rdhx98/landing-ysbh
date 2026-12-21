@props([
    'items' => [],
    'label' => null, // judul kartu; bawaan mengikuti bahasa halaman (id: Daftar Isi, selain itu: Contents)
    // Format array yang diharapkan: 
    // [['title' => 'Beban Kasus', 'anchor' => 'beban-kasus'], ['title' => 'Lima Komponen', 'anchor' => 'lima-komponen']]
])

@php
    $label ??= app()->getLocale() === 'id' ? 'Daftar Isi' : 'Contents';
@endphp

{{-- Rilis 152: warna mengikuti latar. Overlay daftar isi (content/sections.blade.php, tune()) mengukur latar di belakang SETIAP butir dan judul, lalu menulis
     data-tone="dark" bila latar itu gelap. Aturan di bawah mengganti tinta jadi terang untuk butir bertanda itu saja; tanpa penanda tampilannya persis seperti dulu.
     data-tone="mid" = latar sedang (kuning/emas): charcoal penuh. CSS ini berdiri sendiri (tanpa npm run build). Selektor nav.ysbh-toc [data-toc-item][data-tone] cukup spesifik untuk mengalahkan utilitas Tailwind (termasuk hover). --}}
<style>
    nav.ysbh-toc [data-toc-label][data-tone="dark"] { color: rgb(255 255 255 / .85); }
    nav.ysbh-toc [data-toc-item][data-tone="dark"] { color: rgb(255 255 255 / .8); border-color: transparent; }
    nav.ysbh-toc [data-toc-item][data-tone="dark"]:hover { color: #fff; border-color: rgb(255 255 255 / .55); }
    nav.ysbh-toc [data-toc-item][data-tone="dark"][aria-current] { color: #fff; border-color: #fff; }
    nav.ysbh-toc [data-toc-label][data-tone="mid"] { color: #1f2937; }
    nav.ysbh-toc [data-toc-item][data-tone="mid"]:not([aria-current]) { color: #1f2937; border-color: transparent; }
    nav.ysbh-toc [data-toc-item][data-tone="mid"]:not([aria-current]):hover { color: #064f3b; border-color: rgb(31 41 55 / .4); }
</style>

<nav 
    x-data="{
        activeAnchor: '',
        anchors: {{ json_encode(array_column($items, 'anchor')) }},
        
        init() {
            // Jalankan pengecekan saat pertama kali dimuat
            this.checkScroll();
        },

        checkScroll() {
            let current = '';
            const middleOfViewport = window.innerHeight / 2;

            // Cari anchor terakhir yang sudah melewati garis tengah layar
            for (let i = 0; i < this.anchors.length; i++) {
                const el = document.getElementById(this.anchors[i]);
                if (el) {
                    const rect = el.getBoundingClientRect();
                    
                    // Jika bagian atas elemen sudah menyentuh atau melewati tengah layar
                    if (rect.top <= middleOfViewport) {
                        current = this.anchors[i];
                    }
                }
            }

            // Fallback: Jika pengguna menggulir ke paling atas, aktifkan yang pertama (opsional)
            if (current === '' && this.anchors.length > 0 && window.scrollY < 100) {
                current = this.anchors[0];
            }

            this.activeAnchor = current;
        },

        scrollTo(id) {
            const el = document.getElementById(id);
            if (el) {
                // Rilis 150: scrollIntoView mengikuti scroll-padding-top di html (partials/head.blade.php): jarak di bawah navbar lengket hanya dari md ke atas,
                // di mobile (navbar di bawah) nol. Offset tetap 100px yang lama meninggalkan celah kosong di mobile. Gerak dikurangi: lompat tanpa animasi.
                const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                el.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
            }
        }
    }"
    @scroll.window.passive="checkScroll"
    class="ysbh-toc w-full"
>
    {{-- Header Daftar Isi --}}
    <h3 data-toc-label class="text-coral mb-4 text-xs font-extrabold tracking-widest uppercase">
        {{ $label }}
    </h3>

    {{-- Garis Pembatas Kiri Keseluruhan --}}
    <ul class="border-charcoal/10 flex flex-col border-l-2">
        @foreach($items as $item)
            <li>
                <button 
                    type="button" 
                    data-toc-item
                    :aria-current="activeAnchor === @js($item['anchor']) ? 'location' : null"
                    @click="scrollTo(@js($item['anchor']))"
                    class="-ml-[2px] block w-full border-l-2 py-2 pr-1 pl-3 text-left text-sm leading-snug break-words outline-none transition-all duration-200"
                    :class="activeAnchor === @js($item['anchor']) 
                        ? 'border-forest text-forest font-bold' 
                        : 'border-transparent text-ink-soft hover:text-forest hover:border-gray-300'"
                >
                    {{ $item['title'] }}
                </button>
            </li>
        @endforeach
    </ul>
</nav>