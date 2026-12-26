@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="flex flex-col items-center justify-between gap-3 border-t border-stone-100 px-4 py-4 sm:flex-row" role="navigation" aria-label="Paginación">
        <p class="text-xs text-slate-500">
            Mostrando <span class="font-semibold text-slate-700">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $paginator->lastItem() }}</span> de <span class="font-semibold text-slate-700">{{ $paginator->total() }}</span>
        </p>
        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="btn-secondary btn-sm pointer-events-none opacity-50">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-secondary btn-sm" rel="prev">Anterior</a>
            @endif

            <span class="px-2.5 text-xs font-semibold text-slate-600">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-secondary btn-sm" rel="next">Siguiente</a>
            @else
                <span class="btn-secondary btn-sm pointer-events-none opacity-50">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
