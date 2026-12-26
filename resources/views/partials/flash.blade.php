@if (session('success'))
    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3.5 text-sm text-brand-900" role="status" x-data="{ show: true }" x-show="show">
        <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white">
            <x-icon name="check" class="size-4" />
        </span>
        <p class="flex-1 font-medium">{{ session('success') }}</p>
        <button type="button" @click="show = false" class="rounded-lg p-1 text-brand-700 hover:bg-brand-100" aria-label="Cerrar aviso">
            <x-icon name="x" class="size-4" />
        </button>
    </div>
@endif

@if (session('whatsapp_url'))
    <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-900 sm:flex-row sm:items-center sm:justify-between" role="status">
        <div class="flex items-start gap-3">
            <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                <x-icon name="chat" class="size-4" />
            </span>
            <p class="font-medium">Tu enlace de WhatsApp está listo. Ábrelo para enviar el mensaje con el PDF a tu paciente.</p>
        </div>
        <a href="{{ session('whatsapp_url') }}" target="_blank" rel="noopener" class="btn-primary btn-sm shrink-0 bg-emerald-600 hover:bg-emerald-700">
            <x-icon name="send" class="size-4" />
            Abrir WhatsApp
        </a>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-800" role="alert" x-data="{ show: true }" x-show="show">
        <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-rose-600 text-white">
            <x-icon name="alert" class="size-4" />
        </span>
        <p class="flex-1 font-medium">{{ session('error') }}</p>
        <button type="button" @click="show = false" class="rounded-lg p-1 text-rose-600 hover:bg-rose-100" aria-label="Cerrar aviso">
            <x-icon name="x" class="size-4" />
        </button>
    </div>
@endif
