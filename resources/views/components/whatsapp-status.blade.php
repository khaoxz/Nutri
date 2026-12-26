@props(['status'])

@php
    $classes = match ($status) {
        'queued' => 'bg-amber-100 text-amber-800',
        'sent' => 'bg-sky-100 text-sky-700',
        'delivered' => 'bg-brand-100 text-brand-800',
        'failed' => 'bg-rose-100 text-rose-700',
        default => 'bg-stone-100 text-stone-600',
    };
    $dot = match ($status) {
        'queued' => 'bg-amber-500',
        'sent' => 'bg-sky-500',
        'delivered' => 'bg-brand-500',
        'failed' => 'bg-rose-500',
        default => 'bg-stone-400',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>
    <span class="size-1.5 rounded-full {{ $dot }}"></span>
    {{ \App\Models\WhatsAppLog::STATUSES[$status] ?? $status }}
</span>
