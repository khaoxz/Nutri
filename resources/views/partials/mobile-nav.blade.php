@php
    $user = auth()->user();
    $moreRoute = $user->can('viewAny', \App\Models\Setting::class) ? 'settings.edit' : 'profile.edit';
    $items = [
        ['label' => 'Panel', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'home'],
        ['label' => 'Pacientes', 'route' => 'patients.index', 'active' => 'patients.*', 'icon' => 'users'],
        ['label' => 'Contactos', 'route' => 'contacts.index', 'active' => 'contacts.*', 'icon' => 'contact-book'],
        ['label' => 'Dietas', 'route' => 'meal-plans.index', 'active' => 'meal-plans.*', 'icon' => 'clipboard'],
        ['label' => 'Más', 'route' => $moreRoute, 'active' => 'settings.edit|profile.edit|whatsapp-logs.*', 'icon' => 'menu'],
    ];
@endphp

<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_-16px_rgb(15_23_42/0.25)] backdrop-blur lg:hidden" aria-label="Navegación inferior">
    <div class="mx-auto grid max-w-lg grid-cols-5">
        @foreach ($items as $item)
            @php $isActive = request()->routeIs(...explode('|', $item['active'])); @endphp
            <a href="{{ route($item['route']) }}"
               class="flex flex-col items-center gap-1 px-1 py-2.5 text-[11px] font-semibold transition {{ $isActive ? 'text-brand-700' : 'text-slate-500 hover:text-slate-800' }}"
               @if ($isActive) aria-current="page" @endif>
                <span class="flex h-7 w-12 items-center justify-center rounded-full {{ $isActive ? 'bg-brand-100' : '' }}">
                    <x-icon :name="$item['icon']" class="size-5" />
                </span>
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>
