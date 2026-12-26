@php
    $user = auth()->user();
    $navigation = [
        ['label' => 'Panel', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'home'],
        ['label' => 'Pacientes', 'route' => 'patients.index', 'active' => 'patients.*', 'icon' => 'users'],
        ['label' => 'Contactos', 'route' => 'contacts.index', 'active' => 'contacts.*', 'icon' => 'contact-book'],
        ['label' => 'Planes de dieta', 'route' => 'meal-plans.index', 'active' => 'meal-plans.*', 'icon' => 'clipboard'],
        ['label' => 'Envíos WhatsApp', 'route' => 'whatsapp-logs.index', 'active' => 'whatsapp-logs.*', 'icon' => 'chat'],
    ];

    if ($user->can('viewAny', \App\Models\Setting::class)) {
        $navigation[] = ['label' => 'Configuración', 'route' => 'settings.edit', 'active' => 'settings.edit', 'icon' => 'settings'];
    }
@endphp

<aside class="sticky top-0 hidden h-screen w-72 shrink-0 flex-col border-r border-stone-200/80 bg-white lg:flex">
    <div class="flex items-center gap-3 px-6 pt-7 pb-6">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            @if ($clinic['logo_url'])
                <img src="{{ $clinic['logo_url'] }}" alt="{{ $clinic['name'] }}" class="size-11 rounded-2xl object-cover ring-1 ring-stone-200">
            @else
                <span class="flex size-11 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-sm shadow-brand-600/30">
                    <x-icon name="leaf" class="size-6" />
                </span>
            @endif
            <span class="min-w-0">
                <span class="block truncate text-base font-bold tracking-tight text-slate-900">{{ $clinic['name'] }}</span>
                <span class="block truncate text-xs font-medium text-slate-500">{{ $clinic['tagline'] }}</span>
            </span>
        </a>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-4" aria-label="Navegación principal">
        <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Consultorio</p>
        @foreach ($navigation as $item)
            <a href="{{ route($item['route']) }}"
               class="nav-link {{ request()->routeIs($item['active']) ? 'nav-link-active' : '' }}"
               @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="m-4 rounded-2xl border border-stone-200 bg-stone-50/80 p-3">
        <div class="flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-sm font-bold text-white">
                {{ $user->initials() }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ $user->roleLabel() }}</p>
            </div>
        </div>
        <div class="mt-3 flex items-center gap-1">
            <a href="{{ route('profile.edit') }}" class="btn-ghost btn-sm flex-1">Mi perfil</a>
            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                @csrf
                <button type="submit" class="btn-ghost btn-sm w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                    <x-icon name="logout" class="size-4" />
                    Salir
                </button>
            </form>
        </div>
    </div>
</aside>
