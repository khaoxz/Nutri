@extends('layouts.app')

@section('title', 'Panel')
@section('subtitle', 'Resumen del consultorio · ' . ucfirst(now()->locale('es')->translatedFormat('l d \d\e F \d\e Y')))

@section('content')
    @php
        $kpis = $metrics['kpis'];
        $user = auth()->user();
        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 12 => 'Buenos días',
            $hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };
        $firstName = \Illuminate\Support\Str::of($user->name)->explode(' ')->first();
        $chart = fn (string $metric): array => $metrics['charts'][$metric]['config'] ?? [];
    @endphp

    <section class="mb-6 flex flex-col gap-4 rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-white p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-sm font-semibold text-brand-700">{{ $greeting }}, {{ $firstName }}</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Tu consultorio, de un vistazo</h2>
            <p class="mt-1.5 max-w-2xl text-sm text-slate-600">
                @if ($kpis['whatsapp_queued'] > 0 || $kpis['whatsapp_failed'] > 0)
                    Tienes {{ $kpis['whatsapp_queued'] }} envío(s) en cola y {{ $kpis['whatsapp_failed'] }} fallido(s) por revisar en Envíos WhatsApp.
                @elseif ($kpis['plans_expired'] > 0)
                    Hay {{ $kpis['plans_expired'] }} plan(es) vencidos: renueva la vigencia de tus pacientes para mantenerlos activos.
                @else
                    Todo al día: sin envíos pendientes ni fallidos. Aprovecha para dar seguimiento a tus pacientes.
                @endif
            </p>
        </div>
        @if ($user->isNutritionist())
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('patients.create') }}" class="btn-secondary">
                    <x-icon name="user-plus" class="size-4" />
                    Nuevo paciente
                </a>
                <a href="{{ route('meal-plans.create') }}" class="btn-primary">
                    <x-icon name="plus" class="size-4" />
                    Nuevo plan
                </a>
            </div>
        @else
            <a href="{{ route('contacts.index') }}" class="btn-primary w-fit">
                <x-icon name="contact-book" class="size-4" />
                Ir a contactos
            </a>
        @endif
    </section>

    {{-- KPIs --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores clave">
        <article class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Pacientes activos</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($kpis['active_patients']) }}</p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-100 text-brand-700">
                    <x-icon name="users" class="size-5" />
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                De {{ number_format($kpis['total_patients']) }} registrados ·
                <span class="font-semibold text-brand-700">+{{ $kpis['new_patients_this_month'] }} este mes</span>
            </p>
        </article>

        <article class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Consultas del mes</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($kpis['consultations_this_month']) }}</p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                    <x-icon name="heart" class="size-5" />
                </span>
            </div>
            <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
                @if ($kpis['consultations_delta'] !== null)
                    <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-semibold {{ $kpis['consultations_delta'] >= 0 ? 'bg-brand-50 text-brand-700' : 'bg-rose-50 text-rose-600' }}">
                        {{ $kpis['consultations_delta'] >= 0 ? '+' : '' }}{{ $kpis['consultations_delta'] }}%
                    </span>
                @endif
                vs. mes anterior · mediciones registradas
            </p>
        </article>

        <article class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Adherencia promedio</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">
                        {{ $kpis['average_adherence'] !== null ? $kpis['average_adherence'].'%' : '—' }}
                    </p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <x-icon name="sparkles" class="size-5" />
                </span>
            </div>
            @if ($kpis['average_adherence'] !== null)
                <div class="mt-3.5 h-1.5 w-full overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full {{ $kpis['average_adherence'] >= 75 ? 'bg-brand-500' : ($kpis['average_adherence'] >= 50 ? 'bg-amber-400' : 'bg-rose-500') }}" style="width: {{ min(100, max(0, $kpis['average_adherence'])) }}%"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Reportada por pacientes en los últimos 30 días</p>
            @else
                <p class="mt-3 text-xs text-slate-500">Sin mediciones con adherencia en los últimos 30 días</p>
            @endif
        </article>

        <article class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Dietas por WhatsApp</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($kpis['whatsapp_sent_this_month']) }}</p>
                </div>
                <span class="flex size-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                    <x-icon name="chat" class="size-5" />
                </span>
            </div>
            <p class="mt-3 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                @if ($kpis['whatsapp_delta'] !== null)
                    <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-semibold {{ $kpis['whatsapp_delta'] >= 0 ? 'bg-brand-50 text-brand-700' : 'bg-rose-50 text-rose-600' }}">
                        {{ $kpis['whatsapp_delta'] >= 0 ? '+' : '' }}{{ $kpis['whatsapp_delta'] }}%
                    </span>
                @endif
                enviadas este mes
                @if ($kpis['whatsapp_queued'] > 0)
                    · <span class="font-semibold text-amber-700">{{ $kpis['whatsapp_queued'] }} en cola</span>
                @endif
                @if ($kpis['whatsapp_failed'] > 0)
                    · <span class="font-semibold text-rose-600">{{ $kpis['whatsapp_failed'] }} fallidas</span>
                @endif
            </p>
        </article>
    </section>

    {{-- Gráficas principales --}}
    <section class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        <article class="card p-5 xl:col-span-2">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Evolución de peso e IMC</h3>
                    <p class="text-sm text-slate-500">Promedio mensual de todos los pacientes · últimos 6 meses</p>
                </div>
                <span class="hidden rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-slate-600 sm:inline-flex">Antropometría</span>
            </div>
            @include('partials.chart', ['id' => 'chart-weight-evolution', 'config' => $chart('weightEvolution'), 'label' => 'Evolución de peso e IMC'])
        </article>

        <article class="card p-5">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900">Distribución de objetivos</h3>
                <p class="text-sm text-slate-500">Pacientes activos por objetivo clínico</p>
            </div>
            @if ($metrics['charts']['objectives']['hasData'])
                @include('partials.chart', ['id' => 'chart-objectives', 'config' => $chart('objectives'), 'label' => 'Distribución de objetivos'])
            @else
                <div class="flex h-64 flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-6 text-center">
                    <x-icon name="users" class="size-8 text-stone-400" />
                    <p class="mt-3 text-sm font-semibold text-slate-700">Aún no hay pacientes activos</p>
                    <p class="mt-1 text-xs text-slate-500">Registra pacientes para ver cómo se distribuyen sus objetivos.</p>
                </div>
            @endif
        </article>
    </section>

    {{-- Planes, seguimientos y envíos --}}
    <section class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <article class="card p-5">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900">Planes activos vs. vencidos</h3>
                <p class="text-sm text-slate-500">Estado real considerando la vigencia</p>
            </div>
            @if (($kpis['plans_active'] + $kpis['plans_expired'] + $kpis['plans_draft']) > 0)
                @include('partials.chart', ['id' => 'chart-plan-status', 'config' => $chart('planStatus'), 'label' => 'Planes activos vs vencidos'])
            @else
                <div class="flex h-64 flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-6 text-center">
                    <x-icon name="clipboard" class="size-8 text-stone-400" />
                    <p class="mt-3 text-sm font-semibold text-slate-700">Sin planes todavía</p>
                    <p class="mt-1 text-xs text-slate-500">Crea el primer plan alimentario para un paciente.</p>
                </div>
            @endif
        </article>

        <article class="card flex flex-col p-5">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Seguimientos próximos</h3>
                    <p class="text-sm text-slate-500">Contactos con seguimiento en los próximos 7 días</p>
                </div>
                <a href="{{ route('contacts.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Ver todos</a>
            </div>
            @forelse ($metrics['followUps'] as $contact)
                @php $overdue = $contact->isFollowUpOverdue(); @endphp
                <a href="{{ route('contacts.edit', $contact) }}" class="flex items-center gap-3 rounded-xl px-2 py-2.5 transition hover:bg-stone-50">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $overdue ? 'bg-rose-100 text-rose-700' : 'bg-brand-100 text-brand-800' }}">
                        {{ \Illuminate\Support\Str::of($contact->full_name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-800">{{ $contact->full_name }}</span>
                        <span class="block text-xs {{ $overdue ? 'font-semibold text-rose-600' : 'text-slate-500' }}">
                            {{ $overdue ? 'Vencido: ' : '' }}{{ $contact->next_follow_up_at->copy()->locale('es')->translatedFormat('D d M') }} · {{ $contact->status_label }}
                        </span>
                    </span>
                    <x-icon name="chevron-right" class="size-4 shrink-0 text-slate-400" />
                </a>
            @empty
                <div class="flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-6 py-10 text-center">
                    <x-icon name="calendar" class="size-8 text-stone-400" />
                    <p class="mt-3 text-sm font-semibold text-slate-700">Sin seguimientos pendientes</p>
                    <p class="mt-1 text-xs text-slate-500">Agrega fechas de próximo contacto en tu directorio de contactos.</p>
                </div>
            @endforelse
        </article>

        <article class="card flex flex-col p-5">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Envíos recientes</h3>
                    <p class="text-sm text-slate-500">Últimos planes compartidos por WhatsApp</p>
                </div>
                <a href="{{ route('whatsapp-logs.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Bitácora</a>
            </div>
            @forelse ($metrics['recentLogs'] as $log)
                <div class="flex items-center gap-3 rounded-xl px-2 py-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <x-icon name="chat" class="size-4.5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $log->patient?->full_name ?? 'Paciente eliminado' }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $log->created_at->copy()->locale('es')->diffForHumans() }} · {{ $log->mode_label }}</p>
                    </div>
                    <x-whatsapp-status :status="$log->status" />
                </div>
            @empty
                <div class="flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-6 py-10 text-center">
                    <x-icon name="chat" class="size-8 text-stone-400" />
                    <p class="mt-3 text-sm font-semibold text-slate-700">Aún no hay envíos</p>
                    <p class="mt-1 text-xs text-slate-500">Comparte un plan desde su ficha para ver el historial aquí.</p>
                </div>
            @endforelse
        </article>
    </section>

    {{-- Pacientes recientes y planes por vencer --}}
    <section class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        <article class="card overflow-hidden xl:col-span-2">
            <div class="flex items-start justify-between gap-3 p-5 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Pacientes recientes</h3>
                    <p class="text-sm text-slate-500">Últimos registros con su medición más reciente</p>
                </div>
                <a href="{{ route('patients.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Ver todos</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-100">
                    <thead class="bg-stone-50/70">
                        <tr>
                            <th class="table-th">Paciente</th>
                            <th class="table-th">Objetivo</th>
                            <th class="table-th">Último peso</th>
                            <th class="table-th">IMC</th>
                            <th class="table-th"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($metrics['recentPatients'] as $patient)
                            @php $log = $patient->latestAnthropometry; @endphp
                            <tr class="hover:bg-stone-50/60">
                                <td class="table-td">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-xs font-bold text-brand-800">
                                            {{ \Illuminate\Support\Str::of($patient->full_name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-800">{{ $patient->full_name }}</p>
                                            <p class="text-xs text-slate-500">{{ $patient->age !== null ? $patient->age.' años' : 'Edad sin capturar' }} · {{ $patient->objective_label }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-td"><x-patient-status :status="$patient->status" /></td>
                                <td class="table-td font-medium">{{ $log ? number_format($log->weight_kg, 1).' kg' : '—' }}</td>
                                <td class="table-td">{{ $log?->bmi !== null ? number_format($log->bmi, 1) : '—' }}</td>
                                <td class="table-td text-right">
                                    <a href="{{ route('patients.show', $patient) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:text-brand-800">
                                        Ver ficha <x-icon name="chevron-right" class="size-3.5" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="table-td py-10 text-center text-sm text-slate-500">Aún no hay pacientes registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card flex flex-col p-5">
            <div class="mb-4">
                <h3 class="text-base font-bold text-slate-900">Planes por vencer</h3>
                <p class="text-sm text-slate-500">Vigentes que terminan en los próximos 7 días</p>
            </div>
            @forelse ($metrics['expiringPlans'] as $plan)
                <a href="{{ route('meal-plans.show', $plan) }}" class="flex items-center gap-3 rounded-xl px-2 py-2.5 transition hover:bg-stone-50">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <x-icon name="clock" class="size-4.5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-800">{{ $plan->title }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ $plan->patient->full_name }} · vence {{ $plan->end_date->copy()->locale('es')->translatedFormat('d M') }}</span>
                    </span>
                    <x-icon name="chevron-right" class="size-4 shrink-0 text-slate-400" />
                </a>
            @empty
                <div class="flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-6 py-8 text-center">
                    <x-icon name="check" class="size-8 text-brand-500" />
                    <p class="mt-3 text-sm font-semibold text-slate-700">Ningún plan vence pronto</p>
                    <p class="mt-1 text-xs text-slate-500">Los planes activos tienen vigencia de más de una semana.</p>
                </div>
            @endforelse
        </article>
    </section>
@endsection
