@php
    $statuses = ['draft' => 'Borrador (no visible para el paciente)', 'active' => 'Activo (vigente para el paciente)', 'expired' => 'Vencido', 'archived' => 'Archivado'];
@endphp

@if ($errors->any())
    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800" role="alert">
        <p class="flex items-center gap-2 font-bold"><x-icon name="alert" class="size-5" /> Revisa la información del plan</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
    <div class="space-y-5 xl:col-span-2">
        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Datos generales</h2>
            <p class="mt-0.5 text-sm text-slate-500">Paciente, vigencia y estado del plan.</p>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="patient_id" class="field-label">Paciente <span class="text-rose-500">*</span></label>
                    <select id="patient_id" name="patient_id" required class="field-input @error('patient_id') !border-rose-400 @enderror">
                        <option value="">Selecciona un paciente…</option>
                        @foreach ($patients as $patientOption)
                            <option value="{{ $patientOption->id }}" @selected((string) old('patient_id', $plan->patient_id) === (string) $patientOption->id)>
                                {{ $patientOption->full_name }} · {{ $patientOption->phone }}
                            </option>
                        @endforeach
                    </select>
                    @error('patient_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="title" class="field-label">Nombre del plan <span class="text-rose-500">*</span></label>
                    <input id="title" name="title" type="text" value="{{ old('title', $plan->title) }}" required maxlength="160"
                           class="field-input @error('title') !border-rose-400 @enderror" placeholder="Ej. Plan de descenso de peso · 1,500 kcal">
                    @error('title') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="start_date" class="field-label">Inicio de vigencia <span class="text-rose-500">*</span></label>
                    <input id="start_date" name="start_date" type="date" x-ref="startDate"
                           value="{{ old('start_date', $plan->start_date?->format('Y-m-d')) }}" required
                           @change="endDate.value = addDaysToDate($event.target.value, Math.max(1, Number(daysCount)) - 1)"
                           class="field-input @error('start_date') !border-rose-400 @enderror">
                    @error('start_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="end_date" class="field-label">Fin de vigencia <span class="text-rose-500">*</span></label>
                    <input id="end_date" name="end_date" type="date" x-ref="endDate"
                           value="{{ old('end_date', $plan->end_date?->format('Y-m-d')) }}" required
                           class="field-input @error('end_date') !border-rose-400 @enderror">
                    <p class="mt-1.5 text-xs text-slate-500">Se calcula según la duración; puedes ajustarlo manualmente.</p>
                    @error('end_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="days_count" class="field-label">Duración del ciclo (días) <span class="text-rose-500">*</span></label>
                    <select id="days_count" name="days_count" x-model="daysCount" required
                            @change="endDate.value = addDaysToDate($refs.startDate.value, Math.max(1, Number(daysCount)) - 1)"
                            class="field-input @error('days_count') !border-rose-400 @enderror">
                        @for ($day = 1; $day <= 7; $day++)
                            <option value="{{ $day }}" @selected((int) old('days_count', $plan->days_count ?? 5) === $day)>{{ $day }} {{ $day === 1 ? 'día' : 'días' }}</option>
                        @endfor
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">Cada día debe tener al menos un alimento.</p>
                    @error('days_count') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="field-label">Estado <span class="text-rose-500">*</span></label>
                    <select id="status" name="status" required class="field-input @error('status') !border-rose-400 @enderror">
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $plan->status ?? 'draft') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <div class="flex flex-col gap-1">
                <h2 class="text-base font-bold text-slate-900">Constructor del plan</h2>
                <p class="text-sm text-slate-500">Elige un día, agrega alimentos a cada comida y captura sus nutrimentos. Los totales se calculan automáticamente.</p>
            </div>

            <div class="mt-4 flex flex-wrap gap-2" role="tablist" aria-label="Días del plan">
                <template x-for="day in Number(daysCount)" :key="day">
                    <button type="button" role="tab"
                            @click="activeDay = day"
                            :aria-selected="activeDay === day"
                            :class="activeDay === day ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/25' : 'bg-stone-100 text-slate-600 hover:bg-stone-200'"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold transition">
                        <span x-text="dayLabel(day)"></span>
                        <span class="size-1.5 rounded-full"
                              :class="activeDay === day ? 'bg-white' : (mealTypes.some((meal) => itemsFor(day, meal.value).length > 0) ? 'bg-brand-500' : 'bg-stone-300')"></span>
                    </button>
                </template>
            </div>

            @error('items') <p class="field-error mt-3">{{ $message }}</p> @enderror

            <div class="mt-4 space-y-4">
                <template x-for="meal in mealTypes" :key="meal.value">
                    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-stone-50/40">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-200 bg-white px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-sm font-bold text-slate-900" x-text="meal.label"></h3>
                                <span class="badge bg-brand-50 text-brand-800">
                                    <span x-text="format(mealTotals(activeDay, meal.value).calories)"></span> kcal
                                </span>
                            </div>
                            <button type="button" @click="addItem(meal.value)" class="btn-secondary btn-sm">
                                <x-icon name="plus" class="size-4" />
                                Agregar alimento
                            </button>
                        </div>

                        <div class="px-4 py-3">
                            <p x-show="itemsFor(activeDay, meal.value).length === 0" class="rounded-xl border border-dashed border-stone-300 bg-white px-4 py-4 text-center text-xs text-slate-500">
                                Sin alimentos para <span x-text="meal.label.toLowerCase()"></span> en <span x-text="dayLabel(activeDay).toLowerCase()"></span>. Usa “Agregar alimento”.
                            </p>

                            <div class="space-y-3">
                                <template x-for="item in itemsFor(activeDay, meal.value)" :key="item.uid">
                                    <div :data-meal="meal.value" :data-day="activeDay"
                                         class="grid grid-cols-2 gap-3 rounded-2xl border border-stone-200 bg-white p-3 sm:grid-cols-6 lg:grid-cols-12">
                                        <input type="hidden" :name="'items[' + item.uid + '][day_number]'" :value="item.day_number">
                                        <input type="hidden" :name="'items[' + item.uid + '][meal_type]'" :value="item.meal_type">

                                        <div class="col-span-2 sm:col-span-6 lg:col-span-5">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Alimento</label>
                                            <input type="text" data-field="food" x-model="item.food" :name="'items[' + item.uid + '][food]'" required maxlength="160"
                                                   class="field-input px-2.5 py-2" placeholder="Ej. Omelette de claras con espinaca">
                                        </div>

                                        <div class="col-span-1 sm:col-span-3 lg:col-span-3">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Porción</label>
                                            <input type="text" x-model="item.portion" :name="'items[' + item.uid + '][portion]'" maxlength="80"
                                                   class="field-input px-2.5 py-2" placeholder="1 taza (240 ml)">
                                        </div>

                                        <div class="col-span-1 sm:col-span-3 lg:col-span-4">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Grupo</label>
                                            <select x-model="item.equivalence_group" :name="'items[' + item.uid + '][equivalence_group]'" class="field-input px-2.5 py-2">
                                                <option value="">Sin grupo</option>
                                                <template x-for="group in equivalenceGroups" :key="group">
                                                    <option :value="group" x-text="group" :selected="item.equivalence_group === group"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <div class="col-span-1 sm:col-span-3 lg:col-span-2">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">kcal</label>
                                            <input type="number" x-model.number="item.calories" :name="'items[' + item.uid + '][calories]'" min="0" max="5000" step="1"
                                                   class="field-input px-2.5 py-2" placeholder="0">
                                        </div>

                                        <div class="col-span-1 sm:col-span-3 lg:col-span-2">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Prot. (g)</label>
                                            <input type="number" x-model.number="item.protein_g" :name="'items[' + item.uid + '][protein_g]'" min="0" max="500" step="0.1"
                                                   class="field-input px-2.5 py-2" placeholder="0">
                                        </div>

                                        <div class="col-span-1 sm:col-span-3 lg:col-span-2">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Carb. (g)</label>
                                            <input type="number" x-model.number="item.carbs_g" :name="'items[' + item.uid + '][carbs_g]'" min="0" max="800" step="0.1"
                                                   class="field-input px-2.5 py-2" placeholder="0">
                                        </div>

                                        <div class="col-span-1 sm:col-span-3 lg:col-span-2">
                                            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Grasa (g)</label>
                                            <input type="number" x-model.number="item.fat_g" :name="'items[' + item.uid + '][fat_g]'" min="0" max="300" step="0.1"
                                                   class="field-input px-2.5 py-2" placeholder="0">
                                        </div>

                                        <div class="col-span-2 flex items-end justify-end sm:col-span-6 lg:col-span-4">
                                            <button type="button" @click="removeItem(item.uid)" class="inline-flex items-center justify-center rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Quitar alimento" aria-label="Quitar alimento">
                                                <x-icon name="trash" class="size-4" />
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-stone-200 bg-white px-4 py-2.5 text-[11px] font-medium text-slate-500">
                            <span>Total de la comida:</span>
                            <span>Prot. <span class="font-semibold text-slate-700" x-text="format(mealTotals(activeDay, meal.value).protein_g)"></span> g</span>
                            <span>Carb. <span class="font-semibold text-slate-700" x-text="format(mealTotals(activeDay, meal.value).carbs_g)"></span> g</span>
                            <span>Grasa <span class="font-semibold text-slate-700" x-text="format(mealTotals(activeDay, meal.value).fat_g)"></span> g</span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Indicaciones para el paciente</h2>
            <p class="mt-0.5 text-sm text-slate-500">Este texto aparece en el PDF del plan.</p>

            <div class="mt-5 grid grid-cols-1 gap-4">
                <div>
                    <label for="recommendations" class="field-label">Recomendaciones</label>
                    <textarea id="recommendations" name="recommendations" rows="5" maxlength="5000" class="field-input @error('recommendations') !border-rose-400 @enderror"
                              placeholder="Ej. Beber 2 litros de agua al día, cocinar al vapor o a la plancha, respetar horarios…">{{ old('recommendations', $plan->recommendations) }}</textarea>
                    @error('recommendations') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        <section class="card p-5 sm:p-6 xl:sticky xl:top-24">
            <h2 class="text-base font-bold text-slate-900">Objetivos nutrimentales</h2>
            <p class="mt-0.5 text-sm text-slate-500">Opcionales. Sirven de referencia para comparar el promedio diario del plan.</p>

            <div class="mt-5 grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label for="target_calories" class="field-label">Energía objetivo (kcal/día)</label>
                    <input id="target_calories" name="target_calories" type="number" min="500" max="8000" step="10"
                           value="{{ old('target_calories', $plan->target_calories) }}" class="field-input @error('target_calories') !border-rose-400 @enderror" placeholder="1500">
                    @error('target_calories') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="target_protein_g" class="field-label">Proteína (g)</label>
                    <input id="target_protein_g" name="target_protein_g" type="number" min="0" max="500" step="1"
                           value="{{ old('target_protein_g', $plan->target_protein_g) }}" class="field-input @error('target_protein_g') !border-rose-400 @enderror" placeholder="100">
                    @error('target_protein_g') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="target_fat_g" class="field-label">Grasa (g)</label>
                    <input id="target_fat_g" name="target_fat_g" type="number" min="0" max="300" step="1"
                           value="{{ old('target_fat_g', $plan->target_fat_g) }}" class="field-input @error('target_fat_g') !border-rose-400 @enderror" placeholder="45">
                    @error('target_fat_g') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="col-span-2">
                    <label for="target_carbs_g" class="field-label">Carbohidratos (g)</label>
                    <input id="target_carbs_g" name="target_carbs_g" type="number" min="0" max="800" step="1"
                           value="{{ old('target_carbs_g', $plan->target_carbs_g) }}" class="field-input @error('target_carbs_g') !border-rose-400 @enderror" placeholder="160">
                    @error('target_carbs_g') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-5 rounded-2xl border border-brand-100 bg-brand-50/70 p-4">
                <p class="flex items-center gap-2 text-xs font-bold tracking-wide text-brand-900 uppercase"><x-icon name="sparkles" class="size-4" /> Promedio diario del plan</p>
                <p class="mt-2 text-2xl font-bold tracking-tight text-brand-900">
                    <span x-text="format(averageCalories)"></span> <span class="text-sm font-semibold text-brand-700">kcal/día</span>
                </p>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-xl bg-white px-2 py-2">
                        <p class="font-bold text-slate-900" x-text="format(averageProtein) + ' g'"></p>
                        <p class="text-slate-500">Proteína</p>
                    </div>
                    <div class="rounded-xl bg-white px-2 py-2">
                        <p class="font-bold text-slate-900" x-text="format(averageCarbs) + ' g'"></p>
                        <p class="text-slate-500">Carbohidratos</p>
                    </div>
                    <div class="rounded-xl bg-white px-2 py-2">
                        <p class="font-bold text-slate-900" x-text="format(averageFat) + ' g'"></p>
                        <p class="text-slate-500">Grasa</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-brand-800/80">
                    <span x-text="items.length"></span> alimento(s) en <span x-text="daysCount"></span> día(s).
                </p>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Notas internas</h2>
            <p class="mt-0.5 text-sm text-slate-500">Solo para el consultorio; no se muestran en el PDF.</p>
            <div class="mt-5">
                <label for="notes" class="field-label">Notas del nutriólogo</label>
                <textarea id="notes" name="notes" rows="4" maxlength="5000" class="field-input @error('notes') !border-rose-400 @enderror"
                          placeholder="Ajustes acordados en consulta, pendientes para la siguiente cita…">{{ old('notes', $plan->notes) }}</textarea>
                @error('notes') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </section>
    </div>
</div>
