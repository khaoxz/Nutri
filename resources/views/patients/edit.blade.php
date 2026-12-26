@extends('layouts.app')

@section('title', 'Editar paciente')
@section('subtitle', $patient->full_name)

@section('content')
    <form method="POST" action="{{ route('patients.update', $patient) }}" class="space-y-5" novalidate>
        @csrf
        @method('PUT')
        @include('patients._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('patients.show', $patient) }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar cambios
            </button>
        </div>
    </form>
@endsection
