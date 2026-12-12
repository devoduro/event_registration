@props(['name', 'label', 'type' => 'text', 'hint' => null, 'options' => null, 'placeholder' => null])
{{-- Text box / select in the jhs_portal sign-in style, with its own error line. --}}
@php
    $error = $errors->first($name);
    $cls = 'block w-full rounded-md border px-3.5 py-3 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100 ' . ($error ? 'border-red-400' : 'border-gray-300');
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-800">{{ $label }}</label>
    @if($options)
        <select id="{{ $name }}" name="{{ $name }}" required class="{{ $cls }} bg-white" @if($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
            <option value="">{{ $placeholder ?? 'Select' }}</option>
            @foreach($options as $o)<option value="{{ $o }}" @selected(old($name) === $o)>{{ $o }}</option>@endforeach
        </select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" required placeholder="{{ $placeholder }}"
               {{ $attributes->except('class') }} class="{{ $cls }}" @if($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
    @endif
    @if($error)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-600">{{ $error }}</p>
    @elseif($hint)
        <p class="mt-1.5 text-xs text-gray-500">{{ $hint }}</p>
    @endif
</div>
