@props(['status'])

@php
    $classes = match ($status) {
        'active' => 'bg-brand-100 text-brand-800',
        'expired' => 'bg-rose-100 text-rose-700',
        'draft' => 'bg-amber-100 text-amber-800',
        'archived' => 'bg-stone-200 text-stone-600',
        default => 'bg-stone-100 text-stone-600',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>
    {{ \App\Models\MealPlan::STATUSES[$status] ?? $status }}
</span>
