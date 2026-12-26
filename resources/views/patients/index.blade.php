@extends('layouts.app')

@section('title', 'Pacientes')
@section('subtitle', 'Fichas clínicas, objetivos e historial antropométrico')

@section('content')
    @php $user = auth()->user(); @endphp

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('patients.index') }}" class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === '' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                Todos ({{ $statusCounts->sum() }})
            </a>
            @foreach (\App\Models\Patient::STATUSES as $key => $label)
                <a href="{{ route('patients.index', array_filter(['status' => $key, 'q' => $filters['q'], 'objective' => $filters['objective']])) }}"
                   class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === $key ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                    {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>
        @can('create', \App\Models\Patient::class)
            <a href="{{ route('patients.create') }}" class="btn-primary w-fit">
                <x-icon name="user-plus" class="size-4" />
                Nuevo paciente
            </a>
        @endcan
    </div>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('patients.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="flex-1">
                <label for="q" class="field-label">Buscar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="size-4.5" />
                    </span>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nombre, teléfono o correo" class="field-input pl-10">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:w-auto">
                <div>
                    <label for="objective" class="field-label">Objetivo</label>
                    <select id="objective" name="objective" class="field-input sm:min-w-48">
                        <option value="">Todos los objetivos</option>
                        @foreach (\App\Models\Patient::OBJECTIVES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['objective'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="field-label">Estado</label>
                    <select id="status" name="status" class="field-input sm:min-w-40">
                        <option value="">Todos</option>
                        @foreach (\App\Models\Patient::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 lg:flex-none">
                    <x-icon name="search" class="size-4" />
                    Filtrar
                </button>
                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['objective'] !== '')
                    <a href="{{ route('patients.index') }}" class="btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/70">
                    <tr>
                        <th class="table-th">Paciente</th>
                        <th class="table-th">Edad / Sexo</th>
                        <th class="table-th">Objetivo</th>
                        <th class="table-th">Último registro</th>
                        <th class="table-th">Estado</th>
                        <th class="table-th text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($patients as $patient)
                        @php
                            $log = $patient->latestAnthropometry;
                            [$bmiClasses] = \App\Models\Patient::bmiCategoryClasses($log?->bmi);
                        @endphp
                        <tr class="hover:bg-stone-50/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-xs font-bold text-brand-800">
                                        {{ \Illuminate\Support\Str::of($patient->full_name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}
                                    </span>
                                    <div class="min-w-0 max-w-52">
                                        <a href="{{ route('patients.show', $patient) }}" class="block truncate font-semibold text-slate-900 hover:text-brand-700">{{ $patient->full_name }}</a>
                                        <p class="truncate text-xs text-slate-500">{{ \App\Support\Phone::pretty($patient->phone) }}@if ($patient->email) · {{ $patient->email }}@endif</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                {{ $patient->age !== null ? $patient->age.' años' : '—' }}
                                <span class="block text-xs text-slate-500">{{ $patient->sex_label ?? 'Sin capturar' }}</span>
                            </td>
                            <td class="table-td">{{ $patient->objective_label }}</td>
                            <td class="table-td whitespace-nowrap">
                                @if ($log)
                                    <span class="font-semibold text-slate-800">{{ number_format($log->weight_kg, 1) }} kg</span>
                                    <span class="badge ml-1 {{ $bmiClasses }}">IMC {{ number_format($log->bmi, 1) }}</span>
                                    <span class="block text-xs text-slate-500">{{ $log->measured_at->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Sin mediciones</span>
                                @endif
                            </td>
                            <td class="table-td"><x-patient-status :status="$patient->status" /></td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('patients.show', $patient) }}" class="btn-ghost btn-sm" title="Ver ficha">
                                        <x-icon name="eye" class="size-4" />
                                        <span class="hidden xl:inline">Ver</span>
                                    </a>
                                    @can('update', $patient)
                                        <a href="{{ route('patients.edit', $patient) }}" class="btn-ghost btn-sm" title="Editar ficha">
                                            <x-icon name="edit" class="size-4" />
                                            <span class="hidden xl:inline">Editar</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-500">
                                    <x-icon name="users" class="size-6" />
                                </span>
                                <p class="mt-3 text-sm font-semibold text-slate-800">No se encontraron pacientes</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['objective'] !== '')
                                        Prueba con otros filtros o limpia la búsqueda.
                                    @else
                                        Registra tu primer paciente para comenzar su historial clínico.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$patients" />
    </div>
@endsection
