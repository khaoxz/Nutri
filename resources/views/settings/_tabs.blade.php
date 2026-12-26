@php
    $tabs = [];
    if (auth()->user()->can('viewAny', \App\Models\Setting::class)) {
        $tabs[] = ['label' => 'Consultorio y WhatsApp', 'route' => 'settings.edit', 'active' => 'settings.edit'];
    }
    $tabs[] = ['label' => 'Mi perfil y contraseña', 'route' => 'profile.edit', 'active' => 'profile.edit'];
@endphp

<div class="mb-5 flex flex-wrap gap-2">
    @foreach ($tabs as $tab)
        <a href="{{ route($tab['route']) }}"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition {{ request()->routeIs($tab['active']) ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/25' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</div>
