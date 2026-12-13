{{--
  Render blok Snippet (tipe "snippet", rilis 146). Di SITUS PUBLIK blok ini tidak pernah sampai ke sini: PublicLookup::document membuangnya dan
  menyambung isi snippet di tempatnya. Dan pratinjau penuh dari editor (belum disimpan) juga tidak menampilkan apa pun untuk blok ini.
  Satu-satunya tempat ia tampil: KANVAS editor ($canvasMode), sebagai penanda: judul snippet, status, dan jumlah blok. Isinya disunting di menu Snippet.
--}}
@props([
  'block' => [],
  'data' => [],
  'lang' => 'id',
  'allContent' => [],
])

@if (! empty($canvasMode))
  @php
    // (tanpa App\Editor: berkas ini ikut ke landing, yang tidak punya kelas sisi admin)
    $raw = is_array($data) ? ($data['snippet_id'] ?? null) : null;
    $sid = (is_int($raw) || (is_string($raw) && ctype_digit($raw))) && (int) $raw > 0 ? (int) $raw : null;
    $snippet = null;
    if ($sid !== null) {
        try {
            $snippet = \App\Models\Snippet::withTrashed()->find($sid);
        } catch (\Throwable) {
            $snippet = null;
        }
    }
    $count = $snippet ? count($snippet->document()->order) : 0;
  @endphp
  <div class="my-2 rounded-lg border-2 border-dashed border-violet-300 bg-violet-50/70 p-4 text-center text-xs text-violet-900" data-snippet-marker>
    @if ($snippet === null)
      <b>Snippet</b>: belum dipilih. Pilih snippet di panel kanan.
    @elseif ($snippet->trashed())
      <b>Snippet “{{ $snippet->label() }}”</b> sudah dihapus. Blok ini kosong di situs.
    @else
      <b>Snippet tertaut: {{ $snippet->label() }}</b> <span class="font-mono">({{ $snippet->key }})</span>, {{ $count }} blok.
      @if (! $snippet->isOnline())
        <span class="mt-1 block font-semibold text-amber-700">Snippet ini offline, jadi blok ini kosong di situs sampai snippet diaktifkan.</span>
      @endif
      <span class="mt-1 block text-violet-700">Isi disunting di menu Snippet; semua halaman yang memanggilnya ikut berubah.</span>
    @endif
  </div>
@endif
