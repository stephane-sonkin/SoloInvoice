@props(['route', 'active' => null])

{{-- Button to a page. Green (btn) when we are on that page, neutral (btn-outlined) otherwise. --}}
@php
    $isActive = $active ?? request()->routeIs($route);
@endphp

<a
    href="{{ route($route) }}"
    {{ $attributes->class(['btn', 'btn-outlined' => ! $isActive]) }}
    @if ($isActive) aria-current="page" @endif
>{{ $slot }}</a>
