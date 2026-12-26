@props(['status'])

@php
    $classes = match ($status) {
        'active' => 'bg-brand-100 text-brand-800',
        'inactive' => 'bg-stone-100 text-stone-600',
        'archived' => 'bg-stone-200 text-stone-600',
        default => 'bg-stone-100 text-stone-600',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>
    {{ \App\Models\Patient::STATUSES[$status] ?? $status }}
</span>
