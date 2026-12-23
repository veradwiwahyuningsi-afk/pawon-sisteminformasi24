<x-layouts.mobile>
<main class="pw-beranda frame" data-name="Akses Ditolak">
  <section class="tolak" role="alert">
    <div class="tolak-ikon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/></svg></div>
    <h1>Akses Ditolak</h1>
    <p>Peran Anda tidak memiliki izin untuk membuka layar atau menjalankan aksi ini.</p>
    @auth
    <span class="tolak-peran">{{ auth()->user()->peran->value }}</span>
    @endauth
    <a class="tolak-tombol" href="{{ url('/') }}">Kembali ke Beranda</a>
  </section>
</main>
</x-layouts.mobile>
