@extends('layouts.app')

@section('title', 'Nuevo contacto')
@section('subtitle', 'Directorio de prospectos, referidos y emergencias')

@section('content')
    <form method="POST" action="{{ route('contacts.store') }}" class="space-y-5" novalidate>
        @csrf
        @include('contacts._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('contacts.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar contacto
            </button>
        </div>
    </form>
@endsection
