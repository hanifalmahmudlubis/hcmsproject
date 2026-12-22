@props(['name', 'label', 'type' => 'text', 'hint' => null, 'value' => null, 'required' => false])
@php $id = $attributes->get('id', $name); $error = $errors->first($name); @endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-gray-900">
        {{ $label }} @if ($required)<span class="text-danger-600" aria-hidden="true">*</span>@endif
    </label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @if ($required) required @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border bg-white px-3 py-2 min-h-11 sm:min-h-10 text-base sm:text-sm focus:outline-2 focus:outline-primary-600 '.($error ? 'border-danger-600' : 'border-gray-300')]) }}>
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-danger-600">{{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-sm text-gray-600">{{ $hint }}</p>
    @endif
</div>
