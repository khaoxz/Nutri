<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#158244">
    <title>@yield('title', 'Acceso') · {{ $clinic['name'] }}</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-white">
    <div class="flex min-h-screen">
        <aside class="relative isolate hidden w-[46%] flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-800 via-brand-700 to-brand-950 p-10 text-white lg:flex xl:p-14">
            <div class="pointer-events-none absolute -top-24 -right-24 -z-10 size-96 rounded-full bg-brand-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-20 -z-10 size-96 rounded-full bg-emerald-300/10 blur-3xl"></div>

            <div class="flex items-center gap-3">
                @if ($clinic['logo_url'])
                    <img src="{{ $clinic['logo_url'] }}" alt="{{ $clinic['name'] }}" class="size-12 rounded-2xl object-cover ring-2 ring-white/30">
                @else
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur">
                        <x-icon name="leaf" class="size-7" />
                    </span>
                @endif
                <div>
                    <p class="text-lg font-bold tracking-tight">{{ $clinic['name'] }}</p>
                    <p class="text-sm text-brand-100">{{ $clinic['tagline'] }}</p>
                </div>
            </div>

            <div class="max-w-lg">
                <p class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-brand-50 ring-1 ring-white/20">
                    <x-icon name="sparkles" class="size-4" />
                    Gestión clínica para tu consultorio
                </p>
                <h2 class="text-3xl leading-tight font-bold tracking-tight xl:text-4xl">
                    Nutrición que acompaña,<br>no que castiga.
                </h2>
                <p class="mt-4 text-base leading-relaxed text-brand-50/90">
                    Organiza pacientes, construye planes alimentarios y compártelos por WhatsApp con un PDF profesional, todo en un solo lugar.
                </p>

                <ul class="mt-8 space-y-3.5 text-sm text-brand-50">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-white/15"><x-icon name="check" class="size-3.5" /></span>
                        Ficha clínica e historial antropométrico con evolución de peso e IMC.
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-white/15"><x-icon name="check" class="size-3.5" /></span>
                        Constructor de dietas por día y comida con cálculo de macronutrientes.
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-white/15"><x-icon name="check" class="size-3.5" /></span>
                        PDF con logo del consultorio y envío por WhatsApp en modo rápido o automatizado.
                    </li>
                </ul>
            </div>

            <div class="space-y-1 text-xs text-brand-100/80">
                <p class="font-semibold text-brand-50">{{ $clinic['name'] }} · {{ $clinic['nutritionist_name'] }}</p>
                <p>{{ $clinic['address'] }} · {{ $clinic['phone'] }}</p>
            </div>
        </aside>

        <main class="flex flex-1 flex-col justify-center px-5 py-10 sm:px-10">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    @if ($clinic['logo_url'])
                        <img src="{{ $clinic['logo_url'] }}" alt="{{ $clinic['name'] }}" class="size-11 rounded-2xl object-cover ring-1 ring-stone-200">
                    @else
                        <span class="flex size-11 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white">
                            <x-icon name="leaf" class="size-6" />
                        </span>
                    @endif
                    <div>
                        <p class="text-base font-bold tracking-tight text-slate-900">{{ $clinic['name'] }}</p>
                        <p class="text-xs text-slate-500">{{ $clinic['tagline'] }}</p>
                    </div>
                </div>

                @include('partials.flash')

                @yield('content')
            </div>

            <p class="mx-auto mt-10 w-full max-w-md text-center text-xs text-slate-400">
                © {{ date('Y') }} {{ $clinic['name'] }} · Acceso privado del consultorio
            </p>
        </main>
    </div>
</body>
</html>
