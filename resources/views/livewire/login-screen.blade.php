<main class="pw-login frame" id="frame-01" data-name="[UC-16][Semua peran] Login" data-state="{{ $keadaan }}">

  @include('partials.pawon-login-brand')

  <form class="nota" wire:submit="masuk" data-name="Kartu Nota Login" novalidate>
    <div class="nota-body" data-name="Isi Form">
      <div class="nota-head t-label" aria-hidden="true">Masuk ke akun</div>

      @if ($galat)
      <div class="alert t-label" role="alert" data-name="Pesan Galat">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg>
        <span>{{ $galat }}</span>
      </div>
      @endif

      <div class="field" data-name="Kolom Username">
        <label class="t-label" for="username">Username</label>
        <div class="box">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5A4638" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
          <input id="username" name="username" wire:model="username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Ketik username Anda">
        </div>
      </div>

      <div class="field" data-name="Kolom PIN" x-data="{ lihat: false }">
        <label class="t-label" for="pin">PIN</label>
        <div class="box">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#5A4638" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
          <input id="pin" name="pin" wire:model="pin" type="password" x-bind:type="lihat ? 'text' : 'password'" inputmode="numeric" autocomplete="current-password" placeholder="Ketik PIN">
          <button class="btn-ghost t-label" type="button" aria-controls="pin" x-on:click="lihat = ! lihat" x-bind:aria-pressed="lihat">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <span x-text="lihat ? 'Sembunyi' : 'Lihat'">Lihat</span>
          </button>
        </div>
      </div>

      <button class="btn-main t-label" type="submit" data-name="Tombol Masuk">
        <span>Masuk</span>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>

      <a class="link t-label" href="#bantuan" data-name="Tautan Bantuan">Lupa PIN? Hubungi Pemilik.</a>
    </div>

    <div class="perf" aria-hidden="true" data-name="Perforasi"><i class="l"></i><i class="r"></i></div>

    <div class="stub" data-name="Stub Peran">
      <p class="t-label">Menu menyesuaikan peran akun:</p>
      <div class="chips" data-name="Daftar Peran">
        <span class="chip t-label"><i></i>Pemilik</span>
        <span class="chip t-label"><i></i>Kasir</span>
        <span class="chip t-label"><i></i>Pelayan</span>
        <span class="chip t-label"><i></i>Helper Dapur</span>
        <span class="chip t-label"><i></i>Koki</span>
      </div>
    </div>
  </form>

  <footer class="foot t-label" data-name="Kaki">Sistem Informasi Penjualan dan Persediaan Barang</footer>
</main>
