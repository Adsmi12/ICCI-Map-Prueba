@extends('admin.layout')

@section('title', $notice->exists ? 'Editar aviso' : 'Crear aviso')

@section('content')
    <form method="POST"
        action="{{ $notice->exists ? route('admin.notices.update', $notice) : route('admin.notices.store') }}"
        class="grid max-w-3xl gap-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($notice->exists)
            @method('PUT')
        @endif

        <div class="grid gap-2">
            <label for="title" class="text-sm font-medium">Título</label>
            <input id="title" name="title" type="text" maxlength="255" required
                value="{{ old('title', $notice->title) }}"
                class="rounded-md border border-slate-300 px-3 py-2">
            @error('title')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-2">
            <label for="body" class="text-sm font-medium">Detalle (opcional)</label>
            <textarea id="body" name="body" rows="3"
                class="rounded-md border border-slate-300 px-3 py-2">{{ old('body', $notice->body) }}</textarea>
            @error('body')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-2">
            <label for="type" class="text-sm font-medium">Tipo de aviso</label>
            <select id="type" name="type" required class="rounded-md border border-slate-300 px-3 py-2">
                <option value="info" @selected(old('type', $notice->type ?: 'info') === 'info')>Informativo</option>
                <option value="advertencia" @selected(old('type', $notice->type) === 'advertencia')>Advertencia</option>
            </select>
            @error('type')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="grid gap-4 rounded-md border border-slate-200 p-4">
            <legend class="px-1 text-sm font-medium">Objetivo del aviso (selecciona solo uno)</legend>
            <div class="grid gap-2">
                <label for="building_id" class="text-sm">Edificio</label>
                <select id="building_id" name="building_id" class="rounded-md border border-slate-300 px-3 py-2">
                    <option value="">Sin edificio</option>
                    @foreach ($buildings as $building)
                        <option value="{{ $building->id }}"
                            @selected((string) old('building_id', $notice->building_id) === (string) $building->id)>
                            {{ $building->name }} ({{ $building->code }})
                        </option>
                    @endforeach
                </select>
                @error('building_id')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="edge_id" class="text-sm">Tramo</label>
                <select id="edge_id" name="edge_id" class="rounded-md border border-slate-300 px-3 py-2">
                    <option value="">Sin tramo</option>
                    @foreach ($edges as $edge)
                        <option value="{{ $edge->id }}"
                            @selected((string) old('edge_id', $notice->edge_id) === (string) $edge->id)>
                            Tramo {{ $edge->nodeA?->code ?? $edge->node_a_id }}
                            — {{ $edge->nodeB?->code ?? $edge->node_b_id }} ({{ $edge->type }})
                        </option>
                    @endforeach
                </select>
                @error('edge_id')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            @error('target')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <label for="starts_at" class="text-sm font-medium">Inicio de vigencia</label>
                <input id="starts_at" name="starts_at" type="datetime-local" required
                    value="{{ old('starts_at', $notice->starts_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('starts_at')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="ends_at" class="text-sm font-medium">Fin de vigencia (opcional)</label>
                <input id="ends_at" name="ends_at" type="datetime-local"
                    value="{{ old('ends_at', $notice->ends_at?->format('Y-m-d\TH:i')) }}"
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('ends_at')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <p class="text-sm text-slate-600">El fin de vigencia, si se indica, debe ser posterior al inicio.</p>

        <div class="grid gap-3 rounded-md border border-slate-200 p-4">
            <label class="flex items-start gap-3 text-sm">
                <input type="hidden" name="disables_target" value="0">
                <input type="checkbox" name="disables_target" value="1"
                    @checked((bool) old('disables_target', $notice->disables_target))
                    class="mt-0.5 rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                <span>
                    Desactivar también el tramo al publicar (solo para avisos dirigidos a un tramo).
                    <span class="mt-1 block text-xs text-slate-500">
                        Retirar o eliminar el aviso no reactiva el tramo automáticamente; puedes habilitarlo en Tramos.
                    </span>
                </span>
            </label>
            @error('disables_target')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror

            <label class="flex items-center gap-3 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1"
                    @checked((bool) old('is_active', $notice->exists ? $notice->is_active : true))
                    class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                Publicado
            </label>
            @error('is_active')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                {{ $notice->exists ? 'Guardar cambios' : 'Publicar aviso' }}
            </button>
            <a href="{{ route('admin.notices.index') }}"
                class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-50">
                Cancelar
            </a>
        </div>
    </form>
@endsection
