@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'rows' => 5,
    'options' => [],
    'selected' => null,
])

@php
    $controlId = $id ?? $name ?? 'field-'.Illuminate\Support\Str::random(6);
    $hintId = filled($hint) ? $controlId.'-hint' : null;
    $errorId = filled($error) ? $controlId.'-error' : null;
    $describedBy = collect([$hintId, $errorId])->filter()->implode(' ');

    $controlClasses = 'field__control';
    $shared = [
        'id' => $controlId,
        'name' => $name,
        'aria-invalid' => filled($error) ? 'true' : null,
        'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        'required' => $required,
        'class' => $controlClasses,
    ];
@endphp

<div {{ $attributes->class(['field']) }}>
    @if (filled($label))
        <label for="{{ $controlId }}" class="field__label">
            {{ $label }}
            @if ($required)<span class="field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea @if (filled($placeholder)) placeholder="{{ $placeholder }}" @endif rows="{{ $rows }}" @foreach ($shared as $attribute => $attributeValue) @if ($attributeValue !== null && $attributeValue !== false) {{ $attribute }}="{{ $attributeValue }}" @endif @endforeach>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select @foreach ($shared as $attribute => $attributeValue) @if ($attributeValue !== null && $attributeValue !== false) {{ $attribute }}="{{ $attributeValue }}" @endif @endforeach>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) old($name, $selected) === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if (filled($placeholder)) placeholder="{{ $placeholder }}" @endif
            @foreach ($shared as $attribute => $attributeValue) @if ($attributeValue !== null && $attributeValue !== false) {{ $attribute }}="{{ $attributeValue }}" @endif @endforeach
        >
    @endif

    @if (filled($hint))
        <p id="{{ $hintId }}" class="field__hint">{{ $hint }}</p>
    @endif

    @if (filled($error))
        <p id="{{ $errorId }}" class="field__error">{{ $error }}</p>
    @endif
</div>
