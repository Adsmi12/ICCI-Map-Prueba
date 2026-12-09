@extends('admin.layout')

@section('title', 'Plano del piso')
@section('heading', 'Plano de '.($floor->name ?: 'Piso '.$floor->number))

@push('scripts')
    <script>
        window.floorPlanData = {{ \Illuminate\Support\Js::from([
            'rooms' => $floor->rooms->map(fn ($room) => [
                'id' => $room->id,
                'name' => $room->name,
                'plan_x' => $room->plan_x,
                'plan_y' => $room->plan_y,
            ])->values(),
        ]) }};
    </script>
    @vite('resources/js/admin/floor-plan.js')
@endpush

@section('content')
    <div class="grid gap-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">{{ $building->name }} · {{ $floor->name ?: 'Piso '.$floor->number }}</p>
            <a href="{{ route('admin.buildings.floors.index', $building) }}"
                class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-white">
                Volver a pisos
            </a>
        </div>

        <section class="grid max-w-3xl gap-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <h2 class="font-semibold">Imagen del plano</h2>
                <p class="mt-1 text-sm text-slate-600">Formatos SVG, PNG o JPG. Tamaño máximo: 5 MB.</p>
            </div>

            @if ($planUrl)
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <img src="{{ $planUrl }}" alt="Plano actual de {{ $floor->name ?: 'Piso '.$floor->number }}"
                        class="max-h-80 max-w-full rounded object-contain">
                    <p class="mt-2 break-all text-xs text-slate-500">{{ $floor->plan_path }}</p>
                </div>
            @elseif ($floor->plan_path)
                <p role="status" class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                    El archivo asociado al plano ya no está disponible. Sube una imagen para reemplazarlo.
                </p>
            @else
                <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Este piso todavía no tiene un plano cargado.</p>
            @endif

            <form method="POST" action="{{ route('admin.buildings.floors.plan.store', [$building, $floor]) }}"
                enctype="multipart/form-data" class="grid gap-3">
                @csrf
                <div class="grid gap-1">
                    <label for="plan" class="text-sm font-medium">{{ $floor->plan_path ? 'Reemplazar plano' : 'Subir plano' }}</label>
                    <input id="plan" name="plan" type="file" required
                        accept=".svg,.png,.jpg,.jpeg,image/svg+xml,image/png,image/jpeg"
                        class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5">
                    @error('plan') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-fit rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                    Guardar plano
                </button>
            </form>
        </section>

        @if ($planUrl && $floor->rooms->isNotEmpty())
            <section class="grid gap-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <div>
                    <h2 class="font-semibold">Ubicación de las salas</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Selecciona una sala y haz clic en el plano para marcarla. Puedes mover los marcadores antes de guardar.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.buildings.floors.plan.coordinates', [$building, $floor]) }}"
                    class="grid gap-4" data-floor-plan-editor>
                    @csrf
                    @method('PATCH')

                    <div class="grid max-w-lg gap-1">
                        <label for="room-to-mark" class="text-sm font-medium">Sala a marcar</label>
                        <select id="room-to-mark" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($floor->rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-fit max-w-full rounded-lg border border-slate-200 bg-slate-50 p-2">
                        <div id="floor-plan-image-frame" class="relative mx-auto w-fit max-w-full cursor-crosshair">
                            <img id="floor-plan-image" src="{{ $planUrl }}"
                                alt="Plano para marcar salas de {{ $floor->name ?: 'Piso '.$floor->number }}"
                                class="block max-h-[70vh] max-w-full rounded object-contain">
                            <div id="floor-plan-markers" class="pointer-events-none absolute inset-0"></div>
                        </div>
                    </div>

                    @foreach ($floor->rooms as $index => $room)
                        <input type="hidden" name="coordinates[{{ $index }}][room_id]" value="{{ $room->id }}">
                        <input type="hidden" name="coordinates[{{ $index }}][x]" value="{{ $room->plan_x }}"
                            data-room-coordinate="{{ $room->id }}" data-coordinate-axis="x">
                        <input type="hidden" name="coordinates[{{ $index }}][y]" value="{{ $room->plan_y }}"
                            data-room-coordinate="{{ $room->id }}" data-coordinate-axis="y">
                    @endforeach

                    <div class="flex flex-wrap items-center gap-3">
                        <button id="clear-room-marker" type="button"
                            class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">
                            Quitar marcador
                        </button>
                        <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                            Guardar ubicaciones
                        </button>
                    </div>
                    <p id="floor-plan-message" role="status" aria-live="polite" class="text-sm text-slate-600"></p>
                    @error('coordinates') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                </form>
            </section>
        @elseif ($planUrl)
            <p class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-600">
                Este piso no tiene salas que ubicar en el plano.
            </p>
        @endif
    </div>
@endsection
