@extends('layouts.guest')

@section('title', 'Iniciar sesión')

@section('content')
    <div class="mb-8">
        <p class="text-sm font-semibold text-brand-700">Bienvenida de nuevo</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Inicia sesión en tu consultorio</h1>
        <p class="mt-2 text-sm text-slate-500">Usa tu correo profesional para acceder al panel de {{ $clinic['name'] }}.</p>
    </div>

    @if ($status)
        <div class="mb-5 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900" role="status">
            {{ $status }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="field-label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="tu@consultorio.mx" class="field-input @error('email') !border-rose-400 !ring-rose-500/15 @enderror">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="field-label">Contraseña</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-semibold text-brand-700 hover:text-brand-800">¿Olvidaste tu contraseña?</a>
                @endif
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   placeholder="••••••••" class="field-input @error('password') !border-rose-400 !ring-rose-500/15 @enderror">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded border-stone-300 text-brand-600 focus:ring-brand-500/30">
            Mantener mi sesión abierta
        </label>

        <button type="submit" class="btn-primary w-full py-3 text-base">
            Entrar al panel
            <x-icon name="chevron-right" class="size-4" />
        </button>
    </form>

    @if (app()->isLocal())
        <div class="mt-8 rounded-2xl border border-dashed border-stone-300 bg-stone-50 p-4 text-xs leading-relaxed text-slate-500">
            <p class="mb-1 font-semibold text-slate-700">Accesos de demostración (solo entorno local)</p>
            <p><span class="font-mono text-slate-700">admin@nutridesk.test</span> · contraseña <span class="font-mono text-slate-700">password</span> (acceso total)</p>
            <p><span class="font-mono text-slate-700">asistente@nutridesk.test</span> · contraseña <span class="font-mono text-slate-700">password</span> (contactos y seguimiento)</p>
        </div>
    @endif
@endsection
