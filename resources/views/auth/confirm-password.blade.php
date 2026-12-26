@extends('layouts.guest')

@section('title', 'Confirmar contraseña')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Confirma tu contraseña</h1>
        <p class="mt-2 text-sm text-slate-500">Esta es una zona protegida del consultorio. Vuelve a escribir tu contraseña para continuar.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="password" class="field-label">Contraseña</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="current-password"
                   class="field-input @error('password') !border-rose-400 !ring-rose-500/15 @enderror">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn-primary w-full py-3">
            Confirmar y continuar
            <x-icon name="shield" class="size-4" />
        </button>
    </form>
@endsection
