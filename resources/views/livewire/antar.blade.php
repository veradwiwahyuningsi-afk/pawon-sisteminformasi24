<div wire:poll.5s><x-layar judul="Siap Antar">
  @forelse ($daftar as $p)
    <article class="kartu"><b>Meja {{ $p->nomor_meja }} · {{ $p->posisi_meja->value }}</b>
      @foreach ($p->item as $i)<p>{{ $i->jumlah }} × {{ $i->menu->nama }} {{ $i->varian }}</p>@endforeach
    </article>
  @empty <p>Belum ada masakan siap antar.</p> @endforelse
</x-layar></div>
