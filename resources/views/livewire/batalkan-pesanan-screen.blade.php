<main class="pw-beranda frame pw-ops" data-name="UC-07 · [Kasir] Batalkan Pesanan">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <p class="h-sub">Kasir · {{ $labelCabang }}</p>
        <h1 class="h-title">Batalkan pesanan</h1>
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

    @forelse ($daftarPesanan as $p)
      <article class="nota-card {{ $aktif?->id === $p->id ? 'nota-card--selected' : '' }}" wire:key="batal-{{ $p->id }}">
        <button type="button" class="nota-card__pick" wire:click="pilihPesanan({{ $p->id }})">
          <div class="meja-info">
            <span class="meja-info__no">Meja {{ str_pad((string) $p->nomor_meja, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="meja-info__pos">Posisi {{ $p->posisi_meja->value }} · {{ \App\Support\Rupiah::format($p->total_harga) }}</span>
          </div>
          <span class="badge badge--tunggu">{{ $p->status->value }}</span>
        </button>

        @if ($aktif?->id === $p->id)
          <div class="nota-card__sep"></div>
          <ul class="nota-card__items">
            @foreach ($p->item as $it)
            <li>
              <b>{{ $it->jumlah }}×</b>
              <span>{{ $it->menu?->nama ?? 'Menu' }}@if($it->varian) <em class="varian-tag">({{ $it->varian }})</em>@endif</span>
            </li>
            @endforeach
          </ul>
        @endif
      </article>
    @empty
      <div class="empty-state">
        <h2>Tidak ada pesanan yang bisa dibatalkan</h2>
        <p>Pesanan berstatus Lunas atau Dibatalkan tidak dapat dibatalkan ulang.</p>
      </div>
    @endforelse

    @if ($aktif)
      <form class="bayar-form" wire:submit="batalkanPesanan">
        <label class="form-lbl" for="alasan-batal">Alasan pembatalan (wajib)</label>
        <textarea
          id="alasan-batal"
          class="ops-textarea"
          rows="3"
          placeholder="Tulis alasan pembatalan pesanan..."
          wire:model="alasanPembatalan"
          @error('alasan_pembatalan') aria-invalid="true" @enderror
        ></textarea>
        @error('alasan_pembatalan')
          <p class="field-err" role="alert">{{ $message }}</p>
        @enderror

        <span class="form-lbl">Kondisi masakan</span>
        <div class="kondisi-group" role="group" aria-label="Kondisi masakan batal">
          @foreach (\App\Enums\KondisiMasakanBatal::cases() as $k)
          <button
            type="button"
            class="k-btn {{ $kondisiMasakanBatal === $k->value ? 'on' : '' }}"
            wire:click="$set('kondisiMasakanBatal', '{{ $k->value }}')"
            aria-pressed="{{ $kondisiMasakanBatal === $k->value ? 'true' : 'false' }}"
          >{{ $k->value }}</button>
          @endforeach
        </div>

        <button type="submit" class="btn-ops btn-ops--danger" wire:loading.attr="disabled">
          BATALKAN PESANAN
        </button>
      </form>
    @endif

    <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
  </section>

  @include('partials.pawon-nav')
</main>