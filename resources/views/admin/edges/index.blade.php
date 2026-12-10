@extends('admin.layout')

@section('title', 'Tramos del grafo exterior')

@push('scripts')
    @vite(['resources/js/admin/edges.js'])
@endpush

@section('content')
    <p class="text-sm text-slate-600">
        Activa o bloquea conexiones peatonales. Cada cambio invalida el grafo para que el próximo cálculo de ruta use el estado actualizado.
    </p>

    <section class="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
        <div class="grid content-start gap-3">
            <h2 class="font-semibold">Mapa del campus</h2>
            <div id="mapa-tramos" data-grafo-tramos='@json($mapData)'
                class="h-[32rem] overflow-hidden rounded-lg border border-slate-200 bg-slate-100"></div>
            <div class="flex flex-wrap gap-4 text-sm text-slate-600" aria-label="Leyenda del mapa">
                <span class="inline-flex items-center gap-2">
                    <span class="h-1 w-6 rounded bg-emerald-600"></span>Activo
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="h-1 w-6 rounded bg-red-600"></span>Inactivo
                </span>
            </div>
        </div>

        <div class="grid content-start gap-3">
            <h2 class="font-semibold">Estado de los tramos</h2>
            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Tramo</th>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($edges as $edge)
                            @php
                                $nodeA = $nodesById->get($edge->node_a_id);
                                $nodeB = $nodesById->get($edge->node_b_id);
                            @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="block font-medium">
                                        {{ $nodeA?->code ?? 'Nodo '.$edge->node_a_id }}
                                        —
                                        {{ $nodeB?->code ?? 'Nodo '.$edge->node_b_id }}
                                    </span>
                                    <span class="block text-xs text-slate-500">
                                        {{ $nodeA?->name ?? 'Nodo '.$edge->node_a_id }}
                                        →
                                        {{ $nodeB?->name ?? 'Nodo '.$edge->node_b_id }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 capitalize">{{ $edge->type }}</td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.edges.update', $edge) }}"
                                        class="flex items-center gap-3">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $edge->is_active ? 0 : 1 }}">
                                        <button type="submit" role="switch"
                                            aria-checked="{{ $edge->is_active ? 'true' : 'false' }}"
                                            aria-label="{{ $edge->is_active ? 'Desactivar' : 'Activar' }} tramo {{ $edge->id }}"
                                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 {{ $edge->is_active ? 'bg-emerald-600' : 'bg-slate-400' }}">
                                            <span aria-hidden="true"
                                                class="pointer-events-none inline-block h-5 w-5 translate-y-0.5 rounded-full bg-white shadow transition-transform {{ $edge->is_active ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                                        </button>
                                        <span class="{{ $edge->is_active ? 'text-emerald-700' : 'text-slate-600' }}">
                                            {{ $edge->is_active ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-4 py-8 text-center text-slate-500" colspan="3">
                                    No hay tramos cargados en el grafo.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
