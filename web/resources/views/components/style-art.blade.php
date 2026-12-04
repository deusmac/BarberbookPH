@props(['style'])
@php($photo = 'img/styles/'.$style->art.'.jpg')
@if (file_exists(public_path($photo)))
    <div class="art photo"><img src="{{ asset($photo) }}" alt="{{ $style->name }} haircut" loading="lazy" width="400" height="500"></div>
@else
    <div class="art">{!! \App\Support\StyleArt::svg($style->art, $style->name) !!}</div>
@endif
