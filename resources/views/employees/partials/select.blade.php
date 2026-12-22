{{-- @include('employees.partials.select', ['name' => .., 'label' => .., 'options' => [value => label], 'value' => .., 'required' => bool, 'placeholder' => ?string]) --}}
@php $id = $id ?? str_replace(['[', ']'], ['_', ''], $name); $error = $errors->first($errorKey ?? $name); $selected = (string) old($errorKey ?? $name, $value ?? ''); @endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-gray-900">
        {{ $label }} @if ($required ?? false)<span class="text-danger-600" aria-hidden="true">*</span>@endif
    </label>
    <select id="{{ $id }}" name="{{ $name }}" @if ($required ?? false) required @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        class="mt-1 block w-full rounded-md border bg-white min-h-11 px-3 py-2 text-base sm:min-h-10 focus:outline-2 focus:outline-primary-600 sm:text-sm {{ $error ? 'border-danger-600' : 'border-gray-300' }}">
        @isset($placeholder)<option value="">{{ $placeholder }}</option>@endisset
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected($selected === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
    </select>
    @if ($error)<p id="{{ $id }}-error" class="mt-1 text-sm text-danger-600">{{ $error }}</p>@endif
</div>
