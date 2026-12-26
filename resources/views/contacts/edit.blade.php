@extends('layouts.app')

@section('title', 'Editar contacto')
@section('subtitle', $contact->full_name)

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('contacts.index') }}" class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
            <x-icon name="arrow-left" class="size-4" />
            Volver a contactos
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @can('convert', $contact)
                <form method="POST" action="{{ route('contacts.convert', $contact) }}" onsubmit="return confirm('¿Convertir a {{ addslashes($contact->full_name) }} en paciente? Se creará su ficha clínica.');">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm text-brand-700">
                        <x-icon name="user-plus" class="size-4" />
                        Convertir en paciente
                    </button>
                </form>
            @endcan
            @can('delete', $contact)
                <form method="POST" action="{{ route('contacts.destroy', $contact) }}" onsubmit="return confirm('¿Eliminar a {{ addslashes($contact->full_name) }} del directorio?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                        <x-icon name="trash" class="size-4" />
                        Eliminar
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <form method="POST" action="{{ route('contacts.update', $contact) }}" class="space-y-5" novalidate>
        @csrf
        @method('PUT')
        @include('contacts._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('contacts.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar cambios
            </button>
        </div>
    </form>
@endsection
