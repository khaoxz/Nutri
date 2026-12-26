@extends('layouts.app')

@section('title', 'Editar plan alimentario')
@section('subtitle', $plan->title)

@section('content')
    @php
        $builderConfig = [
            'daysCount' => (int) old('days_count', $plan->days_count ?? 5),
            'items' => array_values(old('items', $items)),
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('meal-plans.show', $plan) }}" class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
            <x-icon name="arrow-left" class="size-4" />
            Volver al plan
        </a>
    </div>

    <form method="POST" action="{{ route('meal-plans.update', $plan) }}" class="space-y-5"
          x-data="mealPlanBuilder({{ \Illuminate\Support\Js::from($builderConfig) }})">
        @csrf
        @method('PUT')
        @include('meal-plans._form')

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('meal-plans.show', $plan) }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar cambios
            </button>
        </div>
    </form>
@endsection
