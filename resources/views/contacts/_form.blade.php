<div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
    <section class="card p-5 sm:p-6 xl:col-span-2">
        <h2 class="text-base font-bold text-slate-900">Datos del contacto</h2>
        <p class="mt-0.5 text-sm text-slate-500">Captura la información para dar seguimiento oportuno.</p>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="full_name" class="field-label">Nombre completo <span class="text-rose-500">*</span></label>
                <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $contact->full_name) }}" required maxlength="255" class="field-input @error('full_name') !border-rose-400 @enderror" placeholder="Ej. Laura Jiménez Ríos">
                @error('full_name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="field-label">Teléfono / WhatsApp <span class="text-rose-500">*</span></label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $contact->phone) }}" required class="field-input @error('phone') !border-rose-400 @enderror" placeholder="+52 55 1234 5678">
                <p class="mt-1.5 text-xs text-slate-500">Formato E.164; si escribes 10 dígitos se agrega +52.</p>
                @error('phone') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="field-label">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email', $contact->email) }}" class="field-input @error('email') !border-rose-400 @enderror" placeholder="contacto@correo.mx">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kind" class="field-label">Tipo de contacto <span class="text-rose-500">*</span></label>
                <select id="kind" name="kind" required class="field-input @error('kind') !border-rose-400 @enderror">
                    @foreach (\App\Models\Contact::KINDS as $key => $label)
                        <option value="{{ $key }}" @selected(old('kind', $contact->kind) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('kind') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="status" class="field-label">Estado <span class="text-rose-500">*</span></label>
                <select id="status" name="status" required class="field-input @error('status') !border-rose-400 @enderror">
                    @foreach (\App\Models\Contact::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $contact->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="source" class="field-label">¿Cómo nos conoció? (origen)</label>
                <input id="source" name="source" type="text" value="{{ old('source', $contact->source) }}" maxlength="120" class="field-input @error('source') !border-rose-400 @enderror" placeholder="Instagram, recomendación, volante…">
                @error('source') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="next_follow_up_at" class="field-label">Próximo seguimiento</label>
                <input id="next_follow_up_at" name="next_follow_up_at" type="date" value="{{ old('next_follow_up_at', $contact->next_follow_up_at?->format('Y-m-d')) }}" class="field-input @error('next_follow_up_at') !border-rose-400 @enderror">
                @error('next_follow_up_at') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="notes" class="field-label">Notas</label>
                <textarea id="notes" name="notes" rows="5" class="field-input @error('notes') !border-rose-400 @enderror" placeholder="Motivo de consulta, intereses, acuerdos de la llamada…">{{ old('notes', $contact->notes) }}</textarea>
                @error('notes') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <div class="space-y-5">
        @if ($contact->exists && $contact->patient)
            <section class="card p-5">
                <h3 class="text-sm font-bold text-slate-900">Paciente vinculado</h3>
                <p class="mt-1 text-sm text-slate-600">Este contacto ya fue convertido en paciente.</p>
                <a href="{{ route('patients.show', $contact->patient) }}" class="btn-secondary btn-sm mt-3">
                    <x-icon name="users" class="size-4" />
                    Ver ficha de {{ $contact->patient->full_name }}
                </a>
            </section>
        @endif

        <section class="rounded-2xl border border-brand-100 bg-brand-50/70 p-5 text-sm text-brand-900">
            <p class="flex items-center gap-2 font-bold"><x-icon name="sparkles" class="size-4" /> Buenas prácticas</p>
            <ul class="mt-2 list-disc space-y-1.5 pl-5 text-xs leading-relaxed text-brand-900/85">
                <li>Agenda un próximo seguimiento a todo prospecto o referido.</li>
                <li>Usa el estado <span class="font-semibold">En seguimiento</span> después del primer contacto.</li>
                <li>Cuando asista a consulta, conviértelo en paciente para abrir su ficha clínica.</li>
            </ul>
        </section>
    </div>
</div>
