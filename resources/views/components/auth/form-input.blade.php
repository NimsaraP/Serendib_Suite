@props(['label', 'name', 'type' => 'text', 'placeholder' => '', 'required' => false, 'value' => null, 'autocomplete' => null])
@php($inputId = 'auth-'.$name)
@php($fieldValue = old($name, $value))
<div class="form-field">
    <label for="{{ $inputId }}">{{ $label }}@if ($required)<span aria-hidden="true" class="required-mark"> *</span>@endif</label>
    <div class="password-field">
        <input id="{{ $inputId }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' || ! is_scalar($fieldValue) ? '' : $fieldValue }}"
            placeholder="{{ $placeholder }}" @if ($required) required @endif @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
            {{ $attributes->class(['form-control']) }}>
        @if ($type === 'password')
            <button type="button" class="password-toggle" data-password-toggle aria-controls="{{ $inputId }}" aria-pressed="false" aria-label="Toggle password visibility">Show</button>
        @endif
    </div>
    @error($name)<p id="{{ $inputId }}-error" class="field-error">{{ $message }}</p>@enderror
</div>

