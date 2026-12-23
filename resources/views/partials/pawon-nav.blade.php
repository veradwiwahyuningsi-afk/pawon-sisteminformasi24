<nav class="ops-nav" aria-label="Navigasi">
  @foreach (config('menu_beranda.nav') as $n)
    @if ($n['uc'] === null || app(\App\Services\KontrolAkses::class)->verifikasiHakAkses(auth()->user(), $n['uc']))
      <a href="{{ $n['path'] }}">{{ $n['label'] }}</a>
    @endif
  @endforeach
</nav>
