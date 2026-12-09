@extends('admin.layout')

@section('title', $room->exists ? 'Editar sala' : 'Crear sala')

@section('content')
    <form method="POST"
        action="{{ $room->exists ? route('admin.buildings.floors.rooms.update', [$building, $floor, $room]) : route('admin.buildings.floors.rooms.store', [$building, $floor]) }}"
        class="grid max-w-3xl gap-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($room->exists)
            @method('PUT')
        @endif

        <p class="text-sm text-slate-600">
            {{ $building->name }} · {{ $floor->name ?: 'Piso '.$floor->number }}
        </p>
        <div class="grid gap-1">
            <label for="name" class="text-sm font-medium">Nombre *</label>
            <input id="name" name="name" value="{{ old('name', $room->name) }}" required
                class="rounded-md border border-slate-300 px-3 py-2">
            @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-1">
            <label for="place_type_id" class="text-sm font-medium">Tipo de lugar *</label>
            <select id="place_type_id" name="place_type_id" required
                class="rounded-md border border-slate-300 px-3 py-2">
                <option value="">Selecciona un tipo</option>
                @foreach ($placeTypes as $placeType)
                    <option value="{{ $placeType->id }}"
                        @selected((string) old('place_type_id', $room->place_type_id) === (string) $placeType->id)>
                        {{ $placeType->name }}
                    </option>
                @endforeach
            </select>
            @error('place_type_id') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-1">
            <label for="description" class="text-sm font-medium">Descripción</label>
            <textarea id="description" name="description" rows="3"
                class="rounded-md border border-slate-300 px-3 py-2">{{ old('description', $room->description) }}</textarea>
            @error('description') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-1">
            <label for="textual_location" class="text-sm font-medium">Ubicación textual</label>
            <input id="textual_location" name="textual_location"
                value="{{ old('textual_location', $room->textual_location) }}"
                class="rounded-md border border-slate-300 px-3 py-2">
            @error('textual_location') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-1">
                <label for="plan_x" class="text-sm font-medium">Posición X (%)</label>
                <input id="plan_x" name="plan_x" type="number" min="0" max="100" step="0.01"
                    value="{{ old('plan_x', $room->plan_x) }}"
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('plan_x') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1">
                <label for="plan_y" class="text-sm font-medium">Posición Y (%)</label>
                <input id="plan_y" name="plan_y" type="number" min="0" max="100" step="0.01"
                    value="{{ old('plan_y', $room->plan_y) }}"
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('plan_y') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <p class="text-xs leading-relaxed text-slate-500 sm:col-span-2">
                Opcionales: ubican el marcador de esta sala en el plano interior del piso.
                X mide desde la izquierda (0–100 %) y Y desde arriba (0–100 %).
                Déjalas vacías si no hay plano; también puedes ubicar la sala haciendo clic en el editor del plano.
            </p>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                Guardar sala
            </button>
            <a href="{{ route('admin.buildings.floors.rooms.index', [$building, $floor]) }}"
                class="rounded-md border border-slate-300 px-4 py-2">Cancelar</a>
        </div>
    </form>
@endsection
