@php $rp = fn ($n) => \App\Support\Rupiah::format((int) $n); @endphp
<main class="pw-beranda frame pw-ops">
  <style>@media print{.nav,.no-print{display:none!important}.pw-ops .ops-header{background:none;color:#000}}</style>
  <style>
    .pw-ops .ops-header{display:flex;flex-wrap:wrap;align-items:center;gap:12px}
    .pw-ops .ops-header .ops-back{order:-1}
    .pw-ops .pm-tab{display:grid;grid-template-columns:1fr 1fr;gap:8px;width:100%}
    .pw-ops .pm-tab a,.pw-ops .pm-cab button{min-height:48px;display:grid;place-items:center;border-radius:12px;background:rgba(0,0,0,.18);color:#fff;font-weight:700;text-decoration:none}
    .pw-ops .pm-tab a[aria-current="page"],.pw-ops .pm-cab button[aria-pressed="true"]{background:#fff;color:#7A2509}
    .pw-ops .pm-cab{display:flex;gap:8px;width:100%}.pw-ops .pm-cab button{flex:1}
    .pw-ops select[aria-label="Cabang"]{display:none}
    .pw-ops .pm-tgl{display:flex;justify-content:space-between;align-items:center}
    .pw-ops .pm-tgl button{min-width:48px;min-height:48px;font-size:24px}
    .pw-ops .pm-bar{display:flex;height:8px;border-radius:8px;overflow:hidden;background:#EADCC4}
    .pw-ops .pm-dua{display:grid;grid-template-columns:1fr 1fr;gap:8px}
  </style>
  <header class="ops-header">
    <h1 class="h-title">{{ ['omzet'=>'Omzet','terlaris'=>'Menu terlaris','riwayat'=>'Riwayat transaksi','stok'=>'Laporan stok','ekspor'=>'Ekspor PDF'][$jenis] }}</h1>
    <a class="ops-back no-print" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">←</a>
    @if ($jenis !== 'stok')
      <nav class="pm-tab no-print" aria-label="Jenis laporan">
        @foreach (['omzet' => 'Omzet', 'terlaris' => 'Terlaris', 'riwayat' => 'Riwayat', 'ekspor' => 'Ekspor PDF'] as $k => $label)
          @if (app(\App\Services\KontrolAkses::class)->verifikasiHakAkses(auth()->user(), \App\Livewire\LaporanScreen::UC[$k]))
            <a href="{{ url('/laporan/'.$k) }}" @if ($jenis === $k) aria-current="page" @endif>{{ $label }}</a>
          @endif
        @endforeach
      </nav>
      <div class="pm-cab no-print" role="group" aria-label="Pilih cabang">
        @foreach ($cabangList as $c)
          <button type="button" wire:key="pm-cab-{{ $c->id }}" wire:click="$set('cabangId', {{ $c->id }})" aria-pressed="{{ $cabangId === $c->id ? 'true' : 'false' }}">{{ $c->label }}</button>
        @endforeach
      </div>
    @endif
  </header>
  <section class="ops-list">
    @if ($jenis === 'stok')
      @forelse ($stok as $s)
        <article class="nota-card">
          <b>{{ $s->bahan->nama }} · {{ $lokasi[$s->lokasi_id] ?? '-' }}</b>
          <span>{{ (float) $s->jumlah }} {{ $s->bahan->satuan }} (minimum {{ (float) $s->bahan->stok_minimum }})</span>
          @if ((float) $s->jumlah <= (float) $s->bahan->stok_minimum) <span class="badge badge--masak">Kritis</span> @endif
        </article>
      @empty
        <div class="empty-state">Belum ada data stok</div>
      @endforelse
      <h2 class="ops-subjudul">20 mutasi terakhir</h2>
      @forelse ($mutasi as $m)
        <p>{{ $m->created_at?->format('d/m H:i') }} · {{ $m->getRawOriginal('jenis') }} · {{ (float) $m->jumlah_perubahan }} · {{ $m->catatan }}</p>
      @empty
        <p>Belum ada mutasi</p>
      @endforelse
    @else
      <div class="pm-tgl no-print">
        <button type="button" wire:click="geserHari(-1)" aria-label="Hari sebelumnya">‹</button>
        <b>{{ \Illuminate\Support\Carbon::parse($dari)->locale('id')->translatedFormat('d M Y') }}</b>
        <button type="button" wire:click="geserHari(1)" aria-label="Hari berikutnya">›</button>
      </div>
      <div class="bayar-form">
        <p>Cabang: <b>{{ $cabangList->firstWhere('id', $cabangId)?->label }}</b> · {{ $dari }} s.d. {{ $sampai }}</p>
        <select class="ops-input no-print" wire:model.live="cabangId" aria-label="Cabang">
          @foreach ($cabangList as $c) <option value="{{ $c->id }}">{{ $c->label }}</option> @endforeach
        </select>
        <input class="ops-input no-print" type="date" wire:model.live="dari" aria-label="Dari tanggal">
        <input class="ops-input no-print" type="date" wire:model.live="sampai" aria-label="Sampai tanggal">
        @if ($pesanPeriode) <p class="no-print" role="alert">{{ $pesanPeriode }}</p> @endif
      </div>

      @php
        $tunai = (int) $trx->filter(fn ($x) => $x->metode_bayar->value === 'Tunai')->sum('total_nett');
        $qris = (int) $trx->filter(fn ($x) => $x->metode_bayar->value === 'QRIS')->sum('total_nett');
        $persen = ($tunai + $qris) > 0 ? (int) round($tunai * 100 / ($tunai + $qris)) : 0;
      @endphp
      @if ($jenis === 'riwayat')
        <article class="nota-card">
          <p>Total transaksi lunas</p>
          <h2>{{ $rp($tunai + $qris) }}</h2>
          <div class="pm-dua"><p>Tunai<br><b>{{ $rp($tunai) }}</b></p><p>QRIS<br><b>{{ $rp($qris) }}</b></p></div>
          <p>{{ $trx->count() }} transaksi</p>
        </article>
      @endif
      @if (in_array($jenis, ['omzet', 'ekspor']))
        <article class="nota-card">
          <h2>{{ $pernah ? $rp($omzet) : 'Belum tercatat' }}</h2>
          <p>{{ $trx->count() }} transaksi Lunas</p>
          @foreach (\App\Enums\MetodeBayar::cases() as $m)
            <p>{{ $m->value }}: {{ $rp($trx->where('metode_bayar', $m)->sum('total_nett')) }}</p>
          @endforeach
        </article>
      @endif
      @if ($jenis === 'omzet')
        <div class="pm-bar" role="img" aria-label="Tunai {{ $persen }} persen">
          @if ($tunai + $qris > 0)
            <span style="width:{{ $persen }}%;background:#A63A22"></span>
            <span style="width:{{ 100 - $persen }}%;background:#2F7D45"></span>
          @endif
        </div>
        <div class="pm-dua">
          <article class="nota-card">Tunai ({{ $persen }}%)<br><b>{{ $rp($tunai) }}</b></article>
          <article class="nota-card">QRIS ({{ $tunai + $qris > 0 ? 100 - $persen : 0 }}%)<br><b>{{ $rp($qris) }}</b></article>
        </div>
        @if ($terlaris->isNotEmpty())
          <article class="nota-card">
            <p>★ Menu terlaris · {{ $cabangList->firstWhere('id', $cabangId)?->label }}</p>
            <b>{{ $terlaris->first()->menu->nama }}</b>
            <p>{{ $terlaris->first()->porsi }} porsi terjual</p>
          </article>
        @endif
        <h2 class="ops-subjudul">Transaksi lunas</h2>
        @forelse ($trx as $x)
          <article class="nota-card" wire:key="pm-trx-{{ $x->id }}">
            <b>Meja {{ $x->pesanan->nomor_meja }} · {{ $x->pesanan->posisi_meja->value }}</b> · {{ $rp($x->total_nett) }}
            <p>{{ $x->waktu_bayar->format('H:i') }} · {{ $x->metode_bayar->value }}</p>
          </article>
        @empty
          <div class="empty-state">Belum ada transaksi</div>
        @endforelse
      @endif
      @if (in_array($jenis, ['terlaris', 'ekspor']))
        @forelse ($terlaris as $i => $t)
          <article class="nota-card">{{ $i + 1 }}. {{ $t->menu->nama }} · {{ $t->porsi }} porsi · {{ $rp($t->pendapatan) }}</article>
        @empty
          <div class="empty-state">Belum ada penjualan</div>
        @endforelse
      @endif
      @if (in_array($jenis, ['riwayat', 'ekspor']))
        @forelse ($trx as $x)
          <details class="nota-card" wire:key="trx-{{ $x->id }}" @if($jenis === 'ekspor') open @endif>
            <summary>{{ $x->waktu_bayar->format('d/m H:i') }} · Meja {{ $x->pesanan->nomor_meja }} {{ $x->pesanan->posisi_meja->value }} · {{ $rp($x->total_nett) }} · {{ $x->metode_bayar->value }}</summary>
            @foreach ($x->pesanan->item as $it) <p>{{ $it->jumlah }}× {{ $it->menu->nama }} {{ $it->varian }} · {{ $rp($it->subtotal) }}</p> @endforeach
          </details>
        @empty
          <div class="empty-state">Belum ada transaksi</div>
        @endforelse
      @endif
      @if ($jenis === 'ekspor')
        <button type="button" class="btn-ops btn-ops--primary no-print" onclick="window.print()">Cetak / Simpan PDF</button>
      @endif
    @endif
  </section>
  @include('partials.pawon-nav')
</main>
