@extends('layouts.guest')

@section('title', 'Recuperar contraseña')

@section('content')
    <div class="mb-8">
        <a href="{{ route('login') }}" class="mb-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
            <x-icon name="arrow-left" class="size-4" />
            Volver al inicio de sesión
        </a>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Recupera tu contraseña</h1>
        <p class="mt-2 text-sm text-slate-500">Escribe tu correo y te enviaremos un enlace para restablecer tu contraseña.</p>
    </div>

    @if ($status)
        <div class="mb-5 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900" role="status">
            {{ $status }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="field-label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="tu@consultorio.mx" class="field-input @error('email') !border-rose-400 !ring-rose-500/15 @enderror">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary w-full py-3">
            Enviar enlace de recuperación
            <x-icon name="mail" class="size-4" />
        </button>
    </form>
@endsection
