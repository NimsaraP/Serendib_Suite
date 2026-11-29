@props(['label', 'name', 'type' => 'text', 'value' => null])
@php
    $errorId = $name.'-error';
    $fieldValue = old($name, $value);
    $fieldValue = $type !== 'password' && is_scalar($fieldValue) ? $fieldValue : '';
    $describedBy = trim($attributes->get('aria-describedby', '').' '.($errors->has($name) ? $errorId : ''));
    $attributes = $attributes->except('aria-describedby');
@endphp
<div class="form-field">
    <label for="{{ $name }}">{{ $label }}@if ($attributes->has('required'))<span aria-hidden="true" class="required-mark"> *</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" @if ($errors->has($name)) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class(['form-control']) }}>{{ $fieldValue }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $fieldValue }}" @if ($errors->has($name)) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class(['form-control']) }}>
    @endif
    @error($name)<p id="{{ $errorId }}" class="field-error">{{ $message }}</p>@enderror
</div>
