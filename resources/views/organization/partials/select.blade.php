{{-- Select berlabel dengan pesan error per field. Param: name, label, options [value => label], selected, placeholder, required --}}
@php $error = $errors->first($name); $current = (string) old($name, $selected ?? ''); @endphp
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-900">
        {{ $label }} @if ($required ?? false)<span class="text-danger-600" aria-hidden="true">*</span>@endif
    </label>
    <select id="{{ $name }}" name="{{ $name }}" @if ($required ?? false) required @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        class="mt-1 block w-full rounded-md border bg-white min-h-11 px-3 py-2 text-base sm:min-h-10 focus:outline-2 focus:outline-primary-600 sm:text-sm {{ $error ? 'border-danger-600' : 'border-gray-300' }}">
        @isset($placeholder)<option value="">{{ $placeholder }}</option>@endisset
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected($current === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($error)<p id="{{ $name }}-error" class="mt-1 text-sm text-danger-600">{{ $error }}</p>@endif
</div>
