{{-- Kartu ringkasan seragam (gaya: public/css/page-ui.css, bagian "Kartu ringkasan seragam").
     color: blue | green | amber | red | slate | purple | orange | teal. Isi href bila kartu bisa diklik. --}}
@props(['color' => 'blue', 'icon' => 'fa-circle-info', 'value' => null, 'label' => '', 'hint' => null, 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['kcard', 'kcard--' . $color]) }}>
    <span class="kcard-icon"><i class="fas {{ $icon }}"></i></span>
    <span class="kcard-body">
        <span class="kcard-value">{{ $slot->isNotEmpty() ? $slot : $value }}</span>
        <span class="kcard-label">{{ $label }}</span>
        @if ($hint)
            <span class="kcard-hint">{{ $hint }}</span>
        @endif
    </span>
</{{ $tag }}>
