@php $rp = fn ($n) => \App\Support\Rupiah::format((int) $n); @endphp
<main class="pw-beranda frame pw-ops" data-name="UC-01 · [Pemilik] Kelola Katalog Menu">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <p class="h-sub">Pemilik · Katalog</p>
        <h1 class="h-title">Kelola Katalog Menu</h1>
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

    {{-- Form tambah / ubah menu --}}
    <form class="bayar-form" wire:submit="simpan">
      <span class="form-lbl">{{ $menuIdDiubah ? 'Ubah menu' : 'Tambah menu baru' }}</span>

      <label class="form-lbl" for="menu-nama">Nama menu</label>
      <input
        id="menu-nama"
        class="ops-input"
        type="text"
        wire:model="nama"
        @error('nama') aria-invalid="true" @enderror
      >
      @error('nama') <p class="field-err" role="alert">{{ $message }}</p> @enderror

      <span class="form-lbl">Kategori</span>
      <div class="metode-toggle" role="group" aria-label="Kategori menu">
        @foreach (['Makanan', 'Minuman', 'Tambahan'] as $kat)
        <button
          type="button"
          class="m-btn {{ $kategori === $kat ? 'on' : '' }}"
          wire:click="pilihKategori('{{ $kat }}')"
          aria-pressed="{{ $kategori === $kat ? 'true' : 'false' }}"
        >{{ $kat }}</button>
        @endforeach
      </div>
      @error('kategori') <p class="field-err" role="alert">{{ $message }}</p> @enderror

      <label class="form-lbl" for="menu-varian">Varian (pisahkan dengan koma, kosongkan jika tanpa varian)</label>
      <input
        id="menu-varian"
        class="ops-input"
        type="text"
        placeholder="mis. Tempe, Telur"
        wire:model="varianInput"
      >

      <div class="dinamis-row">
        <label for="menu-harga-min">Harga minimum (Rp, kosongkan jika harga tetap)</label>
        <input id="menu-harga-min" type="number" min="1" inputmode="numeric" wire:model="hargaMin">
      </div>
      @error('harga_min') <p class="field-err" role="alert">{{ $message }}</p> @enderror

      <div class="dinamis-row">
        <label for="menu-harga-maks">Harga maksimum (Rp, kosongkan jika harga tetap)</label>
        <input id="menu-harga-maks" type="number" min="1" inputmode="numeric" wire:model="hargaMaks">
      </div>
      @error('harga_maks') <p class="field-err" role="alert">{{ $message }}</p> @enderror

      @if (! $menuIdDiubah)
        {{-- Harga per cabang hanya diisi saat menambah menu baru; ubah harga per cabang
             dilakukan lewat tombol "Simpan harga" pada daftar di bawah (updateHarga). --}}
        <span class="form-lbl">Harga per cabang (isi minimal satu cabang)</span>
        @foreach ($cabangList as $c)
        <div class="dinamis-row">
          <label for="harga-cabang-{{ $c->id }}">{{ $c->label }}</label>
          <input
            id="harga-cabang-{{ $c->id }}"
            type="text"
            inputmode="numeric"
            placeholder="Rp"
            wire:model="hargaCabang.{{ $c->id }}"
          >
        </div>
        @endforeach
        @error('harga_cabang') <p class="field-err" role="alert">{{ $message }}</p> @enderror
      @endif

      <div class="ops-aksi-stack">
        <button type="submit" class="btn-ops btn-ops--selesai" wire:loading.attr="disabled">
          {{ $menuIdDiubah ? 'Simpan perubahan' : 'Tambah ke katalog' }}
        </button>
        @if ($menuIdDiubah)
        <button type="button" class="btn-ops btn-ops--ghost" wire:click="batalUbah">Batal ubah</button>
        @endif
      </div>
    </form>

    <input class="ops-input" type="search" wire:model.live.debounce.300ms="cari"
      placeholder="Cari nama menu" aria-label="Cari nama menu">

    @forelse ($daftarMenu as $menu)
      @php $barisCabang = $hargaPerMenu->get($menu->id, collect()); @endphp
      <article class="menu-card" wire:key="menu-{{ $menu->id }}">
        <div class="menu-card__head">
          <div class="menu-card__info">
            <h2 class="menu-card__nama">{{ $menu->nama }}</h2>
            <p class="menu-card__meta">
              {{ $menu->kategori }}
              @if (! empty($menu->varian))
                · {{ implode(', ', $menu->varian) }}
              @endif
              @if ($menu->harga_min !== null && $menu->harga_maks !== null)
                · Rentang {{ $rp($menu->harga_min) }}–{{ $rp($menu->harga_maks) }}
              @endif
            </p>
          </div>
        </div>

        <div class="nota-card__sep"></div>

        <ul class="nota-card__items">
          @forelse ($barisCabang as $mc)
          <li class="item-harga" wire:key="mc-{{ $mc->id }}">
            <span>
              {{ $cabangList->firstWhere('id', $mc->cabang_id)?->label ?? 'Cabang #'.$mc->cabang_id }}
              <span class="badge {{ $mc->tersedia ? 'badge--siap' : 'badge--habis' }}">{{ $mc->tersedia ? 'Tersedia' : 'Habis' }}</span>
            </span>
            <span class="dinamis-row">
              <input
                type="text"
                inputmode="numeric"
                placeholder="{{ $rp($mc->harga) }}"
                wire:model="hargaEditInput.{{ $mc->cabang_id }}_{{ $menu->id }}"
                style="width:110px"
              >
              <button type="button" class="btn-ops btn-ops--sm btn-ops--ghost"
                wire:click="ubahHarga({{ $mc->cabang_id }}, {{ $menu->id }})">Simpan harga</button>
            </span>
          </li>
          @empty
            <li>Belum ada harga di cabang mana pun.</li>
          @endforelse
        </ul>

        <div class="nota-card__aksi">
          <button type="button" class="btn-ops btn-ops--sm btn-ops--ghost" wire:click="mulaiUbah({{ $menu->id }})">Ubah</button>
          <button type="button" class="btn-ops btn-ops--sm btn-ops--danger"
            wire:click="hapus({{ $menu->id }})"
            wire:confirm="Hapus menu {{ $menu->nama }} dari katalog? Riwayat pesanan lama tetap tersimpan.">Hapus</button>
        </div>
      </article>
    @empty
      <div class="empty-state">
        <h2>Belum ada menu</h2>
        <p>Tidak ada menu yang cocok dengan pencarian ini.</p>
      </div>
    @endforelse

    <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
  </section>

  @include('partials.pawon-nav')
</main>
