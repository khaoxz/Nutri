@extends('layouts.app')

@section('title', 'Mi perfil')
@section('subtitle', 'Datos de acceso y seguridad de tu cuenta')

@section('content')
    @include('settings._tabs')

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <section class="card p-5 sm:p-6">
                <h2 class="text-base font-bold text-slate-900">Información personal</h2>
                <p class="mt-0.5 text-sm text-slate-500">Actualiza el nombre y correo con los que accedes a {{ app(\App\Services\ClinicSettings::class)->clinic()['name'] }}.</p>

                <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="field-label">Nombre completo <span class="text-rose-500">*</span></label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" class="field-input @error('name') !border-rose-400 @enderror">
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="field-label">Correo electrónico <span class="text-rose-500">*</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="field-input @error('email') !border-rose-400 @enderror">
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-slate-500">
                            Rol actual: <span class="badge bg-brand-100 text-brand-800">{{ $user->roleLabel() }}</span>
                            @if ($user->isAssistant())
                                <span class="block">Gestionas contactos, seguimientos y mediciones; los planes se editan con el nutriólogo.</span>
                            @endif
                        </p>
                        <button type="submit" class="btn-primary shrink-0">
                            <x-icon name="check" class="size-4" />
                            Guardar perfil
                        </button>
                    </div>
                </form>
            </section>

            <section class="card p-5 sm:p-6">
                <h2 class="text-base font-bold text-slate-900">Cambiar contraseña</h2>
                <p class="mt-0.5 text-sm text-slate-500">Usa una contraseña larga y única para proteger la información clínica.</p>

                <form method="POST" action="{{ route('user-password.update') }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="field-label">Contraseña actual <span class="text-rose-500">*</span></label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="field-input @error('current_password') !border-rose-400 @enderror">
                        @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="field-label">Nueva contraseña <span class="text-rose-500">*</span></label>
                            <input id="password" name="password" type="password" required autocomplete="new-password" class="field-input @error('password') !border-rose-400 @enderror">
                            @error('password') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="field-label">Confirma la nueva contraseña <span class="text-rose-500">*</span></label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field-input">
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-stone-100 pt-4">
                        <button type="submit" class="btn-primary">
                            <x-icon name="shield" class="size-4" />
                            Actualizar contraseña
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <div class="space-y-5">
            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-100 text-sm font-bold text-brand-800">{{ $user->initials() }}</span>
                    <div class="min-w-0">
                        <p class="truncate font-bold text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-2.5 border-t border-stone-100 pt-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Rol</dt>
                        <dd class="font-semibold text-slate-800">{{ $user->roleLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Cuenta creada</dt>
                        <dd class="font-medium text-slate-800">{{ $user->created_at?->copy()->locale('es')->translatedFormat('d M Y') }}</dd>
                    </div>
                </dl>
                <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm mt-4 w-full">
                    <x-icon name="arrow-left" class="size-4" />
                    Volver al panel
                </a>
            </section>

            <section class="card border-rose-200 p-5">
                <h2 class="flex items-center gap-2 text-sm font-bold text-rose-700"><x-icon name="alert" class="size-4" /> Eliminar mi cuenta</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Si eliminas tu cuenta se cerrará tu sesión y perderás el acceso. Los pacientes y planes que registraste permanecerán en el consultorio.</p>
                <form method="POST" action="{{ route('profile.destroy') }}" class="mt-3 space-y-2.5" onsubmit="return confirm('¿Eliminar tu cuenta definitivamente?');">
                    @csrf
                    @method('DELETE')
                    <label for="delete_password" class="sr-only">Contraseña actual</label>
                    <input id="delete_password" name="password" type="password" required placeholder="Confirma con tu contraseña" autocomplete="current-password" class="field-input @error('password') !border-rose-400 @enderror">
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                    <button type="submit" class="btn-danger btn-sm w-full">
                        <x-icon name="trash" class="size-4" />
                        Eliminar cuenta
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
