{{-- Eigen foto uit public/images/site. Naast elke naam.webp staan naam-800.webp en beide als .avif. --}}
@props(['src', 'alt' => '', 'sizes' => '100vw', 'position' => 'center', 'priority' => false])

@php
    [$width, $height] = getimagesize(public_path("{$src}.webp"));
    $set = fn (string $type) => asset("{$src}-800.{$type}") . ' 800w, ' . asset("{$src}.{$type}") . " {$width}w";
@endphp
<picture class="contents">
    <source type="image/avif" srcset="{{ $set('avif') }}" sizes="{{ $sizes }}">
    <img src="{{ asset("{$src}.webp") }}" srcset="{{ $set('webp') }}" sizes="{{ $sizes }}"
         alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}" decoding="async"
         @if ($priority) fetchpriority="high" @else loading="lazy" @endif
         style="object-position: {{ $position }}" {{ $attributes }}>
</picture>
