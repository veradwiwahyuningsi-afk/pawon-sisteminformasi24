@php
  $status = $aktif?->status;
  $tahap = match ($status) {
      \App\Enums\StatusPesanan::Dimasak => 2,
      \App\Enums\StatusPesanan::SiapAntar, \App\Enums\StatusPesanan::Lunas => 3,
      default => 1,
  };
@endphp
<main class="pw-beranda frame pw-ops" data-name="06 · [UC-13][Koki] Status Masak">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('dapur.antrean') }}" aria-label="Kembali ke Antrean Dapur">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <p class="h-sub">Koki · {{ $labelCabang }}</p>
        <h1 class="h-title">Status masak</h1>
      </div>
    </div>

    <ol class="steps" aria-label="Tahapan status pesanan">
      <li class="step {{ $tahap > 1 ? 'step--selesai' : ($tahap === 1 ? 'step--aktif' : '') }}" @if($tahap === 1) aria-current="step" @endif>
        <i>@if($tahap > 1)✓@else 1 @endif</i><span>Menunggu</span>
      </li>
      <li class="step {{ $tahap > 2 ? 'step--selesai' : ($tahap === 2 ? 'step--aktif' : '') }}" @if($tahap === 2) aria-current="step" @endif>
        <i>@if($tahap > 2)✓@else 2 @endif</i><span>Dimasak</span>
      </li>
      <li class="step {{ $tahap === 3 ? 'step--aktif' : '' }}" @if($tahap === 3) aria-current="step" @endif>
        <i>3</i><span>Siap Antar</span>
      </li>
    </ol>
  </header>

  <section class="ops-list">
    @if ($sukses)
    <div class="ops-banner ops-banner--sukses" role="status">✓ {{ $sukses }}</div>
    @endif

    @if ($galat)
    <div class="ops-banner ops-banner--galat" role="alert">{{ $galat }}</div>
    @endif

    @if ($antrean->isNotEmpty())
    <div class="ops-selector" role="group" aria-label="Pilih pesanan aktif">
      @foreach ($antrean as $idx => $itemAntrean)
      <button
        type="button"
        class="sel-chip {{ $aktif?->id === $itemAntrean->id ? 'on' : '' }}"
        wire:click="pilihPesanan({{ $itemAntrean->id }})"
      >
        #{{ $idx + 1 }} · Meja {{ str_pad((string) $itemAntrean->nomor_meja, 2, '0', STR_PAD_LEFT) }}
      </button>
      @endforeach
    </div>
    @endif

    @if ($aktif)
      <article class="nota-card {{ $status === \App\Enums\StatusPesanan::Dimasak ? 'nota-card--dimasak' : ($status === \App\Enums\StatusPesanan::SiapAntar ? 'nota-card--siap' : '') }}">
        <div class="nota-card__head">
          <div class="urut"><small>Ke</small><b>{{ $posisiFifo ?? '–' }}</b></div>
          <div class="meja-info">
            <span class="meja-info__no">Meja {{ str_pad((string) $aktif->nomor_meja, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="meja-info__pos">Posisi {{ $aktif->posisi_meja->value }}</span>
          </div>
          <span class="badge {{ $status === \App\Enums\StatusPesanan::Dimasak ? 'badge--masak' : ($status === \App\Enums\StatusPesanan::SiapAntar ? 'badge--siap' : 'badge--tunggu') }}">
            {{ $status->value }}
          </span>
        </div>

        <div class="nota-card__sep"></div>

        <ul class="nota-card__items">
          @foreach ($aktif->item as $it)
          <li>
            <b>{{ $it->jumlah }}×</b>
            <span>{{ $it->menu?->nama ?? 'Menu' }}@if($it->varian) <em class="varian-tag">({{ $it->varian }})</em>@endif</span>
          </li>
          @endforeach
        </ul>
      </article>

      @if ($notifSiapAntar)
      <div class="ops-notif">
        <b>Pelayan diberi tahu</b>
        <span>Meja {{ $notifSiapAntar['nomor_meja'] }} · {{ $notifSiapAntar['posisi_meja'] }} siap diantar</span>
        @if ($aktif->waktu_siap)
        <small>Waktu siap: {{ $aktif->waktu_siap->format('H:i') }} WIB</small>
        @endif
      </div>
      @endif

      <div class="ops-info">
        <p>Satu masakan sekitar 2–3 menit.</p>
      </div>

      <div class="ops-aksi-stack">
        @if ($status === \App\Enums\StatusPesanan::Menunggu)
          <button type="button" class="btn-ops btn-ops--mulai" wire:click="mulaiMasak({{ $aktif->id }})" wire:loading.attr="disabled">
            MULAI MASAK
          </button>
        @elseif ($status === \App\Enums\StatusPesanan::Dimasak)
          <button type="button" class="btn-ops btn-ops--selesai" wire:click="selesaiDimasak({{ $aktif->id }})" wire:loading.attr="disabled">
            TANDAI SIAP ANTAR
          </button>
        @endif

        <a class="btn-ops btn-ops--ghost" href="{{ route('dapur.antrean') }}">KEMBALI KE ANTREAN</a>
        <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
      </div>
    @else
      <div class="empty-state">
        <h2>Tidak ada pesanan aktif</h2>
        <p>Seluruh pesanan di dapur sudah selesai atau belum ada pesanan masuk.</p>
        <a class="btn-ops btn-ops--primary" href="{{ route('dapur.antrean') }}">LIHAT ANTREAN DAPUR</a>
        <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
      </div>
    @endif
  </section>

  @include('partials.pawon-nav')
</main>