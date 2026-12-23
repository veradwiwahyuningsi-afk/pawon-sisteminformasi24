@php $semua = \App\Enums\PeranPengguna::cases(); @endphp
<main class="pw-beranda frame pw-ops" data-name="UC-19 · Kelola Akun">
  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">←</a>
      <div class="ops-title"><p class="h-sub">Pemilik</p><h1 class="h-title">Kelola akun</h1></div>
    </div>
  </header>
  <section class="ops-list">
    @if ($sukses) <div class="ops-banner ops-banner--sukses" role="status">{{ $sukses }}</div> @endif
    @if ($errors->any()) <div class="ops-banner ops-banner--galat" role="alert">{{ $errors->first() }}</div> @endif

    <form class="bayar-form" wire:submit="simpan">
      <input class="ops-input" wire:model="nama" placeholder="Nama" aria-label="Nama">
      <input class="ops-input" wire:model="username" placeholder="Username" aria-label="Username">
      <input class="ops-input" type="password" inputmode="numeric" wire:model="pin" placeholder="PIN (min. 6 digit)" aria-label="PIN">
      <select class="ops-input" wire:model="cabangId" aria-label="Cabang">
        <option value="">Tanpa cabang khusus</option>
        @foreach ($cabangList as $c) <option value="{{ $c->id }}">{{ $c->label }}</option> @endforeach
      </select>
      @foreach ($semua as $p)
        <label><input type="checkbox" wire:model="peran" value="{{ $p->value }}"> {{ $p->value }}</label>
      @endforeach
      <button type="submit" class="btn-ops btn-ops--primary">Tambah akun</button>
    </form>

    @foreach ($daftar as $a)
      <article class="nota-card {{ $a->aktif ? '' : 'nota-card--muted' }}" wire:key="akun-{{ $a->id }}">
        <b>{{ $a->nama }} ({{ $a->username }})</b>
        <div>
          @foreach ($a->daftarPeran() as $p) <span class="badge badge--tunggu">{{ $p->value }}</span> @endforeach
          <span class="badge {{ $a->aktif ? 'badge--siap' : 'badge--muted' }}">{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</span>
        </div>
        @if ($ubahId === $a->id)
          @foreach ($semua as $p)
            <label><input type="checkbox" wire:model="peranUbah" value="{{ $p->value }}"> {{ $p->value }}</label>
          @endforeach
          <button type="button" class="btn-ops btn-ops--sm btn-ops--primary" wire:click="simpanPeran">Simpan peran</button>
        @else
          <button type="button" class="btn-ops btn-ops--sm btn-ops--ghost" wire:click="pilihUbah({{ $a->id }})">Ubah peran</button>
        @endif
        <input class="ops-input" type="password" inputmode="numeric" wire:model="pinBaru.{{ $a->id }}" placeholder="PIN baru" aria-label="PIN baru {{ $a->nama }}">
        <button type="button" class="btn-ops btn-ops--sm btn-ops--ghost" wire:click="resetPin({{ $a->id }})">Reset PIN</button>
        <button type="button" class="btn-ops btn-ops--sm {{ $a->aktif ? 'btn-ops--danger' : 'btn-ops--selesai' }}" wire:click="ubahAktif({{ $a->id }}, {{ $a->aktif ? 'false' : 'true' }})">{{ $a->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
      </article>
    @endforeach
  </section>
  @include('partials.pawon-nav')
</main>
