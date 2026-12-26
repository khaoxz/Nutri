@extends('layouts.app')

@section('title', 'Configuración')
@section('subtitle', 'Datos del consultorio, PDF y WhatsApp')

@section('content')
    @include('settings._tabs')

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-5" novalidate>
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800" role="alert">
                <p class="flex items-center gap-2 font-bold"><x-icon name="alert" class="size-5" /> Revisa la configuración</p>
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
                    <h2 class="text-base font-bold text-slate-900">Identidad del consultorio</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Estos datos aparecen en el panel, en los correos y en el encabezado del PDF.</p>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="clinic_name" class="field-label">Nombre del consultorio <span class="text-rose-500">*</span></label>
                            <input id="clinic_name" name="clinic_name" type="text" value="{{ old('clinic_name', $values['clinic_name']) }}" required maxlength="120" class="field-input @error('clinic_name') !border-rose-400 @enderror">
                            @error('clinic_name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="clinic_tagline" class="field-label">Eslogan o especialidad</label>
                            <input id="clinic_tagline" name="clinic_tagline" type="text" value="{{ old('clinic_tagline', $values['clinic_tagline']) }}" maxlength="120" class="field-input @error('clinic_tagline') !border-rose-400 @enderror">
                            @error('clinic_tagline') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="clinic_phone" class="field-label">Teléfono <span class="text-rose-500">*</span></label>
                            <input id="clinic_phone" name="clinic_phone" type="text" value="{{ old('clinic_phone', $values['clinic_phone']) }}" required maxlength="40" class="field-input @error('clinic_phone') !border-rose-400 @enderror">
                            @error('clinic_phone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="clinic_email" class="field-label">Correo de contacto</label>
                            <input id="clinic_email" name="clinic_email" type="email" value="{{ old('clinic_email', $values['clinic_email']) }}" maxlength="255" class="field-input @error('clinic_email') !border-rose-400 @enderror">
                            @error('clinic_email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="clinic_address" class="field-label">Dirección</label>
                            <input id="clinic_address" name="clinic_address" type="text" value="{{ old('clinic_address', $values['clinic_address']) }}" maxlength="200" class="field-input @error('clinic_address') !border-rose-400 @enderror">
                            @error('clinic_address') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="nutritionist_name" class="field-label">Nutriólogo responsable</label>
                            <input id="nutritionist_name" name="nutritionist_name" type="text" value="{{ old('nutritionist_name', $values['nutritionist_name']) }}" maxlength="120" class="field-input @error('nutritionist_name') !border-rose-400 @enderror">
                            @error('nutritionist_name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="nutritionist_license" class="field-label">Cédula profesional</label>
                            <input id="nutritionist_license" name="nutritionist_license" type="text" value="{{ old('nutritionist_license', $values['nutritionist_license']) }}" maxlength="120" class="field-input @error('nutritionist_license') !border-rose-400 @enderror" placeholder="Céd. Prof. 12345678">
                            @error('nutritionist_license') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-5 border-t border-stone-100 pt-5">
                        <label for="logo" class="field-label">Logo del consultorio</label>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-stone-300 bg-stone-50">
                                @if ($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="Logo actual" class="size-full object-contain p-1.5">
                                @else
                                    <span class="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white">
                                        <x-icon name="leaf" class="size-7" />
                                    </span>
                                @endif
                            </div>
                            <div class="flex-1 space-y-2">
                                <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full cursor-pointer rounded-xl border border-stone-300 bg-white text-sm text-slate-600 file:mr-3 file:cursor-pointer file:border-0 file:bg-stone-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-stone-200">
                                <p class="text-xs text-slate-500">PNG, JPG o WebP, máximo 2 MB. Se incrusta en el PDF del plan. Si no hay logo, el PDF usa un monograma con las iniciales.</p>
                                @if ($logoUrl)
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rose-700">
                                        <input type="checkbox" name="remove_logo" value="1" class="size-4 rounded border-stone-300 text-rose-600 focus:ring-rose-500/30" @checked(old('remove_logo'))>
                                        Quitar el logo actual
                                    </label>
                                @endif
                                @error('logo') <p class="field-error">{{ $message }}</p> @enderror
                                @error('remove_logo') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900">Indicaciones y vigencia</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Controla cuánto duran los enlaces firmados y el aviso legal del PDF.</p>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="plan_validity_days" class="field-label">Vigencia predeterminada del plan (días) <span class="text-rose-500">*</span></label>
                            <input id="plan_validity_days" name="plan_validity_days" type="number" min="1" max="365" value="{{ old('plan_validity_days', $values['plan_validity_days']) }}" required class="field-input @error('plan_validity_days') !border-rose-400 @enderror">
                            <p class="mt-1.5 text-xs text-slate-500">Se usa para prellenar la fecha de fin al crear un plan nuevo.</p>
                            @error('plan_validity_days') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pdf_link_days" class="field-label">Vigencia del enlace público al PDF (días) <span class="text-rose-500">*</span></label>
                            <input id="pdf_link_days" name="pdf_link_days" type="number" min="1" max="90" value="{{ old('pdf_link_days', $values['pdf_link_days']) }}" required class="field-input @error('pdf_link_days') !border-rose-400 @enderror">
                            <p class="mt-1.5 text-xs text-slate-500">El enlace firmado que recibe el paciente por WhatsApp caduca después de este tiempo.</p>
                            @error('pdf_link_days') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="disclaimer" class="field-label">Aviso médico y de emergencia del PDF <span class="text-rose-500">*</span></label>
                            <textarea id="disclaimer" name="disclaimer" rows="5" maxlength="2000" required class="field-input @error('disclaimer') !border-rose-400 @enderror">{{ old('disclaimer', $values['disclaimer']) }}</textarea>
                            <p class="mt-1.5 text-xs text-slate-500">Se imprime al final de cada plan. Recomendamos mantener las indicaciones de acudir a urgencias o llamar al 911.</p>
                            @error('disclaimer') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>
            </div>

            <div class="space-y-5">
                <section id="whatsapp" class="card scroll-mt-24 p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900">Envío por WhatsApp</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Elige cómo se comparte el plan con los pacientes.</p>

                    <div class="mt-5 space-y-3">
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition {{ old('whatsapp_mode', $values['whatsapp_mode']) === 'quick' ? 'border-brand-400 bg-brand-50/70 ring-2 ring-brand-500/15' : 'border-stone-200 hover:border-stone-300' }}">
                            <input type="radio" name="whatsapp_mode" value="quick" class="mt-0.5 size-4 border-stone-300 text-brand-600 focus:ring-brand-500/30" @checked(old('whatsapp_mode', $values['whatsapp_mode']) === 'quick')>
                            <span>
                                <span class="flex items-center gap-1.5 text-sm font-bold text-slate-900"><x-icon name="send" class="size-4 text-brand-600" /> Enlace wa.me (modo rápido)</span>
                                <span class="mt-1 block text-xs leading-relaxed text-slate-600">Genera el PDF y un enlace de WhatsApp con el mensaje listo. Tú lo abres y lo envías desde tu teléfono. No requiere credenciales.</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition {{ old('whatsapp_mode', $values['whatsapp_mode']) === 'cloud' ? 'border-brand-400 bg-brand-50/70 ring-2 ring-brand-500/15' : 'border-stone-200 hover:border-stone-300' }}">
                            <input type="radio" name="whatsapp_mode" value="cloud" class="mt-0.5 size-4 border-stone-300 text-brand-600 focus:ring-brand-500/30" @checked(old('whatsapp_mode', $values['whatsapp_mode']) === 'cloud')>
                            <span>
                                <span class="flex items-center gap-1.5 text-sm font-bold text-slate-900"><x-icon name="chat" class="size-4 text-emerald-600" /> WhatsApp Cloud API (automático)</span>
                                <span class="mt-1 block text-xs leading-relaxed text-slate-600">Envía el PDF como documento desde un Job en cola y registra los estados de entrega con el webhook de Meta.</span>
                            </span>
                        </label>
                    </div>

                    <div class="mt-4 rounded-2xl border {{ $cloudConfigured ? 'border-brand-100 bg-brand-50/70 text-brand-900' : 'border-amber-200 bg-amber-50 text-amber-900' }} px-4 py-3 text-xs">
                        @if ($cloudConfigured)
                            <p class="flex items-center gap-1.5 font-bold"><x-icon name="check" class="size-4" /> Cloud API configurada</p>
                            <p class="mt-1 leading-relaxed">Credenciales detectadas en el <span class="font-mono">.env</span>. Recuerda tener activo el worker: <span class="font-mono">php artisan queue:work</span>.</p>
                        @else
                            <p class="flex items-center gap-1.5 font-bold"><x-icon name="alert" class="size-4" /> Cloud API sin credenciales</p>
                            <p class="mt-1 leading-relaxed">Para usar el modo automático agrega en el <span class="font-mono">.env</span>: <span class="font-mono">WHATSAPP_PHONE_NUMBER_ID</span>, <span class="font-mono">WHATSAPP_ACCESS_TOKEN</span> y, si usas plantilla, <span class="font-mono">WHATSAPP_TEMPLATE</span>. Para el webhook: <span class="font-mono">WHATSAPP_WEBHOOK_VERIFY_TOKEN</span> y <span class="font-mono">WHATSAPP_APP_SECRET</span>.</p>
                        @endif
                    </div>

                    @error('whatsapp_mode') <p class="field-error">{{ $message }}</p> @enderror
                </section>

                <section class="rounded-2xl border border-stone-200 bg-white p-5 text-xs leading-relaxed text-slate-600">
                    <p class="flex items-center gap-2 text-sm font-bold text-slate-900"><x-icon name="shield" class="size-4 text-brand-600" /> Buenas prácticas de privacidad</p>
                    <ul class="mt-2 list-disc space-y-1.5 pl-5">
                        <li>Los PDF se guardan en el disco privado (<span class="font-mono">{{ config('nutricion.pdf.disk', 'local') }}</span>) y solo se comparten con enlaces firmados temporales.</li>
                        <li>El webhook de WhatsApp valida la firma <span class="font-mono">X-Hub-Signature-256</span> antes de actualizar estados.</li>
                        <li>Revisa con tu paciente que el número de WhatsApp sea correcto antes de enviar datos clínicos.</li>
                    </ul>
                </section>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('dashboard') }}" class="btn-secondary">Cancelar</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="size-4" />
                Guardar configuración
            </button>
        </div>
    </form>
@endsection
