<main class="pw-beranda frame pw-ops">
  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <h1 class="h-title">Tandai habis</h1>
    </div>
  </header>

  <nav class="ops-filters" aria-label="Pilih cabang">
    @foreach ($cabangList as $c)
      <button type="button" class="f-chip" wire:click="pilihCabang({{ $c->id }})"
        aria-pressed="{{ $cabangId === $c->id ? 'true' : 'false' }}">{{ $c->label }}</button>
    @endforeach
  </nav>

  <section class="ops-list">
    <input class="ops-input" type="search" wire:model.live.debounce.300ms="cari"
      placeholder="Cari nama menu" aria-label="Cari nama menu">

    @forelse ($daftar as $mc)
      <article class="menu-card {{ $mc->tersedia ? '' : 'is-habis' }}" wire:key="mc-{{ $cabangId }}-{{ $mc->menu_id }}">
        <div class="menu-card__head">
          <h2 class="menu-card__info menu-card__nama">{{ $mc->menu->nama }}</h2>
          <span class="badge {{ $mc->tersedia ? 'badge--siap' : 'badge--habis' }}">{{ $mc->tersedia ? 'Tersedia' : 'Habis' }}</span>
        </div>
        <button type="button" class="btn-ops {{ $mc->tersedia ? 'btn-ops--ghost' : 'btn-ops--selesai' }}"
          wire:click="atur({{ $mc->menu_id }}, {{ $mc->tersedia ? 'false' : 'true' }})"
          wire:loading.attr="disabled">
          {{ $mc->tersedia ? 'Tandai habis' : 'Tersedia lagi' }}
        </button>
      </article>
    @empty
      <div class="empty-state"><h2>Menu tidak ditemukan</h2></div>
    @endforelse
  </section>

  @include('partials.pawon-nav')
</main>
