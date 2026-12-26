@extends('layouts.app')

@section('title', 'Contactos')
@section('subtitle', 'Directorio de prospectos, referidos y contactos de emergencia')

@section('content')
    @php
        $user = auth()->user();
        $statusClasses = [
            'lead' => 'bg-sky-100 text-sky-700',
            'following_up' => 'bg-amber-100 text-amber-800',
            'patient' => 'bg-brand-100 text-brand-800',
            'inactive' => 'bg-stone-100 text-stone-600',
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('contacts.index') }}" class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === '' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                Todos ({{ $statusCounts->sum() }})
            </a>
            @foreach (\App\Models\Contact::STATUSES as $key => $label)
                <a href="{{ route('contacts.index', array_filter(['status' => $key, 'q' => $filters['q'], 'kind' => $filters['kind']])) }}"
                   class="rounded-full px-3 py-1.5 font-semibold transition {{ $filters['status'] === $key ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-stone-200 hover:bg-stone-50' }}">
                    {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>
        <a href="{{ route('contacts.create') }}" class="btn-primary w-fit">
            <x-icon name="plus" class="size-4" />
            Nuevo contacto
        </a>
    </div>

    @if ($pendingFollowUps > 0)
        <div class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <x-icon name="clock" class="size-5 text-amber-600" />
            <span><span class="font-semibold">{{ $pendingFollowUps }} contacto(s)</span> requieren seguimiento en los próximos 7 días o ya están vencidos.</span>
        </div>
    @endif

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('contacts.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="flex-1">
                <label for="q" class="field-label">Buscar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="size-4.5" />
                    </span>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nombre, teléfono o correo" class="field-input pl-10">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:w-auto">
                <div>
                    <label for="kind" class="field-label">Tipo</label>
                    <select id="kind" name="kind" class="field-input sm:min-w-52">
                        <option value="">Todos los tipos</option>
                        @foreach (\App\Models\Contact::KINDS as $key => $label)
                            <option value="{{ $key }}" @selected($filters['kind'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="field-label">Estado</label>
                    <select id="status" name="status" class="field-input sm:min-w-44">
                        <option value="">Todos</option>
                        @foreach (\App\Models\Contact::STATUSES as $key => $label)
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
                @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['kind'] !== '')
                    <a href="{{ route('contacts.index') }}" class="btn-secondary">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/70">
                    <tr>
                        <th class="table-th">Contacto</th>
                        <th class="table-th">Teléfono</th>
                        <th class="table-th">Tipo / Estado</th>
                        <th class="table-th">Próximo seguimiento</th>
                        <th class="table-th">Notas</th>
                        <th class="table-th text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($contacts as $contact)
                        @php $overdue = $contact->isFollowUpOverdue(); @endphp
                        <tr class="align-top hover:bg-stone-50/60">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-xs font-bold text-slate-700">
                                        {{ \Illuminate\Support\Str::of($contact->full_name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $contact->full_name }}</p>
                                        @if ($contact->email)
                                            <p class="truncate text-xs text-slate-500">{{ $contact->email }}</p>
                                        @endif
                                        @if ($contact->patient)
                                            <a href="{{ route('patients.show', $contact->patient) }}" class="mt-0.5 inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:text-brand-800">
                                                <x-icon name="users" class="size-3.5" /> Ver ficha de paciente
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $contact->phone) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-medium text-slate-700 hover:text-brand-700" title="Abrir WhatsApp">
                                    <x-icon name="chat" class="size-4 text-brand-600" />
                                    {{ \App\Support\Phone::pretty($contact->phone) }}
                                </a>
                            </td>
                            <td class="table-td">
                                <span class="badge bg-stone-100 text-stone-700">{{ $contact->kind_label }}</span>
                                <span class="badge mt-1 block w-fit {{ $statusClasses[$contact->status] ?? 'bg-stone-100 text-stone-600' }}">{{ $contact->status_label }}</span>
                            </td>
                            <td class="table-td whitespace-nowrap">
                                @if ($contact->next_follow_up_at)
                                    <span class="font-medium {{ $overdue ? 'text-rose-600' : 'text-slate-700' }}">
                                        {{ $contact->next_follow_up_at->copy()->locale('es')->translatedFormat('d M Y') }}
                                    </span>
                                    <span class="block text-xs {{ $overdue ? 'font-semibold text-rose-600' : 'text-slate-500' }}">
                                        {{ $overdue ? 'Vencido' : $contact->next_follow_up_at->copy()->locale('es')->diffForHumans() }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Sin agendar</span>
                                @endif
                            </td>
                            <td class="table-td max-w-56 text-xs text-slate-600">
                                <p class="line-clamp-2">{{ $contact->notes ?: '—' }}</p>
                                @if ($contact->source)
                                    <p class="mt-1 text-[11px] text-slate-400">Origen: {{ $contact->source }}</p>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($user->can('convert', $contact))
                                        <form method="POST" action="{{ route('contacts.convert', $contact) }}" onsubmit="return confirm('¿Convertir a {{ addslashes($contact->full_name) }} en paciente? Se creará su ficha clínica.');">
                                            @csrf
                                            <button type="submit" class="btn-ghost btn-sm text-brand-700 hover:bg-brand-50 hover:text-brand-800" title="Convertir en paciente">
                                                <x-icon name="user-plus" class="size-4" />
                                                <span class="hidden 2xl:inline">Convertir</span>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('contacts.edit', $contact) }}" class="btn-ghost btn-sm" title="Editar contacto">
                                        <x-icon name="edit" class="size-4" />
                                    </a>
                                    @if ($user->can('delete', $contact))
                                        <form method="POST" action="{{ route('contacts.destroy', $contact) }}" onsubmit="return confirm('¿Eliminar a {{ addslashes($contact->full_name) }} del directorio?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Eliminar contacto" aria-label="Eliminar contacto">
                                                <x-icon name="trash" class="size-4" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-500">
                                    <x-icon name="contact-book" class="size-6" />
                                </span>
                                <p class="mt-3 text-sm font-semibold text-slate-800">No hay contactos que coincidan</p>
                                <p class="mt-1 text-xs text-slate-500">Registra prospectos y referidos para darles seguimiento y convertirlos en pacientes.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$contacts" />
    </div>
@endsection
