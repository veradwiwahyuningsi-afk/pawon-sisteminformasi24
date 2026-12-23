<main class="pw-beranda frame pw-ops" data-name="TRANSFER_STOK · Transfer stok">
  <header class="ops-header">
    <div class="ops-top">
      <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali ke Beranda">←</a>
      <div class="ops-title"><p class="h-sub">Pemilik</p><h1 class="h-title">Transfer stok</h1></div>
    </div>
  </header>
  <section class="ops-list">
    @if ($sukses) <div class="ops-banner ops-banner--sukses" role="status">{{ $sukses }}</div> @endif
    @if ($errors->any()) <div class="ops-banner ops-banner--galat" role="alert">{{ $errors->first() }}</div> @endif
    <form class="bayar-form" wire:submit="simpan">
      <label class="form-lbl" for="bahanId">Bahan</label>
      <select id="bahanId" class="ops-input" wire:model="bahanId">
        <option value="">Pilih bahan</option>
        @foreach ($daftarBahan as $b) <option value="{{ $b->id }}">{{ $b->nama }} ({{ $b->satuan }})</option> @endforeach
      </select>
      <label class="form-lbl" for="lokasiId">Lokasi asal</label>
      <select id="lokasiId" class="ops-input" wire:model="lokasiId">
        <option value="">Pilih lokasi</option>
        @foreach ($daftarLokasi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
      </select>
      <label class="form-lbl" for="tujuanId">Lokasi tujuan</label>
      <select id="tujuanId" class="ops-input" wire:model="tujuanId">
        <option value="">Pilih lokasi</option>
        @foreach ($daftarLokasi as $id => $nama) <option value="{{ $id }}">{{ $nama }}</option> @endforeach
      </select>
      <label class="form-lbl" for="jumlah">Jumlah</label>
      <input id="jumlah" class="ops-input" type="number" step="0.001" min="0" wire:model="jumlah">
      <label class="form-lbl" for="catatan">Catatan (opsional)</label>
      <textarea id="catatan" class="ops-textarea" wire:model="catatan"></textarea>
      <button type="submit" class="btn-ops btn-ops--primary" wire:loading.attr="disabled">Simpan</button>
    </form>
    <a class="ops-link-beranda" href="{{ url('/stok/laporan') }}">Lihat Laporan Stok</a>
  </section>
  @include('partials.pawon-nav')
</main>
