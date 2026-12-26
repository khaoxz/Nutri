@php
    $user = auth()->user();
@endphp

<header class="sticky top-0 z-30 border-b border-stone-200/70 bg-stone-50/85 backdrop-blur">
    <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:h-[4.5rem] lg:px-8">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <a href="{{ route('dashboard') }}" class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white lg:hidden">
                @if ($clinic['logo_url'])
                    <img src="{{ $clinic['logo_url'] }}" alt="{{ $clinic['name'] }}" class="size-10 rounded-xl object-cover">
                @else
                    <x-icon name="leaf" class="size-5" />
                @endif
            </a>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-lg font-bold tracking-tight text-slate-900 sm:text-xl">@yield('title', 'Panel')</h1>
                @hasSection('subtitle')
                    <p class="hidden truncate text-sm text-slate-500 sm:block">@yield('subtitle')</p>
                @endif
            </div>
        </div>

        <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" class="flex items-center gap-2.5 rounded-xl border border-stone-200 bg-white py-1.5 pr-2 pl-1.5 text-left shadow-xs transition hover:border-stone-300" :aria-expanded="open" aria-haspopup="true">
                <span class="flex size-8 items-center justify-center rounded-lg bg-brand-100 text-xs font-bold text-brand-800">{{ $user->initials() }}</span>
                <span class="hidden sm:block">
                    <span class="block max-w-36 truncate text-sm font-semibold text-slate-800">{{ $user->name }}</span>
                    <span class="block text-[11px] font-medium text-slate-500">{{ $user->roleLabel() }}</span>
                </span>
                <x-icon name="chevron-right" class="size-4 rotate-90 text-slate-400" />
            </button>

            <div x-show="open" x-cloak
                 x-transition:enter="transition ease-out duration-100"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="absolute right-0 z-40 mt-2 w-60 origin-top-right rounded-2xl border border-stone-200 bg-white p-1.5 shadow-lg shadow-slate-900/10">
                <div class="border-b border-stone-100 px-3 py-2.5">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="mt-1 flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-stone-100 hover:text-slate-900">
                    <x-icon name="users" class="size-4" />
                    Mi perfil y contraseña
                </a>
                @can('viewAny', \App\Models\Setting::class)
                    <a href="{{ route('settings.edit') }}" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-stone-100 hover:text-slate-900">
                        <x-icon name="settings" class="size-4" />
                        Configuración del consultorio
                    </a>
                @endcan
                <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-stone-100 pt-1">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">
                        <x-icon name="logout" class="size-4" />
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
