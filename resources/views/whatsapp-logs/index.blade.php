@extends('layouts.app')

@section('title', 'Envíos de WhatsApp')
@section('subtitle', 'Bitácora de planes compartidos por WhatsApp')

@section('content')
    @php
        $user = auth()->user();
        $modeLabels = \App\Models\WhatsAppLog::MODES;
    @endphp

    <div class="mb-5 flex flex-wrap items-center gap-2 text-sm">
        <a href="{{ route('whatsapp-logs.index', array_filter(['q' => $filters['q'], 'mode' => $filters['mode']])) }}"
           class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === '' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
            Todos ({{ $statusCounts->sum() }})
        </a>
        @foreach (\App\Models\WhatsAppLog::STATUSES as $key => $label)
            <a href="{{ route('whatsapp-logs.index', array_filter(['status' => $key, 'q' => $filters['q'], 'mode' => $filters['mode']])) }}"
               class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === $key ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('whatsapp-logs.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="flex-1">
                <label for="q" class="field-label">Buscar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="size-4.5" />
                    </span>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Paciente, teléfono o ID de mensaje" class="field-input pl-10">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:w-auto">
                <div>
                    <label for="mode" class="field-label">Modo</label>
                    <select id="mode" name="mode" class="field-input sm:min-w-48">
                        <option value="">Todos los modos</option>
                        @foreach ($modeLabels as $key => $label)
                            <option value="{{ $key }}" @selected($filters['mode'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="field-label">Estado</label>
                    <select id="status" name="status" class="field-input sm:min-w-40">
                        <option value="">Todos</option>
                        @foreach (\App\Models\WhatsAppLog::STATUSES as $key => $label)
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
                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['mode'] !== '')
                    <a href="{{ route('whatsapp-logs.index') }}" class="btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-brand-100 bg-brand-50/70 px-4 py-3 text-xs leading-relaxed text-brand-900 sm:flex-row sm:items-center sm:justify-between">
        <p>
            <span class="font-bold">Modo rápido:</span> el envío se registra como “Enviado” al abrir el enlace <span class="font-mono">wa.me</span>.
            <span class="font-bold">Cloud API:</span> el envío pasa por la cola y su estado cambia con el webhook de Meta (<span class="font-mono">/webhooks/whatsapp</span>).
        </p>
        @if ($user->isNutritionist())
            <a href="{{ route('settings.edit') }}#whatsapp" class="btn-secondary btn-sm shrink-0">Configurar WhatsApp</a>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/70">
                    <tr>
                        <th class="table-th">Fecha</th>
                        <th class="table-th">Paciente / Plan</th>
                        <th class="table-th">Teléfono</th>
                        <th class="table-th">Modo</th>
                        <th class="table-th">Estado</th>
                        <th class="table-th">Detalle</th>
                        <th class="table-th">Enviado por</th>
                        <th class="table-th text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($logs as $log)
                        <tr class="align-top hover:bg-stone-50/60">
                            <td class="table-td whitespace-nowrap">
                                <span class="font-medium text-slate-800">{{ $log->created_at->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                                <span class="block text-xs text-slate-500">{{ $log->created_at->copy()->locale('es')->translatedFormat('H:i') }}</span>
                            </td>
                            <td class="table-td">
                                @if ($log->patient)
                                    <a href="{{ route('patients.show', $log->patient) }}" class="font-semibold text-slate-800 hover:text-brand-700">{{ $log->patient->full_name }}</a>
                                @else
                                    <span class="text-slate-400">Paciente eliminado</span>
                                @endif
                                @if ($log->mealPlan)
                                    <a href="{{ route('meal-plans.show', $log->mealPlan) }}" class="mt-0.5 block max-w-56 truncate text-xs text-brand-700 hover:text-brand-800">{{ $log->mealPlan->title }}</a>
                                @else
                                    <span class="mt-0.5 block text-xs text-slate-400">Plan eliminado</span>
                                @endif
                            </td>
                            <td class="table-td font-medium whitespace-nowrap text-slate-800">{{ $log->phone }}</td>
                            <td class="table-td text-xs whitespace-nowrap">{{ $log->mode_label }}</td>
                            <td class="table-td">
                                <x-whatsapp-status :status="$log->status" />
                                <span class="mt-1 block text-[11px] text-slate-500">
                                    @if ($log->delivered_at)
                                        Entregado {{ $log->delivered_at->copy()->locale('es')->diffForHumans() }}
                                    @elseif ($log->sent_at)
                                        Enviado {{ $log->sent_at->copy()->locale('es')->diffForHumans() }}
                                    @else
                                        Creado {{ $log->created_at->copy()->locale('es')->diffForHumans() }}
                                    @endif
                                </span>
                            </td>
                            <td class="table-td max-w-72 text-xs">
                                @if ($log->error)
                                    <p class="font-medium text-rose-600">{{ $log->error }}</p>
                                @endif
                                @if ($log->provider_message_id)
                                    <p class="font-mono text-[11px] break-all text-slate-500">ID: {{ $log->provider_message_id }}</p>
                                @endif
                                @if ($log->message)
                                    <p class="mt-1 line-clamp-2 text-slate-500" title="{{ $log->message }}">{{ $log->message }}</p>
                                @endif
                            </td>
                            <td class="table-td text-xs whitespace-nowrap">{{ $log->user?->name ?? 'Sistema' }}</td>
                            <td class="table-td text-right">
                                @if ($user->can('retry', $log))
                                    <form method="POST" action="{{ route('whatsapp-logs.retry', $log) }}" class="inline-flex">
                                        @csrf
                                        <button type="submit" class="btn-secondary btn-sm">
                                            <x-icon name="arrow-path" class="size-4" />
                                            Reintentar
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center">
                                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-500">
                                    <x-icon name="chat" class="size-6" />
                                </span>
                                <p class="mt-3 text-sm font-semibold text-slate-800">Sin envíos registrados</p>
                                <p class="mt-1 text-xs text-slate-500">Comparte un plan alimentario por WhatsApp para comenzar la bitácora.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$logs" />
    </div>
@endsection
