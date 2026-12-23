<div><x-layar judul="Omzet Harian">
  <div class="ops-filters">@foreach ($cabang as $c)<button class="f-chip" aria-pressed="{{ $c->id === $cabangId ? 'true' : 'false' }}" wire:click="pilihCabang({{ $c->id }})">{{ $c->label }}</button>@endforeach</div>
  <div class="kartu"><span>{{ $rekap['jumlah'] }} transaksi hari ini</span>
    <b style="font-size:28px">{{ $rekap['pernah'] ? \App\Support\Rupiah::format($rekap['total']) : 'Belum tercatat' }}</b></div>
  @foreach ($daftar as $t)
    <div class="kartu"><span>{{ $t->waktu_bayar->format('H:i') }} · Meja {{ $t->pesanan->nomor_meja }} · {{ $t->metode_bayar->value }}</span><b>{{ \App\Support\Rupiah::format($t->total_nett) }}</b></div>
  @endforeach
</x-layar></div>
