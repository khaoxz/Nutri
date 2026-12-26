@extends('layouts.app')

@section('title', 'Nuevo plan alimentario')
@section('subtitle', 'Diseña el menú por día y comida')

@section('content')
    @php
        $builderConfig = [
            'daysCount' => (int) old('days_count', $plan->days_count ?? 5),
            'items' => array_values(old('items', $items)),
        ];
    @endphp

    <form method="POST" action="{{ route('meal-plans.store') }}" class="space-y-5"
          x-data="mealPlanBuilder({{ \Illuminate\Support\Js::from($builderConfig) }})">
        @csrf
        @include('meal-plans._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('meal-plans.index') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar plan alimentario
            </button>
        </div>
    </form>
@endsection
