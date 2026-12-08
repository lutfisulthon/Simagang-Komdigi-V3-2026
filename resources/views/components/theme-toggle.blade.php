{{--
    Tombol mode gelap tersendiri (sejajar dengan lonceng dan gerigi di top bar). Satu klik = ganti tema terang/gelap.
    Perilakunya ada di public/js/dark-mode.js lewat atribut [data-theme-switch] (aria-checked disinkronkan di sana);
    pastikan layouts.partials.theme-head dimuat di <head>.
--}}
<button type="button" {{ $attributes->class(['sm-theme__btn', 'sm-theme__btn--toggle']) }}
        data-theme-switch role="switch" aria-checked="false" aria-label="Mode gelap" title="Mode gelap">
    <i class="fas fa-moon" aria-hidden="true"></i>
</button>
