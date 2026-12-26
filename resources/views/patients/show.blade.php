@extends('layouts.app')

@section('title', $patient->full_name)
@section('subtitle', 'Ficha clínica · ' . $patient->objective_label)

@section('content')
    @php
        $user = auth()->user();
        $latest = $latestLog;
        $oldest = $oldestLog;
        $delta = ($latest && $oldest && $logs->count() > 1) ? round($latest->weight_kg - $oldest->weight_kg, 1) : null;

        $goalProgress = null;
        if ($latest && $oldest && $patient->target_weight_kg !== null && abs($oldest->weight_kg - $patient->target_weight_kg) > 0.1) {
            $goalProgress = (int) round((($oldest->weight_kg - $latest->weight_kg) / ($oldest->weight_kg - $patient->target_weight_kg)) * 100);
            $goalProgress = max(0, min(100, $goalProgress));
        }

        [$bmiClasses, $bmiLabel] = \App\Models\Patient::bmiCategoryClasses($latest?->bmi);
        $latestLogTs = $logs->first()?->measured_at;
    @endphp

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('patients.index') }}" class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
            <x-icon name="arrow-left" class="size-4" />
            Volver a pacientes
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @can('create', \App\Models\MealPlan::class)
                <a href="{{ route('meal-plans.create', ['patient_id' => $patient->id]) }}" class="btn-secondary btn-sm">
                    <x-icon name="clipboard" class="size-4" />
                    Nuevo plan
                </a>
            @endcan
            @can('update', $patient)
                <a href="{{ route('patients.edit', $patient) }}" class="btn-secondary btn-sm">
                    <x-icon name="edit" class="size-4" />
                    Editar ficha
                </a>
            @endcan
            @can('delete', $patient)
                <form method="POST" action="{{ route('patients.destroy', $patient) }}" onsubmit="return confirm('¿Eliminar a {{ addslashes($patient->full_name) }}? Se borrarán su historial, planes y PDFs. Esta acción no se puede deshacer.');">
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

    {{-- Cabecera del paciente --}}
    <section class="card p-5 sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-4">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-lg font-bold text-white shadow-sm shadow-brand-600/25">
                    {{ \Illuminate\Support\Str::of($patient->full_name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ $patient->full_name }}</h2>
                        <x-patient-status :status="$patient->status" />
                    </div>
                    <p class="mt-1 text-sm text-slate-600">{{ $patient->objective_label }} · {{ $patient->activity_label }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><x-icon name="phone" class="size-4 text-slate-400" /> {{ \App\Support\Phone::pretty($patient->phone) }}</span>
                        @if ($patient->email)
                            <span class="inline-flex items-center gap-1.5"><x-icon name="mail" class="size-4 text-slate-400" /> {{ $patient->email }}</span>
                        @endif
                        <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-slate-400" /> {{ $patient->age !== null ? $patient->age.' años' : 'Edad sin capturar' }}@if ($patient->sex_label) · {{ $patient->sex_label }}@endif</span>
                    </div>
                </div>
            </div>
            <dl class="grid shrink-0 grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-4 lg:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Estatura</dt>
                    <dd class="font-semibold text-slate-800">{{ $patient->height_cm !== null ? number_format($patient->height_cm, 1).' cm' : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Peso objetivo</dt>
                    <dd class="font-semibold text-slate-800">{{ $patient->target_weight_kg !== null ? number_format($patient->target_weight_kg, 1).' kg' : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Última consulta</dt>
                    <dd class="font-semibold text-slate-800">{{ $patient->last_visit_at ? $patient->last_visit_at->copy()->locale('es')->translatedFormat('d M Y') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Nutriólogo</dt>
                    <dd class="font-semibold text-slate-800">{{ $patient->nutritionist?->name ?? 'Sin asignar' }}</dd>
                </div>
            </dl>
        </div>

        @if ($patient->allergies || $patient->medical_notes || $patient->emergency_contact_name)
            <div class="mt-5 grid grid-cols-1 gap-3 border-t border-stone-100 pt-5 md:grid-cols-2">
                @if ($patient->allergies)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
                        <p class="flex items-center gap-1.5 text-xs font-bold tracking-wide text-amber-800 uppercase"><x-icon name="alert" class="size-4" /> Alergias e intolerancias</p>
                        <p class="mt-1 text-sm whitespace-pre-line text-amber-900">{{ $patient->allergies }}</p>
                    </div>
                @endif
                @if ($patient->medical_notes)
                    <div class="rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3">
                        <p class="text-xs font-bold tracking-wide text-slate-600 uppercase">Notas médicas</p>
                        <p class="mt-1 text-sm whitespace-pre-line text-slate-700">{{ $patient->medical_notes }}</p>
                    </div>
                @endif
                @if ($patient->emergency_contact_name)
                    <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 md:col-span-2">
                        <p class="text-xs font-bold tracking-wide text-slate-600 uppercase">Contacto de emergencia</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_name }} · {{ $patient->emergency_contact_phone ?? 'sin teléfono' }}</p>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- Indicadores antropométricos --}}
    <section class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Peso actual</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $latest ? number_format($latest->weight_kg, 1) : '—' }}<span class="ml-1 text-base font-semibold text-slate-500">kg</span></p>
            @if ($delta !== null)
                <p class="mt-2 text-xs {{ $delta <= 0 ? 'text-brand-700' : 'text-amber-700' }}">
                    <span class="font-semibold">{{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 1) }} kg</span> desde la primera medición
                </p>
            @else
                <p class="mt-2 text-xs text-slate-500">{{ $latest ? $latest->measured_at->copy()->locale('es')->translatedFormat('d M Y') : 'Sin mediciones registradas' }}</p>
            @endif
        </article>

        <article class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">IMC actual</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $latest?->bmi !== null ? number_format($latest->bmi, 1) : '—' }}</p>
            <p class="mt-2"><span class="badge {{ $bmiClasses }}">{{ $latest?->bmi !== null ? $bmiLabel : 'Sin dato' }}</span></p>
        </article>

        <article class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Progreso al objetivo</p>
            @if ($goalProgress !== null)
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $goalProgress }}%</p>
                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $goalProgress }}%"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Meta: {{ number_format($patient->target_weight_kg, 1) }} kg</p>
            @else
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-400">—</p>
                <p class="mt-2 text-xs text-slate-500">Captura peso objetivo y al menos dos mediciones.</p>
            @endif
        </article>

        <article class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Adherencia reciente</p>
            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $latest?->adherence_score !== null ? $latest->adherence_score.'%' : '—' }}</p>
            <p class="mt-2 text-xs text-slate-500">{{ $logs->count() }} medición(es) en el historial</p>
        </article>
    </section>

    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        {{-- Historial y evolución --}}
        <div class="space-y-5 xl:col-span-2">
            <section class="card p-5">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Evolución de peso</h3>
                        <p class="text-sm text-slate-500">Historial de mediciones registradas</p>
                    </div>
                </div>
                @if ($logs->count() >= 2)
                    @include('partials.chart', ['id' => 'chart-patient-weight', 'config' => $weightChart, 'label' => 'Evolución de peso del paciente'])
                @else
                    <div class="flex h-48 flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50 px-6 text-center">
                        <x-icon name="heart" class="size-8 text-stone-400" />
                        <p class="mt-3 text-sm font-semibold text-slate-700">Se necesitan al menos dos mediciones</p>
                        <p class="mt-1 text-xs text-slate-500">Registra nuevas mediciones para visualizar la evolución de peso.</p>
                    </div>
                @endif
            </section>

            <section class="card overflow-hidden">
                <div class="p-5 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Historial antropométrico</h3>
                    <p class="text-sm text-slate-500">Peso, composición corporal y adherencia por consulta</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-100">
                        <thead class="bg-stone-50/70">
                            <tr>
                                <th class="table-th">Fecha</th>
                                <th class="table-th">Peso</th>
                                <th class="table-th">IMC</th>
                                <th class="table-th">Grasa / Músculo</th>
                                <th class="table-th">Cintura</th>
                                <th class="table-th">Adherencia</th>
                                <th class="table-th">Notas</th>
                                <th class="table-th"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($logs as $log)
                                @php [$logBmiClasses, $logBmiLabel] = \App\Models\Patient::bmiCategoryClasses($log->bmi); @endphp
                                <tr class="align-top hover:bg-stone-50/60">
                                    <td class="table-td whitespace-nowrap">
                                        <span class="font-semibold text-slate-800">{{ $log->measured_at->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                                        <span class="block text-xs text-slate-500">{{ $log->recorder?->name ?? 'Sistema' }}</span>
                                    </td>
                                    <td class="table-td font-semibold whitespace-nowrap text-slate-800">{{ number_format($log->weight_kg, 1) }} kg</td>
                                    <td class="table-td whitespace-nowrap">
                                        {{ $log->bmi !== null ? number_format($log->bmi, 1) : '—' }}
                                        @if ($log->bmi !== null)
                                            <span class="badge mt-1 block w-fit {{ $logBmiClasses }}">{{ $logBmiLabel }}</span>
                                        @endif
                                    </td>
                                    <td class="table-td text-xs whitespace-nowrap">
                                        <span class="block">Grasa: {{ $log->body_fat_pct !== null ? number_format($log->body_fat_pct, 1).'%' : '—' }}</span>
                                        <span class="block">Músculo: {{ $log->muscle_pct !== null ? number_format($log->muscle_pct, 1).'%' : '—' }}</span>
                                    </td>
                                    <td class="table-td whitespace-nowrap">{{ $log->waist_cm !== null ? number_format($log->waist_cm, 1).' cm' : '—' }}</td>
                                    <td class="table-td">
                                        @if ($log->adherence_score !== null)
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="h-1.5 w-10 overflow-hidden rounded-full bg-stone-100"><span class="block h-full rounded-full {{ $log->adherence_score >= 75 ? 'bg-brand-500' : ($log->adherence_score >= 50 ? 'bg-amber-400' : 'bg-rose-500') }}" style="width: {{ $log->adherence_score }}%"></span></span>
                                                <span class="text-xs font-semibold text-slate-700">{{ $log->adherence_score }}%</span>
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="table-td max-w-48 text-xs text-slate-600">{{ $log->notes ?: '—' }}</td>
                                    <td class="table-td text-right">
                                        @if ($user->can('deleteAnthropometry', [$patient, $log]))
                                            <form method="POST" action="{{ route('patients.anthropometry-logs.destroy', [$patient, $log]) }}" onsubmit="return confirm('¿Eliminar esta medición del historial?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Eliminar medición" aria-label="Eliminar medición del {{ $log->measured_at->format('d/m/Y') }}">
                                                    <x-icon name="trash" class="size-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">Aún no hay mediciones registradas para este paciente.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-start justify-between gap-3 p-5 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Planes alimentarios</h3>
                        <p class="text-sm text-slate-500">Dietas creadas para este paciente</p>
                    </div>
                    @can('create', \App\Models\MealPlan::class)
                        <a href="{{ route('meal-plans.create', ['patient_id' => $patient->id]) }}" class="btn-secondary btn-sm">
                            <x-icon name="plus" class="size-4" />
                            Nuevo plan
                        </a>
                    @endcan
                </div>
                @forelse ($patient->mealPlans as $plan)
                    <a href="{{ route('meal-plans.show', $plan) }}" class="flex flex-wrap items-center gap-3 border-t border-stone-100 px-5 py-3.5 transition hover:bg-stone-50/70">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-icon name="clipboard" class="size-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $plan->title }}</span>
                            <span class="block text-xs text-slate-500">
                                Vigencia {{ $plan->start_date->copy()->locale('es')->translatedFormat('d M Y') }} – {{ $plan->end_date->copy()->locale('es')->translatedFormat('d M Y') }}
                                @if ($plan->sent_at) · Enviado {{ $plan->sent_at->copy()->locale('es')->diffForHumans() }}@endif
                            </span>
                        </span>
                        @if ($plan->latestWhatsappLog)
                            <x-whatsapp-status :status="$plan->latestWhatsappLog->status" />
                        @endif
                        <x-plan-status :status="$plan->effectiveStatus()" />
                        <x-icon name="chevron-right" class="size-4 shrink-0 text-slate-400" />
                    </a>
                @empty
                    <div class="border-t border-stone-100 px-6 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Sin planes alimentarios</p>
                        <p class="mt-1 text-xs text-slate-500">Crea el primer plan personalizado para {{ \Illuminate\Support\Str::of($patient->full_name)->explode(' ')->first() }}.</p>
                    </div>
                @endforelse
            </section>
        </div>

        {{-- Formulario de nueva medición --}}
        <div>
            @if ($canRecord)
                <section class="card p-5 sm:p-6 xl:sticky xl:top-24" x-data="{ adherence: {{ (int) old('adherence_score', 80) }} }">
                    <h3 class="text-base font-bold text-slate-900">Registrar medición</h3>
                    <p class="mt-0.5 text-sm text-slate-500">Agrega una consulta de seguimiento al historial.</p>

                    <form method="POST" action="{{ route('patients.anthropometry-logs.store', $patient) }}" class="mt-5 space-y-4" novalidate>
                        @csrf
                        <div>
                            <label for="measured_at" class="field-label">Fecha de medición <span class="text-rose-500">*</span></label>
                            <input id="measured_at" name="measured_at" type="date" value="{{ old('measured_at', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="field-input @error('measured_at') !border-rose-400 @enderror">
                            @error('measured_at') <p class="field-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="weight_kg" class="field-label">Peso (kg) <span class="text-rose-500">*</span></label>
                                <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="20" max="400" value="{{ old('weight_kg') }}" required class="field-input @error('weight_kg') !border-rose-400 @enderror" placeholder="68.5">
                                @error('weight_kg') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="height_cm" class="field-label">Estatura (cm)</label>
                                <input id="height_cm" name="height_cm" type="number" step="0.1" min="80" max="250" value="{{ old('height_cm', $patient->height_cm) }}" class="field-input @error('height_cm') !border-rose-400 @enderror" placeholder="165.0">
                                @error('height_cm') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="body_fat_pct" class="field-label">% Grasa</label>
                                <input id="body_fat_pct" name="body_fat_pct" type="number" step="0.1" min="2" max="70" value="{{ old('body_fat_pct') }}" class="field-input @error('body_fat_pct') !border-rose-400 @enderror" placeholder="28.5">
                                @error('body_fat_pct') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="muscle_pct" class="field-label">% Músculo</label>
                                <input id="muscle_pct" name="muscle_pct" type="number" step="0.1" min="5" max="80" value="{{ old('muscle_pct') }}" class="field-input @error('muscle_pct') !border-rose-400 @enderror" placeholder="32.0">
                                @error('muscle_pct') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="waist_cm" class="field-label">Cintura (cm)</label>
                                <input id="waist_cm" name="waist_cm" type="number" step="0.1" min="30" max="250" value="{{ old('waist_cm') }}" class="field-input @error('waist_cm') !border-rose-400 @enderror" placeholder="82.0">
                                @error('waist_cm') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="adherence_score" class="field-label">Adherencia: <span class="font-bold text-brand-700" x-text="adherence + '%'"></span></label>
                                <input id="adherence_score" name="adherence_score" type="range" min="0" max="100" step="5" x-model="adherence" value="{{ old('adherence_score', 80) }}" class="mt-2.5 w-full accent-brand-600">
                                @error('adherence_score') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="field-label">Notas de la consulta</label>
                            <textarea id="notes" name="notes" rows="3" class="field-input @error('notes') !border-rose-400 @enderror" placeholder="Observaciones, ajustes al plan, síntomas…">{{ old('notes') }}</textarea>
                            @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="btn-primary w-full">
                            <x-icon name="plus" class="size-4" />
                            Guardar medición
                        </button>
                    </form>
                </section>
            @else
                <div class="rounded-2xl border border-dashed border-stone-300 bg-stone-50 p-5 text-sm text-slate-600">
                    Tu rol no permite registrar mediciones para este paciente.
                </div>
            @endif
        </div>
    </div>
@endsection
