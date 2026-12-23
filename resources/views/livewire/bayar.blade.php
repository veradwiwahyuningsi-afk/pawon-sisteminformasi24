<div><x-layar judul="Hitung & Bayar">
  @if ($pesan)<p class="kartu" role="status"><b>{{ $pesan }}</b></p>@endif
  @forelse ($daftar as $p)
    <article class="kartu" wire:key="p{{ $p->id }}">
      <b>Meja {{ $p->nomor_meja }} · {{ $p->posisi_meja->value }} — {{ $p->status->value }}</b>
      @foreach ($p->item as $i)<p>{{ $i->jumlah }} × {{ $i->menu->nama }} {{ $i->varian }} — {{ \App\Support\Rupiah::format($i->subtotal) }}</p>@endforeach
      <b>Total {{ \App\Support\Rupiah::format($p->total_harga) }}</b>
      <input class="isian" inputmode="numeric" placeholder="Uang diterima" aria-label="Uang diterima meja {{ $p->nomor_meja }}" wire:model="diterima.{{ $p->id }}">
      <button class="btn-ops btn-ops--primary" wire:click="bayar({{ $p->id }}, 'Tunai')">BAYAR TUNAI</button>
      <button class="btn-ops" wire:click="bayar({{ $p->id }}, 'QRIS')" wire:confirm="Pembayaran QRIS sudah diterima?">SUDAH BAYAR QRIS</button>
    </article>
  @empty <p>Tidak ada tagihan.</p> @endforelse
</x-layar></div>
