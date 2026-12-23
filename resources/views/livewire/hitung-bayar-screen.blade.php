@php $rp = fn ($n) => \App\Support\Rupiah::format((int) $n); @endphp
<main class="pw-beranda frame pw-ops" data-name="UC-06 · [Kasir] Hitung & Bayar">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <p class="h-sub">Kasir · {{ $labelCabang }}</p>
        <h1 class="h-title">Hitung &amp; bayar</h1>
      </div>
    </div>
  </header>

  <section class="ops-list">
    @if ($galat)
    <div class="ops-banner ops-banner--galat" role="alert">{{ $galat }}</div>
    @endif

    @if ($ringkasanLunas)
      <article class="nota-card nota-card--siap">
        <div class="lunas-head" role="status">
          <h2>Pembayaran Lunas</h2>
          <p>Meja {{ $ringkasanLunas['nomor_meja'] }} ({{ $ringkasanLunas['posisi_meja'] }}) · {{ $ringkasanLunas['waktu_bayar'] }} WIB · Bukti digital #{{ $ringkasanLunas['id'] }}</p>
        </div>

        <div class="nota-card__sep"></div>

        <ul class="nota-card__items">
          @foreach ($ringkasanLunas['item'] as $it)
          <li class="item-harga">
            <span><b>{{ $it['jumlah'] }}×</b> {{ $it['nama'] }}@if($it['varian']) <em class="varian-tag">({{ $it['varian'] }})</em>@endif</span>
            <span>{{ $rp($it['subtotal']) }}</span>
          </li>
          @endforeach
        </ul>

        <div class="nota-card__sep"></div>

        <dl class="bayar-dl">
          <div class="is-total"><dt>Total Nett</dt><dd><b>{{ $rp($ringkasanLunas['total_nett']) }}</b></dd></div>
          <div><dt>Metode</dt><dd>{{ $ringkasanLunas['metode_bayar'] }}</dd></div>
          <div><dt>Diterima</dt><dd>{{ $rp($ringkasanLunas['nominal_diterima']) }}</dd></div>
          <div class="is-kembali"><dt>Kembalian</dt><dd><b>{{ $rp($ringkasanLunas['kembalian']) }}</b></dd></div>
        </dl>

        <button type="button" class="btn-ops btn-ops--primary" wire:click="kembaliKeDaftar">PESANAN BERIKUTNYA</button>
      </article>
    @else
      @if ($daftarPesanan->isNotEmpty())
      <div class="ops-selector" role="group" aria-label="Pilih pesanan yang dibayar">
        @foreach ($daftarPesanan as $p)
        <button
          type="button"
          class="sel-chip {{ $aktif?->id === $p->id ? 'on' : '' }}"
          wire:key="chip-{{ $p->id }}"
          wire:click="pilihPesanan({{ $p->id }})"
          aria-pressed="{{ $aktif?->id === $p->id ? 'true' : 'false' }}"
        >Meja {{ str_pad((string) $p->nomor_meja, 2, '0', STR_PAD_LEFT) }} · {{ $p->posisi_meja->value }}</button>
        @endforeach
      </div>
      @endif

      @if ($aktif)
        <article class="nota-card">
          <div class="nota-card__head">
            <div class="meja-info">
              <span class="meja-info__no">Meja {{ str_pad((string) $aktif->nomor_meja, 2, '0', STR_PAD_LEFT) }}</span>
              <span class="meja-info__pos">Posisi {{ $aktif->posisi_meja->value }}</span>
            </div>
            <span class="badge {{ $aktif->status === \App\Enums\StatusPesanan::SiapAntar ? 'badge--siap' : 'badge--tunggu' }}">{{ $aktif->status->value }}</span>
          </div>

          <div class="nota-card__sep"></div>

          <ul class="nota-card__items">
            @foreach ($aktif->item as $it)
            <li class="item-harga">
              <span><b>{{ $it->jumlah }}×</b> {{ $it->menu?->nama ?? 'Menu' }}@if($it->varian) <em class="varian-tag">({{ $it->varian }})</em>@endif</span>
              <span>{{ $rp($it->subtotal) }}</span>
            </li>
            @endforeach
          </ul>

          <div class="nota-card__sep"></div>

          <dl class="bayar-dl">
            <div class="is-total"><dt>Total Nett (pajak 0%, layanan 0%)</dt><dd><b>{{ $rp($aktif->total_harga) }}</b></dd></div>
          </dl>
        </article>

        <form class="bayar-form" wire:submit="prosesBayar">
          <span class="form-lbl">Metode bayar</span>
          <div class="metode-toggle" role="group" aria-label="Metode bayar">
            @foreach (\App\Enums\MetodeBayar::cases() as $m)
            <button
              type="button"
              class="m-btn {{ $metodeBayar === $m->value ? 'on' : '' }}"
              wire:click="pilihMetode('{{ $m->value }}')"
              aria-pressed="{{ $metodeBayar === $m->value ? 'true' : 'false' }}"
            >{{ $m->value }}</button>
            @endforeach
          </div>

          <label class="form-lbl" for="nominal-bayar">Nominal diterima (Rp)</label>
          <input
            id="nominal-bayar"
            class="ops-input"
            type="text"
            inputmode="numeric"
            placeholder="Ketik nominal"
            wire:model.live="nominalBayar"
            @if($metodeBayar === \App\Enums\MetodeBayar::Qris->value) readonly @endif
            @error('nominal_diterima') aria-invalid="true" @enderror
          >

          @if ($metodeBayar === \App\Enums\MetodeBayar::Tunai->value)
          <div class="quick-cash" role="group" aria-label="Nominal cepat">
            <button type="button" wire:click="isiNominal({{ $aktif->total_harga }})">Uang pas</button>
            @foreach ([20000, 50000, 100000] as $n)
            <button type="button" wire:click="isiNominal({{ $n }})">{{ number_format($n, 0, ',', '.') }}</button>
            @endforeach
          </div>
          @endif

          @if ($selisih !== null)
          <dl class="bayar-dl" aria-live="polite">
            <div class="is-kembali"><dt>{{ $selisih < 0 ? 'Kurang' : 'Kembalian' }}</dt><dd><b>{{ $rp(abs($selisih)) }}</b></dd></div>
          </dl>
          @endif

          <button type="submit" class="btn-ops btn-ops--selesai" wire:loading.attr="disabled">PROSES BAYAR</button>
        </form>
      @else
        <div class="empty-state">
          <h2>{{ $daftarPesanan->isEmpty() ? 'Tidak ada pesanan yang perlu dibayar' : 'Pilih pesanan yang akan dibayar' }}</h2>
          <p>Pesanan Lunas dan Dibatalkan tidak ditampilkan.</p>
        </div>
      @endif
    @endif

    <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
  </section>

  @include('partials.pawon-nav')
</main>
