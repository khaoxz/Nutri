@extends('layouts.app')

@section('title', $plan->title)
@section('subtitle', 'Plan alimentario · ' . $plan->patient->full_name)

@section('content')
    @php
        $user = auth()->user();
        $effective = $plan->effectiveStatus();
        $targets = [
            'calories' => $plan->target_calories,
            'protein_g' => $plan->target_protein_g,
            'carbs_g' => $plan->target_carbs_g,
            'fat_g' => $plan->target_fat_g,
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <a href="{{ route('meal-plans.index') }}" class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-brand-700">
            <x-icon name="arrow-left" class="size-4" />
            Volver a planes
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $plan)
                <a href="{{ route('meal-plans.edit', $plan) }}" class="btn-secondary btn-sm">
                    <x-icon name="edit" class="size-4" />
                    Editar plan
                </a>
            @endcan
            @can('generatePdf', $plan)
                <a href="{{ route('meal-plans.pdf.show', ['meal_plan' => $plan, 'download' => 1]) }}" class="btn-secondary btn-sm">
                    <x-icon name="download" class="size-4" />
                    Descargar PDF
                </a>
                <a href="{{ route('meal-plans.pdf.show', $plan) }}" target="_blank" rel="noopener" class="btn-primary btn-sm">
                    <x-icon name="eye" class="size-4" />
                    Ver PDF
                </a>
            @endcan
            @can('delete', $plan)
                <form method="POST" action="{{ route('meal-plans.destroy', $plan) }}" onsubmit="return confirm('¿Eliminar el plan “{{ addslashes($plan->title) }}”? También se borrará su PDF. Esta acción no se puede deshacer.');">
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

    {{-- Cabecera del plan --}}
    <section class="card p-5 sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $plan->title }}</h2>
                    <x-plan-status :status="$effective" />
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
                    <a href="{{ route('patients.show', $plan->patient) }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:text-brand-800">
                        <x-icon name="users" class="size-4" />
                        {{ $plan->patient->full_name }}
                    </a>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-slate-400" /> Vigencia: {{ $plan->start_date->copy()->locale('es')->translatedFormat('d M Y') }} – {{ $plan->end_date->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="heart" class="size-4 text-slate-400" /> {{ $plan->patient->objective_label }}</span>
                    @if ($plan->nutritionist)
                        <span class="inline-flex items-center gap-1.5"><x-icon name="shield" class="size-4 text-slate-400" /> {{ $plan->nutritionist->name }}</span>
                    @endif
                </div>
                @if ($plan->notes)
                    <p class="mt-3 rounded-xl bg-stone-50 px-3.5 py-2.5 text-xs whitespace-pre-line text-slate-600"><span class="font-semibold text-slate-700">Notas internas:</span> {{ $plan->notes }}</p>
                @endif
            </div>

            <dl class="grid shrink-0 grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4 lg:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Promedio diario</dt>
                    <dd class="text-lg font-bold text-slate-900">{{ number_format($averages['calories']) }} <span class="text-xs font-semibold text-slate-500">kcal</span></dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Objetivo energético</dt>
                    <dd class="text-lg font-bold text-slate-900">{{ $plan->target_calories ? number_format($plan->target_calories) : '—' }} @if ($plan->target_calories)<span class="text-xs font-semibold text-slate-500">kcal</span>@endif</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Estructura</dt>
                    <dd class="font-semibold text-slate-800">{{ $plan->days_count }} día(s) · {{ $plan->items->count() }} alimentos</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">PDF</dt>
                    <dd class="font-semibold {{ $plan->pdf_path ? 'text-brand-700' : 'text-slate-500' }}">
                        {{ $plan->pdf_path ? 'Generado '.$plan->pdf_generated_at?->copy()->locale('es')->diffForHumans() : 'Sin generar' }}
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Promedios vs objetivos --}}
        <div class="mt-5 grid grid-cols-2 gap-3 border-t border-stone-100 pt-5 sm:grid-cols-4">
            @foreach (['calories' => ['Calorías', 'kcal'], 'protein_g' => ['Proteína', 'g'], 'carbs_g' => ['Carbohidratos', 'g'], 'fat_g' => ['Grasa', 'g']] as $key => [$label, $unit])
                @php
                    $average = $averages[$key];
                    $target = $targets[$key];
                    $percent = $target ? (int) round(($average / $target) * 100) : null;
                @endphp
                <div class="rounded-2xl border border-stone-200/80 bg-stone-50/60 px-4 py-3">
                    <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{{ $label }}</p>
                    <p class="mt-1 text-xl font-bold tracking-tight text-slate-900">
                        {{ number_format($average, $key === 'calories' ? 0 : 1) }} <span class="text-xs font-semibold text-slate-500">{{ $unit }}/día</span>
                    </p>
                    @if ($target)
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-stone-200">
                            <div class="h-full rounded-full {{ $percent >= 90 && $percent <= 110 ? 'bg-brand-500' : 'bg-amber-400' }}" style="width: {{ min(100, max(0, $percent)) }}%"></div>
                        </div>
                        <p class="mt-1.5 text-[11px] text-slate-500">Meta: {{ number_format($target) }} {{ $unit }} · {{ $percent }}%</p>
                    @else
                        <p class="mt-2 text-[11px] text-slate-400">Sin objetivo definido</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        {{-- Menú por día --}}
        <div class="space-y-5 xl:col-span-2">
            @if ($days->count() > 1)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Ir a:</span>
                    @foreach ($days as $day)
                        <a href="#dia-{{ $day['number'] }}" class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-800 hover:ring-brand-200">
                            {{ $day['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif

            @foreach ($days as $day)
                @php $dayMeals = collect($day['meals'])->filter(fn (array $meal): bool => $meal['items']->isNotEmpty()); @endphp
                <section id="dia-{{ $day['number'] }}" class="card scroll-mt-24 overflow-hidden">
                    <header class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 bg-stone-50/70 px-5 py-3.5">
                        <h3 class="text-base font-bold text-slate-900">{{ $day['label'] }}</h3>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            <span class="badge bg-brand-100 text-brand-800">{{ number_format($day['totals']['calories']) }} kcal</span>
                            <span>P {{ number_format($day['totals']['protein_g'], 1) }} g</span>
                            <span>C {{ number_format($day['totals']['carbs_g'], 1) }} g</span>
                            <span>G {{ number_format($day['totals']['fat_g'], 1) }} g</span>
                        </div>
                    </header>

                    @if ($dayMeals->isEmpty())
                        <div class="px-5 py-8 text-center text-sm text-slate-500">
                            Este día todavía no tiene alimentos registrados.
                        </div>
                    @else
                        <div class="divide-y divide-stone-100">
                            @foreach ($dayMeals as $meal)
                                <div class="p-5">
                                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-sm font-bold text-slate-900">{{ $meal['label'] }}</h4>
                                        <span class="text-xs font-semibold text-slate-500">{{ number_format($meal['totals']['calories']) }} kcal</span>
                                    </div>
                                    <div class="overflow-x-auto rounded-xl border border-stone-100">
                                        <table class="min-w-full divide-y divide-stone-100 text-sm">
                                            <thead class="bg-stone-50/60">
                                                <tr>
                                                    <th class="px-3 py-2 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Alimento</th>
                                                    <th class="px-3 py-2 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Porción</th>
                                                    <th class="hidden px-3 py-2 text-left text-[11px] font-semibold tracking-wide text-slate-500 uppercase md:table-cell">Grupo</th>
                                                    <th class="px-3 py-2 text-right text-[11px] font-semibold tracking-wide text-slate-500 uppercase">kcal</th>
                                                    <th class="px-3 py-2 text-right text-[11px] font-semibold tracking-wide text-slate-500 uppercase">P</th>
                                                    <th class="px-3 py-2 text-right text-[11px] font-semibold tracking-wide text-slate-500 uppercase">C</th>
                                                    <th class="px-3 py-2 text-right text-[11px] font-semibold tracking-wide text-slate-500 uppercase">G</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-stone-100 bg-white">
                                                @foreach ($meal['items'] as $item)
                                                    <tr>
                                                        <td class="px-3 py-2.5 font-medium text-slate-800">{{ $item->food }}</td>
                                                        <td class="px-3 py-2.5 text-xs whitespace-nowrap text-slate-500">{{ $item->portion ?: '—' }}</td>
                                                        <td class="hidden px-3 py-2.5 text-xs whitespace-nowrap text-slate-500 md:table-cell">{{ $item->equivalence_group ?: '—' }}</td>
                                                        <td class="px-3 py-2.5 text-right font-semibold whitespace-nowrap text-slate-800">{{ number_format($item->calories) }}</td>
                                                        <td class="px-3 py-2.5 text-right text-xs whitespace-nowrap text-slate-500">{{ number_format($item->protein_g, 1) }}</td>
                                                        <td class="px-3 py-2.5 text-right text-xs whitespace-nowrap text-slate-500">{{ number_format($item->carbs_g, 1) }}</td>
                                                        <td class="px-3 py-2.5 text-right text-xs whitespace-nowrap text-slate-500">{{ number_format($item->fat_g, 1) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach

            @if ($plan->recommendations)
                <section class="card p-5 sm:p-6">
                    <h3 class="flex items-center gap-2 text-base font-bold text-slate-900">
                        <x-icon name="sparkles" class="size-5 text-brand-600" />
                        Recomendaciones para {{ \Illuminate\Support\Str::of($plan->patient->full_name)->explode(' ')->first() }}
                    </h3>
                    <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $plan->recommendations }}</p>
                </section>
            @endif
        </div>

        {{-- Panel lateral: PDF y WhatsApp --}}
        <div class="space-y-5">
            @can('generatePdf', $plan)
                <section class="card p-5">
                    <h3 class="text-base font-bold text-slate-900">Documento PDF</h3>
                    <p class="mt-1 text-sm text-slate-500">Incluye logo del consultorio, datos del paciente, vigencia, menú completo y aviso de emergencia médica.</p>

                    <div class="mt-4 rounded-2xl border {{ $plan->pdf_path ? 'border-brand-100 bg-brand-50/70' : 'border-dashed border-stone-300 bg-stone-50' }} px-4 py-3 text-sm">
                        @if ($plan->pdf_path)
                            <p class="flex items-center gap-2 font-semibold text-brand-900"><x-icon name="check" class="size-4" /> PDF listo</p>
                            <p class="mt-1 text-xs text-brand-800/80">Generado {{ $plan->pdf_generated_at?->copy()->locale('es')->translatedFormat('d M Y, H:i') }}. Se actualiza automáticamente al enviarlo por WhatsApp.</p>
                        @else
                            <p class="font-semibold text-slate-700">Aún no se ha generado</p>
                            <p class="mt-1 text-xs text-slate-500">Se creará la primera vez que lo visualices o descargues.</p>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-col gap-2">
                        <a href="{{ route('meal-plans.pdf.show', $plan) }}" target="_blank" rel="noopener" class="btn-primary w-full">
                            <x-icon name="eye" class="size-4" />
                            {{ $plan->pdf_path ? 'Abrir PDF' : 'Generar y ver PDF' }}
                        </a>
                        <a href="{{ route('meal-plans.pdf.show', ['meal_plan' => $plan, 'download' => 1]) }}" class="btn-secondary w-full">
                            <x-icon name="download" class="size-4" />
                            Descargar PDF
                        </a>
                        @if ($plan->pdf_path)
                            <form method="POST" action="{{ route('meal-plans.pdf.regenerate', $plan) }}">
                                @csrf
                                <button type="submit" class="btn-ghost w-full">
                                    <x-icon name="arrow-path" class="size-4" />
                                    Regenerar PDF
                                </button>
                            </form>
                        @endif
                    </div>
                </section>
            @endcan

            @can('sendWhatsApp', $plan)
                <section class="card p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Compartir por WhatsApp</h3>
                            <p class="mt-1 text-sm text-slate-500">Envía el plan en PDF con un enlace firmado de vigencia limitada.</p>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                            <x-icon name="chat" class="size-5" />
                        </span>
                    </div>

                    <div class="mt-4 flex items-center gap-2 rounded-xl bg-stone-50 px-3 py-2.5 text-xs text-slate-600 ring-1 ring-stone-200">
                        <x-icon name="send" class="size-4 shrink-0 text-brand-600" />
                        <span>
                            Modo actual:
                            <span class="font-semibold text-slate-800">{{ $whatsappMode === 'cloud' ? 'WhatsApp Cloud API (automático)' : 'Enlace wa.me (rápido)' }}</span>
                            · <a href="{{ route('settings.edit') }}#whatsapp" class="font-semibold text-brand-700 hover:text-brand-800">cambiar</a>
                        </span>
                    </div>

                    @if ($whatsappMode === 'cloud' && ! $whatsappCloudConfigured)
                        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs text-amber-900">
                            <p class="font-bold">Cloud API sin credenciales</p>
                            <p class="mt-1">Agrega <span class="font-mono">WHATSAPP_PHONE_NUMBER_ID</span> y <span class="font-mono">WHATSAPP_ACCESS_TOKEN</span> en el <span class="font-mono">.env</span> para habilitar el envío automático.</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('meal-plans.whatsapp', $plan) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="whatsapp_phone" class="field-label">Teléfono de envío</label>
                            <input id="whatsapp_phone" name="phone" type="tel" value="{{ old('phone', $plan->patient->phone) }}" placeholder="+52 55 1234 5678"
                                   class="field-input @error('phone') !border-rose-400 @enderror">
                            <p class="mt-1.5 text-xs text-slate-500">Puedes cambiar el número (ej. el de un tutor). Si son 10 dígitos se agrega +52.</p>
                        </div>

                        <button type="submit" class="btn-primary w-full" @disabled($whatsappMode === 'cloud' && ! $whatsappCloudConfigured)>
                            <x-icon name="send" class="size-4" />
                            {{ $whatsappMode === 'cloud' ? 'Enviar PDF por WhatsApp' : 'Preparar enlace de WhatsApp' }}
                        </button>

                        <p class="text-[11px] leading-relaxed text-slate-500">
                            @if ($whatsappMode === 'cloud')
                                El envío se procesa en segundo plano con la cola de Laravel (<span class="font-mono">php artisan queue:work</span>). El estado se actualiza con el webhook.
                            @else
                                Se generará el PDF y un enlace <span class="font-mono">wa.me</span> firmado por {{ app(\App\Services\ClinicSettings::class)->pdfLinkDays() }} día(s). El mensaje se abrirá en WhatsApp para que lo envíes desde tu dispositivo.
                            @endif
                        </p>
                    </form>
                </section>
            @endcan

            @unless ($user->isNutritionist())
                <section class="rounded-2xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-900">
                    <p class="flex items-center gap-2 font-bold"><x-icon name="shield" class="size-4" /> Vista de solo lectura</p>
                    <p class="mt-1.5 text-xs leading-relaxed">Como asistente puedes consultar el plan y su historial de envíos. La edición, el PDF y el envío por WhatsApp corresponden al nutriólogo.</p>
                </section>
            @endunless

            <section class="card p-5">
                <h3 class="text-base font-bold text-slate-900">Datos del paciente</h3>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500">Teléfono</dt>
                        <dd class="text-right font-medium text-slate-800">{{ $plan->patient->phone }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500">Edad</dt>
                        <dd class="text-right font-medium text-slate-800">{{ $plan->patient->age !== null ? $plan->patient->age.' años' : 'Sin capturar' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500">Objetivo</dt>
                        <dd class="text-right font-medium text-slate-800">{{ $plan->patient->objective_label }}</dd>
                    </div>
                    @if ($plan->patient->allergies)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-900">
                            <p class="font-bold">Alergias / intolerancias</p>
                            <p class="mt-0.5 whitespace-pre-line">{{ $plan->patient->allergies }}</p>
                        </div>
                    @endif
                </dl>
                <a href="{{ route('patients.show', $plan->patient) }}" class="btn-secondary btn-sm mt-4 w-full">Ver ficha clínica completa</a>
            </section>
        </div>
    </div>

    {{-- Historial de envíos del plan --}}
    <section class="card mt-5 overflow-hidden">
        <div class="flex flex-wrap items-start justify-between gap-3 p-5 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Envíos de este plan</h3>
                <p class="text-sm text-slate-500">Bitácora de WhatsApp asociada al plan</p>
            </div>
            <a href="{{ route('whatsapp-logs.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Ver toda la bitácora</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/70">
                    <tr>
                        <th class="table-th">Fecha</th>
                        <th class="table-th">Teléfono</th>
                        <th class="table-th">Modo</th>
                        <th class="table-th">Estado</th>
                        <th class="table-th">Detalle</th>
                        <th class="table-th">Enviado por</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($plan->whatsappLogs as $log)
                        <tr class="align-top">
                            <td class="table-td whitespace-nowrap">
                                <span class="font-medium text-slate-800">{{ $log->created_at->copy()->locale('es')->translatedFormat('d M Y') }}</span>
                                <span class="block text-xs text-slate-500">{{ $log->created_at->copy()->locale('es')->translatedFormat('H:i') }}</span>
                            </td>
                            <td class="table-td whitespace-nowrap">{{ $log->phone }}</td>
                            <td class="table-td text-xs whitespace-nowrap">{{ $log->mode_label }}</td>
                            <td class="table-td"><x-whatsapp-status :status="$log->status" /></td>
                            <td class="table-td max-w-72 text-xs">
                                @if ($log->error)
                                    <span class="font-medium text-rose-600">{{ $log->error }}</span>
                                @elseif ($log->provider_message_id)
                                    <span class="font-mono text-[11px] text-slate-500">{{ $log->provider_message_id }}</span>
                                @else
                                    <span class="line-clamp-2 text-slate-500">{{ $log->message }}</span>
                                @endif
                            </td>
                            <td class="table-td text-xs whitespace-nowrap">{{ $log->user?->name ?? 'Sistema' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Todavía no se ha compartido este plan por WhatsApp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
