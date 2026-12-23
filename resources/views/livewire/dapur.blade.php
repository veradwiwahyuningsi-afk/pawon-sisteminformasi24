<div wire:poll.5s><x-layar judul="Antrean Dapur">
  @forelse ($daftar as $p)
    <article class="kartu" wire:key="p{{ $p->id }}">
      <b>Meja {{ $p->nomor_meja }} · {{ $p->posisi_meja->value }} — {{ $p->status->value }}</b>
      @foreach ($p->item as $i)<p>{{ $i->jumlah }} × {{ $i->menu->nama }} {{ $i->varian }}</p>@endforeach
      @if (app(\App\Services\KontrolAkses::class)->verifikasiHakAkses(auth()->user(), 'UC-13'))
        <button class="btn-ops btn-ops--primary" wire:click="lanjut({{ $p->id }})">{{ $p->status->value === 'Menunggu' ? 'MULAI MASAK' : 'SELESAI DIMASAK' }}</button>
      @endif
    </article>
  @empty <p>Belum ada antrean.</p> @endforelse
</x-layar></div>
