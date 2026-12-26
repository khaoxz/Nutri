@php
    $isEdit = $patient->exists;
@endphp

<div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
    <div class="space-y-5 xl:col-span-2">
        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Datos personales</h2>
            <p class="mt-0.5 text-sm text-slate-500">Información básica para identificar y contactar al paciente.</p>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="full_name" class="field-label">Nombre completo <span class="text-rose-500">*</span></label>
                    <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $patient->full_name) }}" required maxlength="255" class="field-input @error('full_name') !border-rose-400 @enderror" placeholder="Ej. María Fernanda López Hernández">
                    @error('full_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="birth_date" class="field-label">Fecha de nacimiento</label>
                    <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', $patient->birth_date?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" class="field-input @error('birth_date') !border-rose-400 @enderror">
                    @error('birth_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sex" class="field-label">Sexo</label>
                    <select id="sex" name="sex" class="field-input @error('sex') !border-rose-400 @enderror">
                        <option value="">Sin especificar</option>
                        @foreach (\App\Models\Patient::SEXES as $key => $label)
                            <option value="{{ $key }}" @selected(old('sex', $patient->sex) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('sex') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="field-label">WhatsApp / teléfono <span class="text-rose-500">*</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $patient->phone) }}" required class="field-input @error('phone') !border-rose-400 @enderror" placeholder="+52 55 1234 5678">
                    <p class="mt-1.5 text-xs text-slate-500">Formato internacional; si escribes 10 dígitos se agrega +52 automáticamente.</p>
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="field-label">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $patient->email) }}" class="field-input @error('email') !border-rose-400 @enderror" placeholder="paciente@correo.mx">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Notas clínicas</h2>
            <p class="mt-0.5 text-sm text-slate-500">Alergias, padecimientos y observaciones relevantes para el plan alimentario.</p>

            <div class="mt-5 grid grid-cols-1 gap-4">
                <div>
                    <label for="allergies" class="field-label">Alergias e intolerancias</label>
                    <textarea id="allergies" name="allergies" rows="3" class="field-input @error('allergies') !border-rose-400 @enderror" placeholder="Ej. Alergia a la proteína de la leche, intolerancia a la lactosa…">{{ old('allergies', $patient->allergies) }}</textarea>
                    @error('allergies') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="medical_notes" class="field-label">Notas médicas y antecedentes</label>
                    <textarea id="medical_notes" name="medical_notes" rows="4" class="field-input @error('medical_notes') !border-rose-400 @enderror" placeholder="Diagnósticos, medicamentos, cirugías, hábitos…">{{ old('medical_notes', $patient->medical_notes) }}</textarea>
                    @error('medical_notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Antropometría y objetivo</h2>
            <p class="mt-0.5 text-sm text-slate-500">La estatura se usa para calcular el IMC de cada medición.</p>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-1">
                <div>
                    <label for="height_cm" class="field-label">Estatura (cm)</label>
                    <input id="height_cm" name="height_cm" type="number" step="0.1" min="80" max="250" value="{{ old('height_cm', $patient->height_cm) }}" class="field-input @error('height_cm') !border-rose-400 @enderror" placeholder="165.0">
                    @error('height_cm') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="target_weight_kg" class="field-label">Peso objetivo (kg)</label>
                    <input id="target_weight_kg" name="target_weight_kg" type="number" step="0.1" min="25" max="350" value="{{ old('target_weight_kg', $patient->target_weight_kg) }}" class="field-input @error('target_weight_kg') !border-rose-400 @enderror" placeholder="62.0">
                    @error('target_weight_kg') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="objective" class="field-label">Objetivo <span class="text-rose-500">*</span></label>
                    <select id="objective" name="objective" required class="field-input @error('objective') !border-rose-400 @enderror">
                        @foreach (\App\Models\Patient::OBJECTIVES as $key => $label)
                            <option value="{{ $key }}" @selected(old('objective', $patient->objective) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('objective') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="activity_level" class="field-label">Nivel de actividad <span class="text-rose-500">*</span></label>
                    <select id="activity_level" name="activity_level" required class="field-input @error('activity_level') !border-rose-400 @enderror">
                        @foreach (\App\Models\Patient::ACTIVITY_LEVELS as $key => $label)
                            <option value="{{ $key }}" @selected(old('activity_level', $patient->activity_level) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('activity_level') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 xl:col-span-1">
                    <label for="status" class="field-label">Estado <span class="text-rose-500">*</span></label>
                    <select id="status" name="status" required class="field-input @error('status') !border-rose-400 @enderror">
                        @foreach (\App\Models\Patient::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $patient->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Contacto de emergencia</h2>
            <p class="mt-0.5 text-sm text-slate-500">Persona a quien avisar en caso necesario.</p>

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-1">
                <div>
                    <label for="emergency_contact_name" class="field-label">Nombre</label>
                    <input id="emergency_contact_name" name="emergency_contact_name" type="text" value="{{ old('emergency_contact_name', $patient->emergency_contact_name) }}" class="field-input @error('emergency_contact_name') !border-rose-400 @enderror" placeholder="Ej. Jorge López (esposo)">
                    @error('emergency_contact_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="emergency_contact_phone" class="field-label">Teléfono</label>
                    <input id="emergency_contact_phone" name="emergency_contact_phone" type="tel" value="{{ old('emergency_contact_phone', $patient->emergency_contact_phone) }}" class="field-input @error('emergency_contact_phone') !border-rose-400 @enderror" placeholder="+52 55 9876 5432">
                    @error('emergency_contact_phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>
    </div>
</div>
