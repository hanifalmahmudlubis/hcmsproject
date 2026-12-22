@props(['name'])
@php $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''); @endphp
<span {{ $attributes->merge(['class' => 'grid size-9 shrink-0 place-items-center rounded-full bg-primary-100 text-xs font-semibold text-primary-700']) }} aria-hidden="true">{{ $initials }}</span>
