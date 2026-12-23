<main class="pw-beranda frame pw-ops" wire:poll.5s data-name="07 · [UC-04][Pelayan] Antar Masakan">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <p class="h-sub">Pelayan · {{ $labelCabang }}</p>
        <h1 class="h-title">Antar masakan</h1>
      </div>
    </div>
  </header>

  <section class="ops-list">
    @if ($sukses)
    <div class="ops-banner ops-banner--sukses" role="status">✓ {{ $sukses }}</div>
    @endif

    @if ($galat)
    <div class="ops-banner ops-banner--galat" role="alert">{{ $galat }}</div>
    @endif

    @forelse ($belumDiantar as $p)
      <article class="nota-card nota-card--siap" wire:key="antar-{{ $p->id }}">
        <div class="nota-card__head">
          <div class="meja-info">
            <span class="meja-info__no">Meja {{ str_pad((string) $p->nomor_meja, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="meja-info__pos">
              Posisi {{ $p->posisi_meja->value }}
              @if ($p->waktu_siap) · Siap {{ $p->waktu_siap->format('H:i') }} WIB @endif
            </span>
          </div>
          <span class="badge badge--siap">Siap Antar</span>
        </div>

        <div class="nota-card__sep"></div>

        <ul class="nota-card__items">
          @foreach ($p->item as $it)
          <li>
            <b>{{ $it->jumlah }}×</b>
            <span>{{ $it->menu?->nama ?? 'Menu' }}@if($it->varian) <em class="varian-tag">({{ $it->varian }})</em>@endif</span>
          </li>
          @endforeach
        </ul>

        <div class="nota-card__aksi">
          <button
            type="button"
            class="btn-ops btn-ops--selesai"
            wire:click="tandaiTerantar({{ $p->id }})"
            wire:loading.attr="disabled"
          >
            TANDAI TERANTAR
          </button>
        </div>
      </article>
    @empty
      <div class="empty-state">
        <h2>Semua masakan sudah terantar</h2>
        <p>Belum ada pesanan baru berstatus Siap Antar dari dapur.</p>
      </div>
    @endforelse

    @if ($sudahDiantar->isNotEmpty())
      <div class="ops-subjudul">Tercatat terantar (sesi ini)</div>
      @foreach ($sudahDiantar as $s)
      <article class="nota-card nota-card--muted" wire:key="terantar-{{ $s->id }}">
        <div class="nota-card__head">
          <div class="meja-info">
            <span class="meja-info__no">Meja {{ str_pad((string) $s->nomor_meja, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="meja-info__pos">Posisi {{ $s->posisi_meja->value }}</span>
          </div>
          <span class="badge badge--muted">Terantar</span>
        </div>
      </article>
      @endforeach
    @endif

    <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
  </section>

  @include('partials.pawon-nav')
</main>