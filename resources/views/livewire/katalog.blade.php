<div><x-layar judul="Katalog Menu">
  <div class="ops-filters">@foreach ($cabang as $c)<button class="f-chip" aria-pressed="{{ $c->id === $cabangId ? 'true' : 'false' }}" wire:click="pilihCabang({{ $c->id }})">{{ $c->label }}</button>@endforeach</div>
  <div class="kartu">
    <input class="isian" placeholder="Nama menu baru" aria-label="Nama menu" wire:model="nama">
    <select class="isian" aria-label="Kategori" wire:model="kategori"><option>Makanan</option><option>Minuman</option><option>Tambahan</option></select>
    <input class="isian" inputmode="numeric" placeholder="Harga (Rp)" aria-label="Harga" wire:model="harga">
    <button class="btn-ops btn-ops--primary" wire:click="tambah">TAMBAH MENU</button>
  </div>
  @foreach ($daftar as $mc)
    <article class="kartu" wire:key="m{{ $mc->id }}">
      <b>{{ $mc->menu->nama }} — {{ \App\Support\Rupiah::format($mc->harga) }}</b>
      <input class="isian" inputmode="numeric" placeholder="Harga baru" aria-label="Harga baru {{ $mc->menu->nama }}" wire:model="hargaBaru.{{ $mc->id }}">
      <button class="btn-ops" wire:click="simpanHarga({{ $mc->id }})">SIMPAN HARGA</button>
      <button class="btn-ops" wire:click="ubahTersedia({{ $mc->id }})">{{ $mc->tersedia ? 'TERSEDIA — tandai habis' : 'HABIS — tandai tersedia' }}</button>
    </article>
  @endforeach
</x-layar></div>
