@extends('admin.layout')

@section('title', 'Pisos de '.$building->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Edificio: {{ $building->name }}</p>
        <a href="{{ route('admin.buildings.floors.create', $building) }}"
            class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
            Crear piso
        </a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Piso</th>
                    <th class="px-4 py-3">Salas</th>
                    <th class="px-4 py-3">Plano</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($floors as $floor)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $floor->name ?: 'Piso '.$floor->number }}</td>
                        <td class="px-4 py-3">{{ $floor->rooms_count }}</td>
                        <td class="px-4 py-3">{{ $floor->plan_path ? 'Cargado' : 'Sin plano' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-3">
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.rooms.index', [$building, $floor]) }}">Salas</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.photos.index', [$building, $floor]) }}">Fotos</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.plan.edit', [$building, $floor]) }}">Plano y salas</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.edit', [$building, $floor]) }}">Editar</a>
                                <form method="POST"
                                    action="{{ route('admin.buildings.floors.destroy', [$building, $floor]) }}"
                                    onsubmit="return confirm('¿Eliminar este piso?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-700 hover:underline" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8 text-center text-slate-500" colspan="4">Todavía no hay pisos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $floors->links() }}
@endsection
