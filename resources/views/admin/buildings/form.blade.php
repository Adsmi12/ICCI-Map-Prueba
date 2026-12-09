@extends('admin.layout')

@section('title', $building->exists ? 'Editar edificio' : 'Crear edificio')

@section('content')
    <form method="POST"
        action="{{ $building->exists ? route('admin.buildings.update', $building) : route('admin.buildings.store') }}"
        class="grid max-w-3xl gap-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($building->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-1">
                <label for="name" class="text-sm font-medium">Nombre *</label>
                <input id="name" name="name" value="{{ old('name', $building->name) }}" required
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1">
                <label for="code" class="text-sm font-medium">Código *</label>
                <input id="code" name="code" value="{{ old('code', $building->code) }}" maxlength="20" required
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('code') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1">
                <label for="slug" class="text-sm font-medium">Slug *</label>
                <input id="slug" name="slug" value="{{ old('slug', $building->slug) }}" required
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('slug') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1">
                <label for="place_type_id" class="text-sm font-medium">Tipo de lugar *</label>
                <select id="place_type_id" name="place_type_id" required
                    class="rounded-md border border-slate-300 px-3 py-2">
                    <option value="">Selecciona un tipo</option>
                    @foreach ($placeTypes as $placeType)
                        <option value="{{ $placeType->id }}"
                            @selected((string) old('place_type_id', $building->place_type_id) === (string) $placeType->id)>
                            {{ $placeType->name }}
                        </option>
                    @endforeach
                </select>
                @error('place_type_id') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1 sm:col-span-2">
                <label for="entrance_node_id" class="text-sm font-medium">Nodo de entrada *</label>
                <select id="entrance_node_id" name="entrance_node_id" required
                    class="rounded-md border border-slate-300 px-3 py-2">
                    <option value="">Selecciona el nodo de entrada</option>
                    @foreach ($nodes as $node)
                        <option value="{{ $node->id }}"
                            @selected((string) old('entrance_node_id', $building->entrance_node_id) === (string) $node->id)>
                            {{ $node->code }} · {{ $node->name }}
                        </option>
                    @endforeach
                </select>
                @error('entrance_node_id') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1 sm:col-span-2">
                <label for="description" class="text-sm font-medium">Descripción</label>
                <textarea id="description" name="description" rows="3"
                    class="rounded-md border border-slate-300 px-3 py-2">{{ old('description', $building->description) }}</textarea>
                @error('description') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1 sm:col-span-2">
                <label for="polygon_geojson" class="text-sm font-medium">Contorno (GeoJSON Polygon) *</label>
                <textarea id="polygon_geojson" name="polygon_geojson" rows="7" required
                    class="font-mono text-sm rounded-md border border-slate-300 px-3 py-2">{{ old('polygon_geojson', $polygonGeoJson) }}</textarea>
                <p class="text-xs text-slate-500">
                    Obligatorio. Pega un Polygon, Feature o FeatureCollection con un solo polígono válido,
                    con el anillo exterior cerrado y coordenadas [lng, lat] dentro del campus.
                </p>
                @error('polygon_geojson') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-1">
                <label for="detail_level" class="text-sm font-medium">Nivel de detalle *</label>
                <select id="detail_level" name="detail_level" required
                    class="rounded-md border border-slate-300 px-3 py-2">
                    @foreach (['basic' => 'Básico', 'full' => 'Completo'] as $value => $label)
                        <option value="{{ $value }}"
                            @selected(old('detail_level', $building->detail_level ?? 'basic') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('detail_level') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 self-center text-sm">
                <input name="has_interior" type="checkbox" value="1"
                    @checked(old('has_interior', $building->has_interior)) class="rounded border-slate-300">
                Tiene interior/plano
            </label>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                Guardar edificio
            </button>
            <a href="{{ route('admin.buildings.index') }}" class="rounded-md border border-slate-300 px-4 py-2">
                Cancelar
            </a>
        </div>
    </form>
@endsection
