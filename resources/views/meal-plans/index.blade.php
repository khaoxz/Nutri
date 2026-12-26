@extends('layouts.app')

@section('title', 'Planes de dieta')
@section('subtitle', 'Dietas personalizadas, PDF y envío por WhatsApp')

@section('content')
    @php $user = auth()->user(); @endphp

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('meal-plans.index', array_filter(['q' => $filters['q']])) }}"
               class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === '' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                Todos ({{ array_sum($statusCounts) }})
            </a>
            @foreach (['active' => 'Activos', 'expired' => 'Vencidos', 'draft' => 'Borradores', 'archived' => 'Archivados'] as $key => $label)
                <a href="{{ route('meal-plans.index', array_filter(['status' => $key, 'q' => $filters['q']])) }}"
                   class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === $key ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                    {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>
        @can('create', \App\Models\MealPlan::class)
            <a href="{{ route('meal-plans.create') }}" class="btn-primary w-fit">
                <x-icon name="plus" class="size-4" />
                Nuevo plan
            </a>
        @endcan
    </div>

    @unless ($user->isNutritionist())
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <x-icon name="shield" class="mt-0.5 size-5 shrink-0 text-sky-600" />
            <p>Tu rol de <span class="font-semibold">asistente</span> permite consultar los planes y el historial de envíos, pero la creación, edición, PDF y envíos por WhatsApp los realiza el nutriólogo.</p>
        </div>
    @endunless

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('meal-plans.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="field-label">Buscar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="size-4.5" />
                    </span>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nombre del plan o del paciente" class="field-input pl-10">
                </div>
            </div>
            @if ($filters['status'] !== '')
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 sm:flex-none">
                    <x-icon name="search" class="size-4" />
                    Buscar
                </button>
                @if ($filters['q'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('meal-plans.index') }}" class="btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/70">
                    <tr>
                        <th class="table-th">Plan</th>
                        <th class="table-th">Paciente</th>
                        <th class="table-th">Vigencia</th>
                        <th class="table-th">Contenido</th>
                        <th class="table-th">Estado</th>
                        <th class="table-th">WhatsApp</th>
                        <th class="table-th text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($plans as $plan)
                        @php $effective = $plan->effectiveStatus(); @endphp
                        <tr class="align-top hover:bg-stone-50/60">
                            <td class="table-td">
                                <a href="{{ route('meal-plans.show', $plan) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $plan->title }}</a>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $plan->days_count }} día(s) · {{ $plan->items_count }} alimento(s)
                                    @if ($plan->target_calories)
                                        · meta {{ number_format($plan->target_calories) }} kcal
                                    @endif
                                </p>
                            </td>
                            <td class="table-td">
                                <a href="{{ route('patients.show', $plan->patient) }}" class="font-medium text-slate-800 hover:text-brand-700">{{ $plan->patient->full_name }}</a>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $plan->patient->phone }}</p>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <span class="font-medium text-slate-800">{{ $plan->start_date->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                                <span class="block text-xs text-slate-500">al {{ $plan->end_date->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                            </td>
                            <td class="table-td">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $plan->pdf_path ? 'text-brand-700' : 'text-slate-400' }}">
                                    <x-icon name="clipboard" class="size-4" />
                                    {{ $plan->pdf_path ? 'PDF generado' : 'Sin PDF' }}
                                </span>
                            </td>
                            <td class="table-td"><x-plan-status :status="$effective" /></td>
                            <td class="table-td">
                                @if ($plan->latestWhatsappLog)
                                    <x-whatsapp-status :status="$plan->latestWhatsappLog->status" />
                                    <span class="mt-1 block text-xs text-slate-500">{{ $plan->latestWhatsappLog->created_at->copy()->locale('es')->diffForHumans() }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Sin envíos</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('meal-plans.show', $plan) }}" class="btn-ghost btn-sm" title="Ver plan">
                                        <x-icon name="eye" class="size-4" />
                                        <span class="hidden 2xl:inline">Ver</span>
                                    </a>
                                    @can('generatePdf', $plan)
                                        <a href="{{ route('meal-plans.pdf.show', $plan) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm" title="Abrir PDF">
                                            <x-icon name="download" class="size-4" />
                                            <span class="hidden 2xl:inline">PDF</span>
                                        </a>
                                    @endcan
                                    @can('update', $plan)
                                        <a href="{{ route('meal-plans.edit', $plan) }}" class="btn-ghost btn-sm" title="Editar plan">
                                            <x-icon name="edit" class="size-4" />
                                            <span class="hidden 2xl:inline">Editar</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-500">
                                    <x-icon name="clipboard" class="size-6" />
                                </span>
                                <p class="mt-3 text-sm font-semibold text-slate-800">No hay planes alimentarios</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($filters['q'] !== '' || $filters['status'] !== '')
                                        Prueba con otros filtros o limpia la búsqueda.
                                    @else
                                        Crea el primer plan personalizado desde la ficha de un paciente.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$plans" />
    </div>
@endsection
