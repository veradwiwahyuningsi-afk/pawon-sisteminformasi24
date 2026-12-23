@props(['judul'])
<main class="pw-beranda frame pw-ops">
  <header class="ops-header"><div class="ops-top">
    <a class="ops-back" href="{{ route('beranda') }}" aria-label="Kembali">&larr;</a>
    <h1 class="h-title">{{ $judul }}</h1>
  </div></header>
  <section class="ops-list" style="padding-top:16px">
    @foreach ($errors->all() as $e)<p class="ops-err-inline" role="alert">{{ $e }}</p>@endforeach
    {{ $slot }}
  </section>
  @include('partials.pawon-nav')
</main>
