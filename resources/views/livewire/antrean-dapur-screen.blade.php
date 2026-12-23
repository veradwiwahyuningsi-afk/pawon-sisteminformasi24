<main class="pw-beranda frame pw-ops" wire:poll.5s data-name="05 · [UC-03][Helper Dapur/Koki] Antrean Dapur">

  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
      </a>
      <div class="ops-title">
        <p class="h-sub">{{ $peran }} · {{ $labelCabang }}</p>
        <h1 class="h-title">Antrean dapur</h1>
      </div>
    </div>

    <div class="stat">
      <div class="stat__box"><span class="stat__n">{{ $jumlahMenunggu }}</span><span class="stat__l">Menunggu</span></div>
      <div class="stat__box"><span class="stat__n">{{ $jumlahDimasak }}</span><span class="stat__l">Dimasak</span></div>
    </div>
  </header>

  <nav class="ops-filters" role="group" aria-label="Filter status">
    @foreach (['Semua', 'Menunggu', 'Dimasak'] as $st)
    <button
      class="f-chip"
      type="button"
      wire:click="pilihFilter('{{ $st }}')"
      aria-pressed="{{ $filterStatus === $st ? 'true' : 'false' }}"
    >{{ $st }}</button>
    @endforeach
  </nav>

  <section class="ops-list" aria-label="Antrean pesanan urut FIFO">
    @forelse ($daftarAntrean as $k)
      <article class="nota-card {{ $k['is_dimasak'] ? 'nota-card--dimasak' : '' }}" wire:key="dapur-{{ $k['id'] }}">
        <div class="nota-card__head">
          <div class="urut"><small>Ke</small><b>{{ $k['urut'] }}</b></div>
          <div class="meja-info">
            <span class="meja-info__no">Meja {{ $k['nomor_meja'] }}</span>
            <span class="meja-info__pos">Posisi {{ $k['posisi_meja'] }} · {{ $k['waktu_tunggu'] }}</span>
          </div>
          <span class="badge {{ $k['is_dimasak'] ? 'badge--masak' : 'badge--tunggu' }}">{{ $k['status'] }}</span>
        </div>

        <div class="nota-card__sep"></div>

        <ul class="nota-card__items">
          @foreach ($k['item'] as $it)
          <li>
            <b>{{ $it['jumlah'] }}×</b>
            <span>{{ $it['nama'] }}@if($it['varian']) <em class="varian-tag">({{ $it['varian'] }})</em>@endif</span>
          </li>
          @endforeach
        </ul>

        @if ($bisaKelolaStatus)
        <div class="nota-card__aksi">
          <a class="btn-ops btn-ops--sm btn-ops--primary" href="{{ route('dapur.status', ['pesanan' => $k['id']]) }}">
            {{ $k['is_dimasak'] ? 'LANJUTKAN STATUS' : 'KELOLA STATUS' }}
          </a>
        </div>
        @endif
      </article>
    @empty
      <div class="empty-state">
        <h2>Antrean kosong</h2>
        <p>Pesanan baru muncul otomatis di sini setelah dikirim dari halaman Catat Pesanan.</p>
      </div>
    @endforelse
  </section>

  <div class="ops-info">
    <p>Urut dari yang masuk lebih dulu (FIFO) · diperbarui otomatis tiap 5 detik. Satu masakan sekitar 2–3 menit.</p>
    <a class="ops-link-beranda" href="{{ route('beranda') }}">Kembali ke Beranda</a>
  </div>

  @include('partials.pawon-nav')
</main>