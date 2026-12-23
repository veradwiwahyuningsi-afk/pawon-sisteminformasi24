@php $rp = fn ($n) => \App\Support\Rupiah::format((int) $n); @endphp
<main class="pw-beranda frame pw-ops">
  <style>@media print{.nav,.no-print{display:none!important}.pw-ops .ops-header{background:none;color:#000}}</style>
  <header class="ops-header">
    <h1 class="h-title">{{ ['omzet'=>'Omzet','terlaris'=>'Menu terlaris','riwayat'=>'Riwayat transaksi','stok'=>'Laporan stok','ekspor'=>'Ekspor PDF'][$jenis] }}</h1>
    <a class="ops-back no-print" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">←</a>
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
      <div class="bayar-form">
        <p>Cabang: <b>{{ $cabangList->firstWhere('id', $cabangId)?->label }}</b> · {{ $dari }} s.d. {{ $sampai }}</p>
        <select class="ops-input no-print" wire:model.live="cabangId" aria-label="Cabang">
          @foreach ($cabangList as $c) <option value="{{ $c->id }}">{{ $c->label }}</option> @endforeach
        </select>
        <input class="ops-input no-print" type="date" wire:model.live="dari" aria-label="Dari tanggal">
        <input class="ops-input no-print" type="date" wire:model.live="sampai" aria-label="Sampai tanggal">
        @if ($pesanPeriode) <p class="no-print" role="alert">{{ $pesanPeriode }}</p> @endif
      </div>

      @if (in_array($jenis, ['omzet', 'ekspor']))
        <article class="nota-card">
          <h2>{{ $pernah ? $rp($trx->sum('total_nett')) : 'Belum tercatat' }}</h2>
          <p>{{ $trx->count() }} transaksi Lunas</p>
          @foreach (\App\Enums\MetodeBayar::cases() as $m)
            <p>{{ $m->value }}: {{ $rp($trx->where('metode_bayar', $m)->sum('total_nett')) }}</p>
          @endforeach
        </article>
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
