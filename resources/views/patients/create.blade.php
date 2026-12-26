@extends('layouts.app')

@section('title', 'Nuevo paciente')
@section('subtitle', 'Captura la ficha clínica inicial')

@section('content')
    <form method="POST" action="{{ route('patients.store') }}" class="space-y-5" novalidate>
        @csrf
        @include('patients._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('patients.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar paciente
            </button>
        </div>
    </form>
@endsection
