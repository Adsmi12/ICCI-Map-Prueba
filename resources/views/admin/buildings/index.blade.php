@extends('admin.layout')

@section('title', 'Edificios')

@section('content')
    <div class="flex justify-end">
        <a href="{{ route('admin.buildings.create') }}"
            class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
            Crear edificio
        </a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Edificio</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Entrada</th>
                    <th class="px-4 py-3">Pisos / salas</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($buildings as $building)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ $building->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $building->code }} · {{ $building->slug }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $building->placeType->name }}</td>
                        <td class="px-4 py-3">{{ $building->entranceNode->name }}</td>
                        <td class="px-4 py-3">{{ $building->floors_count }} / {{ $building->rooms_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-3">
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.index', $building) }}">Pisos y salas</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.schedules.index', $building) }}">Horarios</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.photos.index', $building) }}">Fotos</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.edit', $building) }}">Editar</a>
                                <form method="POST" action="{{ route('admin.buildings.destroy', $building) }}"
                                    onsubmit="return confirm('¿Eliminar este edificio?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-700 hover:underline" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8 text-center text-slate-500" colspan="5">Todavía no hay edificios.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $buildings->links() }}
@endsection
