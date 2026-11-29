@props(['value'])
@php
    $tone = match (strtolower($value)) {
        'accepted', 'active', 'paid', 'completed' => 'success',
        'pending', 'partially paid', 'unpaid' => 'pending',
        'rejected', 'cancelled' => 'danger',
        default => 'neutral',
    };
@endphp
<span {{ $attributes->class(['status', 'status-'.$tone]) }}>{{ ucfirst($value) }}</span>
