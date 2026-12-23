<main class="pw-beranda frame pw-ops" data-name="04 · [UC-02][Pelayan/Kasir] Catat Pesanan Meja">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <h1 class="h-title">Catat pesanan</h1>
        <p class="h-sub">{{ $labelCabang }} · pesanan meja</p>
      </div>
    </div>

    <div class="ctrls">
      <div>
        <label class="lbl" for="nomor-meja">Nomor meja</label>
        <input
          class="meja"
          id="nomor-meja"
          type="text"
          inputmode="numeric"
          maxlength="3"
          autocomplete="off"
          placeholder="Ketik"
          wire:model.live="nomorMeja"
          @if($galatMeja) aria-invalid="true" aria-describedby="err-meja" @endif
        >
      </div>
      <div>
        <span class="lbl" id="lbl-posisi">Posisi meja</span>
        <div class="posisi" role="group" aria-labelledby="lbl-posisi">
          @foreach (\App\Enums\PosisiMeja::cases() as $pos)
          <button
            type="button"
            wire:click="pilihPosisi('{{ $pos->value }}')"
            aria-pressed="{{ $posisiMeja === $pos->value ? 'true' : 'false' }}"
          >{{ $pos->value }}</button>
          @endforeach
        </div>
      </div>
    </div>

    @if ($galatMeja)
    <p class="ops-err-inline" id="err-meja" role="alert">{{ $galatMeja }}</p>
    @endif
  </header>

  <nav class="ops-filters" role="group" aria-label="Filter kategori">
    @foreach (['Semua', 'Makanan', 'Minuman', 'Tambahan'] as $kat)
    <button
      class="f-chip"
      type="button"
      wire:click="pilihKategori('{{ $kat }}')"
      aria-pressed="{{ $kategori === $kat ? 'true' : 'false' }}"
    >{{ $kat }}</button>
    @endforeach
  </nav>

  @if ($galat)
  <div class="ops-banner ops-banner--galat" role="alert">{{ $galat }}</div>
  @endif

  <section class="ops-list" aria-label="Pilih menu">
    <div class="menu-sheet">
      @forelse ($daftarMenu as $mc)
        @php
          $menu = $mc->menu;
          $isDinamis = $menu->harga_min !== null && $menu->harga_maks !== null;
          $varianList = $menu->varian ?? [];
        @endphp
        <article class="menu-card {{ $mc->tersedia ? '' : 'is-habis' }}" wire:key="menu-{{ $menu->id }}">
          <div class="menu-card__head">
            <div class="menu-card__info">
              <h2 class="menu-card__nama">{{ $menu->nama }}</h2>
              <p class="menu-card__meta {{ $isDinamis ? 'menu-card__meta--need' : '' }}">{{ $isDinamis ? 'ikut harga ayam pasar' : \App\Support\Rupiah::format($mc->harga) }}</p>
            </div>
            @if (! $mc->tersedia)
              <span class="badge badge--habis">Habis</span>
            @endif
          </div>

          @if ($mc->tersedia)
            @if ($isDinamis)
            <div class="dinamis-row">
              <input
                id="harga-{{ $menu->id }}"
                type="text"
                inputmode="numeric"
                placeholder="Rupiah"
                aria-label="Harga {{ $menu->nama }} untuk sesi ini"
                wire:model.live="hargaDinamis.{{ $menu->id }}"
              >
            </div>
            @endif

            @if ($varianList === [])
              @php $qty = (int) ($keranjangMap[$menu->id.'|'] ?? 0); @endphp
              <div class="stepper-row">
                <span class="stepper-row__lbl"></span>
                <div class="stepper">
                  <button type="button" class="step-btn" wire:click="kurangItem({{ $menu->id }})" @disabled($qty === 0) aria-label="Kurangi {{ $menu->nama }}">−</button>
                  <span class="step-qty" aria-live="polite">{{ $qty }}</span>
                  <button type="button" class="step-btn step-btn--plus" wire:click="tambahItem({{ $menu->id }})" aria-label="Tambah {{ $menu->nama }}">+</button>
                </div>
              </div>
            @else
              <div class="varian-list">
                @foreach ($varianList as $varian)
                  @php $qtyV = (int) ($keranjangMap[$menu->id.'|'.$varian] ?? 0); @endphp
                  <div class="stepper-row" wire:key="menu-{{ $menu->id }}-{{ $varian }}">
                    <span class="stepper-row__lbl"><span class="varian-pill">{{ $varian }}</span></span>
                    <div class="stepper">
                      <button type="button" class="step-btn" wire:click="kurangItem({{ $menu->id }}, '{{ $varian }}')" @disabled($qtyV === 0) aria-label="Kurangi {{ $menu->nama }} {{ $varian }}">−</button>
                      <span class="step-qty" aria-live="polite">{{ $qtyV }}</span>
                      <button type="button" class="step-btn step-btn--plus" wire:click="tambahItem({{ $menu->id }}, '{{ $varian }}')" aria-label="Tambah {{ $menu->nama }} {{ $varian }}">+</button>
                    </div>
                  </div>
                @endforeach
              </div>
            @endif
          @endif
        </article>
      @empty
        {{-- PERLU KONFIRMASI: teks empty state tidak ada di HTML final --}}
        <div class="empty-state">
          <h2>Belum ada menu</h2>
        </div>
      @endforelse
    </div>
  </section>

  <section class="ops-bottom-bar" aria-label="Ringkasan total">
    <div class="ops-sum">
      <span>Total · {{ $totalPorsi }} porsi</span>
      <b>{{ $rupiahTotal }}</b>
    </div>
    <button
      class="btn-ops btn-ops--primary"
      type="button"
      wire:click="kirimPesanan"
      wire:loading.attr="disabled"
      @disabled($totalPorsi === 0)
    >
      <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l19-9-9 19-2-8z"/></svg>
      KIRIM KE DAPUR
    </button>
    <p class="menu-card__meta">Pesanan masuk antrean dapur (FIFO).</p>
  </section>

  @if ($hasilKirim)
  <div class="ops-scrim" role="dialog" aria-modal="true" aria-labelledby="judul-sukses-kirim">
    <div class="ops-dialog">
      <h2 id="judul-sukses-kirim">Pesanan terkirim ke dapur</h2>
      <p><b>Meja {{ $hasilKirim['nomor_meja'] }} · {{ $hasilKirim['posisi_meja'] }}</b> · urutan antrean dapur: FIFO</p>

      <div class="result-card">
        <h3>Pesanan</h3>
        @foreach ($hasilKirim['item'] as $it)
          <div class="baris">
            <span>{{ $it['nama'].($it['varian'] ? ' ('.$it['varian'].')' : '') }} × {{ $it['jumlah'] }}</span>
            <b>{{ \App\Support\Rupiah::format($it['subtotal']) }}</b>
          </div>
        @endforeach
        <div class="baris">
          <span>Total (tanpa pajak dan biaya layanan)</span>
          <b>{{ \App\Support\Rupiah::format($hasilKirim['total']) }}</b>
        </div>
      </div>

      @foreach (session('peringatan_stok', []) as $peringatan)
        <p class="ops-warn" role="alert">{{ $peringatan }}</p>
      @endforeach

      <button type="button" class="btn-ops btn-ops--primary" wire:click="tutupKonfirmasi">CATAT PESANAN BARU</button>
    </div>
  </div>
  @endif

  @include('partials.pawon-nav')
</main>
