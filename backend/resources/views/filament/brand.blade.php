{{-- Marca do painel: símbolo + nome, alinhados ao centro. $dark: variante clara para o modo escuro. --}}
@php $dark = $dark ?? false; @endphp
<span style="display:inline-flex;align-items:center;gap:.6rem;white-space:nowrap;line-height:1">
    <img src="{{ asset($dark ? 'images/geotrack-mark-dark.svg' : 'images/geotrack-mark.svg') }}" alt="" aria-hidden="true"
         style="height:2rem;width:auto;flex-shrink:0;display:block">
    <span style="font-size:1.125rem;font-weight:700;letter-spacing:-.01em">
        EcoGestus <span style="color:{{ $dark ? '#4CB782' : '#1B6B4A' }}">GeoTrack</span>
    </span>
</span>
