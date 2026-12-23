<main class="pw-beranda frame" data-name="02-Beranda [UC-11][{{ $peran }}]">

  <header class="{{ $kelasHero }}">
    <div class="hero-top">
      <div>
        <div class="sapa">Selamat datang</div>
        <div class="peran">{{ $peran }}</div>
      </div>
      <button class="keluar" type="button" aria-label="Keluar" wire:click="keluar"><svg class="i"><use href="#out"/></svg></button>
    </div>
    <div class="cabang" role="group" aria-label="Cabang">
      @foreach ($cabangList as $c)
        @if ($bisaPilihCabang)
      <button type="button" class="{{ $c['kelas'] }}" wire:click="pilihCabang({{ $c['id'] }})">@if ($c['aktif'])<span class="dot"></span>@endif{{ $c['label'] }}</button>
        @else
      <span class="{{ $c['kelas'] }}"><span class="dot"></span>{{ $c['label'] }}</span>
        @endif
      @endforeach
    </div>
  </header>

  @if ($kartuOmzet)
  <a class="omzet" href="{{ $kartuOmzet['path'] }}" data-name="Omzet Harian">
    <span class="ico"><svg class="i"><use href="#chart"/></svg></span>
    <span class="t"><b>Omzet Harian</b><span class="nilai">{{ $kartuOmzet['nilai'] }}</span><span class="s">Tunai dan QRIS hari ini</span></span>
    <svg class="i go"><use href="#next"/></svg>
  </a>
  @endif

  @if ($kartuStok)
  <a class="{{ $kartuStok['kelas'] }}" href="{{ $kartuStok['path'] }}" data-name="Stok Kritis">
    <span class="ico"><svg class="i"><use href="#{{ $kartuStok['ikon'] }}"/></svg></span>
    <span class="t"><b>Stok Kritis</b><span class="s">{{ $kartuStok['ringkas'] }}</span></span>
    <svg class="i go"><use href="#next"/></svg>
  </a>
  @endif

  <section class="isi">
    @foreach ($grupMenu as $g)
    <div>
      <div class="judul">{{ $g['judul'] }}</div>
      <div class="grid">
        @foreach ($g['tile'] as $t)
        <a class="tile {{ $g['gaya'] }}" href="{{ $t['path'] }}" data-name="{{ $t['label'] }}"><span class="ic"><svg class="i"><use href="#{{ $t['ikon'] }}"/></svg></span>{{ $t['label'] }}</a>
        @endforeach
      </div>
    </div>
    @endforeach
  </section>

  <nav class="nav" aria-label="Navigasi utama" style="--n: {{ $jumlahNav }}">
    @foreach ($nav as $n)
    <a href="{{ $n['path'] }}" class="{{ $n['kelas'] }}"><svg class="i"><use href="#{{ $n['ikon'] }}"/></svg>{{ $n['label'] }}</a>
    @endforeach
  </nav>

</main>
