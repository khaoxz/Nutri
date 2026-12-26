@extends('layouts.guest')

@section('title', 'Restablecer contraseña')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Define una nueva contraseña</h1>
        <p class="mt-2 text-sm text-slate-500">Elige una contraseña segura que no uses en otros servicios.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="field-label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username"
                   class="field-input @error('email') !border-rose-400 !ring-rose-500/15 @enderror">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="field-label">Nueva contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="field-input @error('password') !border-rose-400 !ring-rose-500/15 @enderror">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Confirma la contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field-input">
        </div>

        <button type="submit" class="btn-primary w-full py-3">
            Guardar nueva contraseña
            <x-icon name="shield" class="size-4" />
        </button>
    </form>
@endsection
