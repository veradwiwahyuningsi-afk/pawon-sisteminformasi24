<main class="pw-beranda frame pw-ops" data-name="UC-18 · [Pemilik] Kelola Data Bahan">
  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title"><p class="h-sub">Pemilik</p><h1 class="h-title">Data bahan</h1></div>
    </div>
  </header>

  <nav class="ops-filters" aria-label="Bagian">
    @foreach (['bahan' => 'Bahan', 'komposisi' => 'Komposisi menu'] as $kunci => $label)
    <button type="button" class="f-chip" wire:click="pilihTab('{{ $kunci }}')" aria-pressed="{{ $tab === $kunci ? 'true' : 'false' }}">{{ $label }}</button>
    @endforeach
  </nav>

  <section class="ops-list">
    @if ($sukses) <div class="ops-banner ops-banner--sukses" role="status">{{ $sukses }}</div> @endif
    @if ($errors->any()) <div class="ops-banner ops-banner--galat" role="alert">{{ $errors->first() }}</div> @endif

    @if ($tab === 'bahan')
      <form class="bayar-form" wire:submit="simpan">
        <label class="form-lbl" for="nama">Nama bahan</label>
        <input id="nama" class="ops-input" type="text" wire:model="nama">
        <label class="form-lbl" for="satuan">Satuan</label>
        <input id="satuan" class="ops-input" type="text" wire:model="satuan">
        <label class="form-lbl" for="minimum">Stok minimum</label>
        <input id="minimum" class="ops-input" type="number" step="0.001" min="0" wire:model="stokMinimum">
        <button type="submit" class="btn-ops btn-ops--primary">{{ $bahanIdDiubah ? 'Simpan perubahan' : 'Tambah bahan' }}</button>
        @if ($bahanIdDiubah) <button type="button" class="btn-ops btn-ops--ghost" wire:click="batalUbah">Batal</button> @endif
      </form>

      @forelse ($daftarBahan as $b)
        @php
          $baris = $stok->get($b->id, collect());
          $total = (float) $baris->sum('jumlah');
          $status = $total <= 0 ? 'Kosong' : ($total < (float) $b->stok_minimum ? 'Di bawah minimum' : 'Mencukupi');
        @endphp
        <article class="nota-card" wire:key="bahan-{{ $b->id }}">
          <div class="nota-card__head">
            <div class="meja-info">
              <span class="meja-info__no">{{ $b->nama }}</span>
              <span class="meja-info__pos">Total {{ $total }} {{ $b->satuan }} · minimum {{ (float) $b->stok_minimum }}</span>
              @foreach ($baris as $s)
                <span class="meja-info__pos">{{ $lokasi[$s->lokasi_id] ?? '-' }}: {{ (float) $s->jumlah }}</span>
              @endforeach
            </div>
            <span class="badge {{ $status === 'Mencukupi' ? 'badge--siap' : 'badge--tunggu' }}">{{ $status }}</span>
          </div>
          <div class="nota-card__aksi">
            <button type="button" class="btn-ops btn-ops--sm btn-ops--ghost" wire:click="mulaiUbah({{ $b->id }})">Ubah</button>
            <button type="button" class="btn-ops btn-ops--sm btn-ops--danger" wire:click="hapus({{ $b->id }})" wire:confirm="Hapus bahan {{ $b->nama }}?">Hapus</button>
          </div>
        </article>
      @empty
        <div class="empty-state"><h2>Belum ada bahan</h2></div>
      @endforelse
    @else
      <p class="ops-info">Takaran diisi manual oleh Pemilik setelah dikonfirmasi (G-21). Sistem tidak mengisi angka bawaan.</p>
      <form class="bayar-form" wire:submit="simpanKomposisi">
        <label class="form-lbl" for="menu">Menu</label>
        <select id="menu" class="ops-input" wire:model.live="menuId">
          <option value="">Pilih menu</option>
          @foreach ($daftarMenu as $m) <option value="{{ $m->id }}">{{ $m->nama }}</option> @endforeach
        </select>
        <label class="form-lbl" for="bahan">Bahan</label>
        <select id="bahan" class="ops-input" wire:model="bahanId">
          <option value="">Pilih bahan</option>
          @foreach ($daftarBahan as $b) <option value="{{ $b->id }}">{{ $b->nama }} ({{ $b->satuan }})</option> @endforeach
        </select>
        <label class="form-lbl" for="jumlah">Jumlah per porsi</label>
        <input id="jumlah" class="ops-input" type="number" step="0.001" min="0.001" wire:model="jumlahPerPorsi">
        <button type="submit" class="btn-ops btn-ops--primary">Simpan takaran</button>
      </form>
      @foreach ($komposisi as $k)
        <article class="nota-card" wire:key="komposisi-{{ $k->menu_id }}-{{ $k->bahan_id }}">
          <span class="meja-info__no">{{ $k->bahan->nama }}: {{ $k->jumlah_per_porsi }} {{ $k->bahan->satuan }} per porsi</span>
        </article>
      @endforeach
    @endif

    <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
  </section>

  @include('partials.pawon-nav')
</main>
