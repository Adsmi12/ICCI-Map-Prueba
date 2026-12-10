@extends('admin.layout')

@section('title', 'Avisos')

@section('content')
    <div class="flex justify-end">
        <a href="{{ route('admin.notices.create') }}"
            class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
            Crear aviso
        </a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Aviso</th>
                    <th class="px-4 py-3">Objetivo</th>
                    <th class="px-4 py-3">Vigencia</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($notices as $notice)
                    @php
                        $status = ! $notice->is_active
                            ? 'Retirado'
                            : ($notice->starts_at->isFuture()
                                ? 'Programado'
                                : ($notice->ends_at?->isPast() ? 'Vencido' : 'Publicado'));
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ $notice->title }}</span>
                            <span class="block text-xs text-slate-500">
                                {{ $notice->type === 'advertencia' ? 'Advertencia' : 'Informativo' }}
                                @if ($notice->body)
                                    · {{ \Illuminate\Support\Str::limit($notice->body, 90) }}
                                @endif
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($notice->edge)
                                <span class="block font-medium">
                                    Tramo {{ $notice->edge->nodeA?->code ?? $notice->edge->node_a_id }}
                                    — {{ $notice->edge->nodeB?->code ?? $notice->edge->node_b_id }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    {{ $notice->edge->nodeA?->name ?? 'Nodo '.$notice->edge->node_a_id }}
                                    → {{ $notice->edge->nodeB?->name ?? 'Nodo '.$notice->edge->node_b_id }}
                                </span>
                            @else
                                {{ $notice->building?->name ?? 'Edificio no disponible' }}
                            @endif
                            @if ($notice->disables_target)
                                <span class="mt-1 block text-xs text-red-700">Tramo desactivado al publicar</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="block">Desde {{ $notice->starts_at->format('d/m/Y H:i') }}</span>
                            <span class="text-xs text-slate-500">
                                Hasta {{ $notice->ends_at?->format('d/m/Y H:i') ?? 'sin fecha de término' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="{{ $notice->is_active && $status === 'Publicado' ? 'text-emerald-700' : 'text-slate-600' }}">
                                {{ $status }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-3">
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.notices.edit', $notice) }}">Editar</a>
                                @if ($notice->is_active)
                                    <form method="POST" action="{{ route('admin.notices.retire', $notice) }}"
                                        onsubmit="return confirm('¿Retirar este aviso ahora?')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="text-amber-700 hover:underline" type="submit">Retirar</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}"
                                    onsubmit="return confirm('¿Eliminar este aviso?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-700 hover:underline" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-4 py-8 text-center text-slate-500" colspan="5">
                            No hay avisos publicados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $notices->links() }}
@endsection
