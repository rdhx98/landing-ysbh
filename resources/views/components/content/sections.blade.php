{{--
  <x-content.sections> — MESIN RENDER seksi + daftar isi untuk halaman, artikel, snippet, dan KANVAS. Terjemahan dari mesin render
  page-preview (markup publik sama), dengan pengelompokan seksi di App\Content\SectionBuilder (diuji terhadap logika aslinya).

  mode="public" : persis tampilan situs: tiap blok muncul (naik + memudar) saat masuk ke layar (rilis 116: terpicu gulir; keadaan tersembunyi
                  sudah ada di HTML pertama, bukan dipasang Alpine belakangan seperti rilis sebelumnya yang membuat blok sempat terlihat lalu berkedip).
  mode="canvas" : untuk bingkai kanvas editor: tanpa animasi, tiap blok membawa data-block-id / data-block-type agar bisa dipilih,
                  dan seksi yang dibuka oleh pemisah seksi membawa ID pemisahnya.

  Blok yang tidak punya komponen tampilan (blocks.render.<tipe>) TIDAK menjatuhkan halaman: di kanvas tampil kotak penanda, di publik dilewati.
--}}
@props([
  'blocks' => [],
  'order' => [],
  'settings' => [],
  'lang' => 'id',
  'mode' => 'public',
])

@php
  $canvas = $mode === 'canvas';
  view()->share('canvasMode', $canvas); // komponen render yang butuh tahu (mis. FAQ: semua terbuka di kanvas) membacanya sebagai $canvasMode
  $blocks = \App\Content\Blocks\MediaUrls::resolve((array) $blocks); // alamat gambar dibentuk ulang dari media_id (rilis 45): tidak tergantung host saat konten disimpan
  // Rilis 146: seksi tersembunyi tidak dirender di situs (kanvas editor tetap menampilkannya, diredupkan), jadi blok Artikel Terbaru di dalamnya
  // tidak boleh menjadi blok UTAMA (pemakai ?page= / ?category=).
  $primaryOrder = $canvas ? (array) $order : \App\Content\Blocks\SectionVisibility::visibleOrder($blocks, (array) $order);
  view()->share('articlePrimaryId', \App\Content\ArticleListing::primaryId($blocks, $primaryOrder)); // blok Artikel Terbaru UTAMA di halaman: memakai ?page= dan ?category= (rilis 52)
  $grouped = \App\Content\SectionBuilder::group($blocks, $order, $settings, $lang, $canvas);
  $sections = $grouped['sections'];
  $tocItems = $grouped['toc'];
  $tocPosition = $grouped['tocPosition'];
  $topBannerId = \App\Content\SectionBuilder::topBanner($sections, $blocks); // gambar w-screen sebagai blok pertama halaman, atau null
  $marginChoices = array_column(config('cms.design.margin_bottom', []), 'value'); // jarak bawah yang sah (rilis 32, lihat Spacing)
@endphp

@php
  // Rilis 112: seksi dirender LEBIH DULU (ke penyangga) supaya seksi kosong bisa dibuang dan daftar isi tidak menautkan anchor yang hilang.
  $hiddenAnchors = [];
  $anyReveal = false;
  ob_start();
@endphp
  @forelse ($sections as $section)
    @php $sectionHasContent = $canvas; ob_start(); @endphp
    <section
      @if ($section['anchor'] !== '') id="{{ $section['anchor'] }}" @endif
      @if ($canvas && $section['dividerId']) data-block-id="{{ $section['dividerId'] }}" data-block-type="section-divider" @endif
      @if ($canvas && ! empty($section['hidden'])) data-section-hidden="true" @endif
      class="relative w-full {{ $section['bgClass'] }} {{ $section['textClass'] }} {{ $section['padding'] }}"
    >
      {{-- Rilis 146: seksi tersembunyi (hanya tampil di kanvas): selubung putih tipis + lencana mata tercoret. Tidak menangkap klik, jadi blok di dalamnya tetap bisa dipilih. --}}
      @if ($canvas && ! empty($section['hidden']))
        <div class="pointer-events-none absolute inset-0 z-20 bg-white/65" data-hidden-veil aria-hidden="true"></div>
        <div class="pointer-events-none absolute top-3 left-3 z-30 inline-flex items-center gap-1.5 rounded-full bg-gray-900/85 px-3 py-1 text-[11px] font-semibold text-white shadow" data-hidden-badge>
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" /><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" /><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" /><path d="m2 2 20 20" /></svg>
          Disembunyikan dari situs
        </div>
      @endif
      {{-- Rilis 107: hiasan latar (SVG sebaris, disaring SvgSanitizer). Diposisikan mutlak di dalam pembungkus pemotong seukuran seksi,
           jadi tidak menambah tinggi seksi. Kosong bila SVG tidak terbaca. CSS kecilnya ikut dicetak di tiap hiasan (tanpa @once: aman untuk Octane, ganda tidak berbahaya). --}}
      @if (! empty($section['ornaments']))
        @php $ornamentHtml = \App\Content\Blocks\SectionOrnament::stack($section['ornaments'], $loop->index); @endphp
        @if ($ornamentHtml !== '')
          {!! \App\Content\Blocks\SectionOrnament::css() !!}
          {!! $ornamentHtml !!}
        @endif
      @endif
      {{-- max-w-7xl ada per blok (bukan per seksi) supaya blok bertanda w-screen bisa memenuhi layar --}}
      <div class="flex w-full flex-col">
        @foreach ($section['blocks'] as $index => $blockId)
          @php
            $block = $blocks[$blockId];
            $type = str_replace('_', '-', (string) ($block['type'] ?? ''));
            $componentName = 'blocks.render.' . $type;
            $hasView = $type !== '' && view()->exists('components.' . $componentName);
            // Rilis 116: blok Galeri yang animasinya per gambar aktif mengurus intro-nya sendiri; pembungkusnya tidak ikut beranimasi (tanpa animasi ganda).
            $ownIntro = $type === 'gallery-builder' && \App\Content\Blocks\GalleryStyle::animation($block['data']['animate'] ?? null) !== 'none';
            $reveal = ! $canvas && ! $ownIntro;
            $anyReveal = $anyReveal || $reveal;
            $isFullScreen = isset($block['data']['width']) && $block['data']['width'] === 'w-screen';
            // Jarak bawah: blok yang rendernya mengurus margin sendiri (judul, paragraf, eyebrow, gambar, kartu) menghasilkan ''; lainnya dari data.margin_bottom
            $spacing = \App\Content\Blocks\Spacing::wrapperClass($block, $marginChoices);
            // Rata teks Judul (rilis 33): data.align, dicetak pembungkus karena Judul tidak punya <p>; kiri = tidak mencetak apa pun
            $textAlign = \App\Content\Blocks\Align::wrapperClass($block);
            // Jarak antar baris Judul (rilis 106): data.line_height, diwarisi renderer Judul; bawaan "sedang" (1.25)
            $lineHeight = \App\Content\Blocks\LineHeight::wrapperClass($block);
            // Padding blok (rilis 70): data.pad_x / data.pad_y dari daftar putih BoxPadding; kosong = tidak ada pembungkus tambahan
            $boxPad = \App\Content\Blocks\BoxPadding::classes(is_array($block['data'] ?? null) ? $block['data'] : []);
            // Lebar Teks Judul/Paragraf (rilis 129): kotak di DALAM pembungkus (max-w-7xl ada di pembungkus luar, kelas max-w lain di sana akan bentrok); '' = tidak ada kotak
            $measureBox = \App\Content\Blocks\TextMeasure::wrapperClass($block);
          @endphp

          <div
            @if ($isFullScreen) data-banner-block="true" @endif
            @if ((string) $blockId === $topBannerId) data-top-banner="true" @endif
            @if ($canvas) data-block-id="{{ $blockId }}" data-block-type="{{ $type }}" @endif
            id="{{ ! empty($block['anchor']) ? $block['anchor'] : $blockId }}"
            @if ($reveal) data-reveal @endif
            class="{{ $reveal ? 'transition-all duration-700 ease-out opacity-0 translate-y-6 motion-reduce:opacity-100 motion-reduce:translate-y-0 motion-reduce:transition-none' : '' }} {{ $isFullScreen ? 'w-full px-0' : 'mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8' }} {{ $textAlign }} {{ $lineHeight }}"
          >
            {{-- Rilis 91: jarak bawah (blok non-OWN) dicetak pada pembungkus DALAM, bukan pada pembungkus ber-data-block-id; padding di dalamnya lagi. Margin anak langsung
                 pembungkus (item flex = konteks format blok sendiri) tidak runtuh ke luar, jadi garis sorotan kanvas ikut membesar seperti pada Judul. --}}
            @if ($spacing !== '')
              <div class="{{ $spacing }}">
            @endif
            @if ($boxPad !== '')
              <div class="{{ $boxPad }}">
            @endif
            @if ($measureBox !== '')
              <div class="{{ $measureBox }}">
            @endif
            @if ($hasView && $canvas)
              {{-- Kanvas: tangkap keluaran; blok yang TIDAK mencetak apa pun (mis. FAQ tanpa pertanyaan) diberi penanda supaya tetap bisa dipilih --}}
              @php ob_start(); @endphp
              <x-dynamic-component
                :component="$componentName"
                :block="$block"
                :data="$block['data'] ?? []"
                :lang="$lang"
                :all-content="$blocks"
              />
              @php $rendered = ob_get_clean(); @endphp
              {!! $rendered !!}
              @if (trim(preg_replace('/<!--.*?-->/s', '', $rendered)) === '')
                <div class="my-2 rounded-lg border border-dashed border-gray-300 bg-white/60 p-4 text-center text-xs text-gray-500">
                  Blok <b>{{ \App\Editor\BlockPalette::label($type) }}</b> masih kosong. Isi di panel kanan.
                </div>
              @endif
            @elseif ($hasView)
              @php ob_start(); @endphp
              <x-dynamic-component
                :component="$componentName"
                :block="$block"
                :data="$block['data'] ?? []"
                :lang="$lang"
                :all-content="$blocks"
              />
              @php
                $rendered = ob_get_clean();
                $sectionHasContent = $sectionHasContent || trim(preg_replace('/<!--.*?-->/s', '', $rendered)) !== '';
              @endphp
              {!! $rendered !!}
            @elseif ($canvas)
              <div class="my-2 rounded-lg border border-dashed border-gray-300 bg-white/60 p-4 text-center text-xs text-gray-500">
                Blok <b>{{ $type ?: '(tanpa tipe)' }}</b> belum punya tampilan publik.
              </div>
            @endif
            @if ($measureBox !== '')
              </div>
            @endif
            @if ($boxPad !== '')
              </div>
            @endif
            @if ($spacing !== '')
              </div>
            @endif
          </div>
        @endforeach
      </div>
    </section>
    @php $sectionHtml = ob_get_clean(); @endphp
    @if ($sectionHasContent)
      {!! $sectionHtml !!}
    @else
      {{-- Rilis 112: seksi yang SELURUH bloknya tidak mencetak apa pun (mis. Artikel Terbaru tanpa artikel) dibuang di situs publik, termasuk latar,
           bantalan, dan hiasannya; tanpa ini tersisa pita kosong. Kanvas editor tidak pernah membuangnya. Anchor-nya dikeluarkan dari daftar isi. --}}
      @php $hiddenAnchors[] = $section['anchor']; @endphp
    @endif
  @empty
    @if ($canvas)
      <div class="flex min-h-[40vh] items-center justify-center p-8 text-center text-sm text-gray-400">
        Belum ada blok yang bisa ditampilkan.<br />Tambahkan blok dari panel kiri.
      </div>
    @endif
  @endforelse
@php
  $sectionsHtml = ob_get_clean();
  if ($hiddenAnchors !== []) {
    $tocItems = array_values(array_filter($tocItems, fn ($item) => ! in_array($item['anchor'] ?? null, $hiddenAnchors, true)));
  }
@endphp

<div class="bg-paper relative w-full">
  {{-- Daftar isi (rilis 62, mengganti kartu kaca rilis 29): melayang di samping kolom max-w-7xl, TANPA kartu: tidak ada latar, blur,
       bingkai, atau bayangan, jadi menyatu dengan latar halaman. Lebarnya mengikuti ruang yang ada, tidak pernah terpotong:
       lebar = min(256, ruang di sisi kolom + 32 px bantalan kolom - 12 px jarak - 16 px tepi layar); bila < 150 px daftar isi
       disembunyikan (menggantikan gerbang 2xl lama). Rilis 64: arah (kiri/kanan) dibaca dari atribut data-toc setiap kali dihitung dan diawasi
       MutationObserver; dulu tertanam di dalam skrip x-data sehingga mengganti arah di editor menyisakan data Alpine lama (TOC tidak muncul lagi). Posisi vertikal & aturan menyingkir dari rilis 29 tidak berubah: saat dimuat di
       tengah sumbu vertikal, ikut gulir sampai menempel di 128 px dari atas; tersembunyi selama banner puncak halaman belum lewat dan
       selama menimpa blok layar penuh lain (margin 50 px). Rilis 151: juga menyingkir dari hiasan latar seksi (SectionOrnament, data-toc-avoid) yang
       kotaknya SUNGGUH menyentuh kotak daftar isi, diukur horizontal dan vertikal (hiasan di sisi lain layar atau di dalam batas isi tidak berpengaruh).
       Rilis 152: (1) jarak ke kolom isi tidak lagi tetap 12 px: lebar kartu dihitung seperti dulu (jadi batas 150 px dan layar sempit tidak berubah), lalu SISA ruang
       dipakai untuk jarak, 12 sampai 40 px; (2) tiap butir daftar isi (dan judulnya) mengukur latar yang ada di belakangnya (tune) dan bertanda
       data-tone="dark" (latar gelap: tinta putih), "mid" (latar sedang seperti kuning/emas: tinta gelap penuh) atau "light" (tanpa penanda berarti, tampilan lama);
       per butir, jadi di batas seksi tiap butir berganti tepat saat titik tengahnya melewati batas itu. Ambang dari luminans relatif latar (WCAG): di bawah
       0,35 putih lebih terbaca daripada tinta bawaan ink-soft (titik silang kontras); 0,35 sampai 0,64 koral/ink-soft belum mencapai 3:1, dipakai charcoal. --}}
  @if (count($tocItems) > 0 && $tocPosition !== 'hidden')
    <div
      x-data="{
        isTocHidden: true,
        tocTop: 128,
        tocLeft: 0,
        tocWidth: 0,
        side: 'right',
        checkOverlap() {
          const toc = $refs.tocCard
          if (! toc) return
          const vw = document.documentElement.clientWidth
          const gutter = (vw - Math.min(vw, 1280)) / 2
          const room = gutter + 32
          const width = Math.min(256, Math.floor(room - 12 - 16))
          this.tocWidth = Math.max(width, 0)
          const gap = Math.max(12, Math.min(40, Math.floor(room - 16 - this.tocWidth)))
          const left = this.$root.dataset.toc === 'left'
          this.side = left ? 'left' : 'right'
          this.tocLeft = left ? Math.round(gutter + 32 - gap - this.tocWidth) : Math.round(vw - gutter - 32 + gap)
          const stick = 128
          const height = toc.offsetHeight
          const top = Math.max(stick, Math.round((window.innerHeight - height) / 2) - window.scrollY)
          this.tocTop = top
          if (width < 150) {
            this.isTocHidden = true
            return
          }
          this.tuneSoon()
          const bottom = top + height
          const banner = document.querySelector('[data-top-banner]')
          if (banner && banner.getBoundingClientRect().bottom > top) {
            this.isTocHidden = true
            return
          }
          const blocks = document.querySelectorAll('[data-banner-block]:not([data-top-banner])')
          let overlap = false
          for (let i = 0; i < blocks.length; i++) {
            const rect = blocks[i].getBoundingClientRect()
            if (rect.top < bottom + 50 && rect.bottom > top - 50) {
              overlap = true
              break
            }
          }
          // Rilis 151: hiasan latar seksi (data-toc-avoid, satu per lapis) diukur terhadap KOTAK daftar isi sendiri, bukan hanya terhadap tinggi:
          // lapis yang di sisi lain layar, atau yang tinggal di dalam batas isi, tidak membuat daftar isi menyingkir. Kotak lapis dipotong oleh
          // .ysbh-orn (pembungkus seukuran seksi, overflow hidden) karena bagian yang terpotong memang tidak terlihat. Margin vertikal sama (50 px).
          const layers = document.querySelectorAll('[data-toc-avoid]')
          const x0 = this.tocLeft
          const x1 = this.tocLeft + this.tocWidth
          for (let i = 0; i < layers.length && ! overlap; i++) {
            const r = layers[i].getBoundingClientRect()
            const holder = layers[i].closest('.ysbh-orn')
            const c = holder ? holder.getBoundingClientRect() : r
            const l = Math.max(r.left, c.left)
            const rt = Math.min(r.right, c.right)
            const t = Math.max(r.top, c.top)
            const b = Math.min(r.bottom, c.bottom)
            if (rt > l && b > t && l < x1 && rt > x0 && t < bottom + 50 && b > top - 50) overlap = true
          }
          this.isTocHidden = overlap
        },
        tuneSoon() {
          if (this.tuning) return
          this.tuning = true
          window.requestAnimationFrame(() => {
            this.tuning = false
            this.tune()
          })
        },
        tune() {
          const card = $refs.tocCard
          if (! card) return
          const items = card.querySelectorAll('[data-toc-item], [data-toc-label]')
          const x = Math.round(this.tocLeft + this.tocWidth / 2)
          for (let i = 0; i < items.length; i++) {
            const r = items[i].getBoundingClientRect()
            if (! (r.height > 0)) continue
            const stack = document.elementsFromPoint(x, Math.round(r.top + r.height / 2))
            let behind = null
            for (let k = 0; k < stack.length; k++) {
              if (! this.$root.contains(stack[k])) {
                behind = stack[k]
                break
              }
            }
            if (! behind) continue
            const lum = this.luminanceBehind(behind)
            const tone = lum < 0.35 ? 'dark' : (lum < 0.64 ? 'mid' : 'light')
            if (items[i].dataset.tone !== tone) items[i].dataset.tone = tone
          }
        },
        luminanceBehind(el) {
          const layers = []
          for (let e = el; e && e.nodeType === 1; e = e.parentElement) {
            const c = this.rgba(window.getComputedStyle(e).backgroundColor)
            if (c[3] > 0) layers.push(c)
            if (c[3] >= 0.99) break
          }
          let r = 255
          let g = 255
          let b = 255
          for (let i = layers.length - 1; i >= 0; i--) {
            const a = layers[i][3]
            r = layers[i][0] * a + r * (1 - a)
            g = layers[i][1] * a + g * (1 - a)
            b = layers[i][2] * a + b * (1 - a)
          }
          const lin = (v) => {
            v = v / 255
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4)
          }
          return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b)
        },
        rgba(css) {
          const m = /^rgba?\(([^)]+)\)$/.exec(String(css).trim())
          if (m) {
            const p = m[1].split(/[ ,\/]+/).filter(Boolean).map(parseFloat)
            return [p[0], p[1], p[2], p.length > 3 ? p[3] : 1]
          }
          const cache = (window.__ysbhTocRgba = window.__ysbhTocRgba || {})
          if (! cache[css]) {
            const cv = document.createElement('canvas')
            cv.width = 1
            cv.height = 1
            const cx = cv.getContext('2d', { willReadFrequently: true })
            cx.fillStyle = 'rgba(0, 0, 0, 0)'
            cx.fillStyle = css
            cx.fillRect(0, 0, 1, 1)
            const d = cx.getImageData(0, 0, 1, 1).data
            cache[css] = [d[0], d[1], d[2], d[3] / 255]
          }
          return cache[css]
        },
      }"
      x-init="$nextTick(() => checkOverlap()); setTimeout(() => checkOverlap(), 300); new MutationObserver(() => checkOverlap()).observe($el, { attributes: true, attributeFilter: ['data-toc'] })"
      @scroll.window.capture.passive="checkOverlap()"
      @resize.window.capture.passive="checkOverlap()"
      @load.window.capture="checkOverlap()"
      data-toc="{{ $tocPosition === 'left' ? 'left' : 'right' }}"
      class="pointer-events-none fixed inset-0 z-50"
    >
      <div class="pointer-events-auto absolute" x-bind:style="'top:' + tocTop + 'px;left:' + tocLeft + 'px;width:' + tocWidth + 'px'">
        <div
          x-ref="tocCard"
          class="scrollbar-hide max-h-[75vh] overflow-y-auto transition-all duration-500 ease-in-out"
          x-bind:class="isTocHidden ? 'opacity-0 pointer-events-none ' + (side === 'left' ? '-translate-x-8' : 'translate-x-8') : 'opacity-100 translate-x-0'"
        >
          <x-table-of-contents :items="$tocItems" />
        </div>
      </div>
    </div>
  @endif

  {!! $sectionsHtml !!}

  @if ($anyReveal)
    {{-- Rilis 116: intro terpicu gulir. Blok membawa kelas tersembunyi (opacity-0 translate-y-6) DARI HTML pertama dan atribut data-reveal. Skrip kecil ini
         (tanpa Alpine, jadi tidak bergantung pada urutan pemuatan) membuka blok yang sudah di layar saat dimuat (berurutan, jeda 150 md, maks. 750 md)
         dan sisanya saat masuk ke layar (zona pemicu dipersempit 12% dari bawah). "Kurangi gerakan" dan peramban tanpa IntersectionObserver: langsung tampil.
         Tanpa JavaScript: <noscript> membuat semuanya tampil. Dipakai ulang setelah navigasi Livewire. --}}
    <noscript><style>[data-reveal]{opacity:1!important;translate:none!important;transform:none!important}</style></noscript>
    <script>
      (function () {
        if (!window.__ysbhReveal) {
          window.__ysbhReveal = function () {
            var els = [].slice.call(document.querySelectorAll('[data-reveal]'));
            if (!els.length) return;
            var show = function (el, delay) {
              el.style.transitionDelay = delay + 'ms';
              el.classList.remove('opacity-0', 'translate-y-6');
              el.removeAttribute('data-reveal');
            };
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
              els.forEach(function (el) { show(el, 0); });
              return;
            }
            var vh = window.innerHeight || document.documentElement.clientHeight;
            var first = [], rest = [];
            els.forEach(function (el) {
              var r = el.getBoundingClientRect();
              (r.top < vh * 0.88 && r.bottom > 0 ? first : rest).push(el);
            });
            // setelah cetakan pertama (keadaan tersembunyi sempat tergambar), baru dibuka
            requestAnimationFrame(function () {
              setTimeout(function () {
                first.forEach(function (el, i) { show(el, Math.min(i * 150, 750)); });
              }, 80);
            });
            var io = new IntersectionObserver(function (entries) {
              entries.forEach(function (e) {
                if (!e.isIntersecting) return;
                io.unobserve(e.target);
                show(e.target, 0);
              });
            }, { rootMargin: '0px 0px -12% 0px' });
            rest.forEach(function (el) { io.observe(el); });
          };
          document.addEventListener('livewire:navigated', function () { window.__ysbhReveal(); });
        }
        window.__ysbhReveal();
      })();
    </script>
  @endif
</div>
