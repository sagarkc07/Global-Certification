@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'required' => false,
    'rows' => 5,
])

@php
    $id = 'field-'.$name;
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @unless ($required)
            <span class="font-normal text-mute">({{ __('optional') }})</span>
        @endunless
    </label>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->except('class')->merge(['class' => 'field-input resize-y']) }}
    >{{ old($name, $value) }}</textarea>
    @if ($hasError)
        <p id="{{ $id }}-error" class="field-error">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @endif
</div>
