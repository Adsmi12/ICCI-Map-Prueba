@extends('admin.layout')

@section('title', $floor->exists ? 'Editar piso' : 'Crear piso')

@section('content')
    <form method="POST"
        action="{{ $floor->exists ? route('admin.buildings.floors.update', [$building, $floor]) : route('admin.buildings.floors.store', $building) }}"
        class="grid max-w-2xl gap-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($floor->exists)
            @method('PUT')
        @endif

        <p class="text-sm text-slate-600">Edificio: {{ $building->name }}</p>
        <div class="grid gap-1">
            <label for="number" class="text-sm font-medium">Número de piso *</label>
            <input id="number" name="number" type="number" required
                value="{{ old('number', $floor->number) }}"
                class="rounded-md border border-slate-300 px-3 py-2">
            @error('number') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-1">
            <label for="name" class="text-sm font-medium">Nombre</label>
            <input id="name" name="name" value="{{ old('name', $floor->name) }}"
                class="rounded-md border border-slate-300 px-3 py-2">
            @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-1">
            <label for="description" class="text-sm font-medium">Descripción</label>
            <textarea id="description" name="description" rows="3"
                class="rounded-md border border-slate-300 px-3 py-2">{{ old('description', $floor->description) }}</textarea>
            @error('description') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                Guardar piso
            </button>
            <a href="{{ route('admin.buildings.floors.index', $building) }}" class="rounded-md border border-slate-300 px-4 py-2">
                Cancelar
            </a>
            @if ($floor->exists)
                <a href="{{ route('admin.buildings.floors.plan.edit', [$building, $floor]) }}"
                    class="rounded-md border border-slate-300 px-4 py-2">
                    Administrar plano y salas
                </a>
            @endif
        </div>
    </form>
@endsection
