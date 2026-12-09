@extends('admin.layout')

@section('title', 'Salas del piso')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">
            {{ $building->name }} · {{ $floor->name ?: 'Piso '.$floor->number }}
        </p>
        <a href="{{ route('admin.buildings.floors.rooms.create', [$building, $floor]) }}"
            class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
            Crear sala
        </a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Sala</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Ubicación</th>
                    <th class="px-4 py-3">Plano (x, y)</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rooms as $room)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $room->name }}</td>
                        <td class="px-4 py-3">{{ $room->placeType->name }}</td>
                        <td class="px-4 py-3">{{ $room->textual_location ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $room->plan_x ?? '—' }}, {{ $room->plan_y ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-3">
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.rooms.edit', [$building, $floor, $room]) }}">Editar</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.rooms.schedules.index', [$building, $floor, $room]) }}">Horarios</a>
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route('admin.buildings.floors.rooms.photos.index', [$building, $floor, $room]) }}">Fotos</a>
                                <form method="POST"
                                    action="{{ route('admin.buildings.floors.rooms.destroy', [$building, $floor, $room]) }}"
                                    onsubmit="return confirm('¿Eliminar esta sala?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-700 hover:underline" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8 text-center text-slate-500" colspan="5">Todavía no hay salas en este piso.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rooms->links() }}
@endsection
