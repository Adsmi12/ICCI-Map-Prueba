@extends('admin.layout')

@section('title', $schedule->exists ? 'Editar horario' : 'Agregar horario')

@section('content')
    <p class="text-sm text-slate-600">{{ $ownerDescription }} · {{ $ownerName }}</p>

    <form method="POST"
        action="{{ $schedule->exists
            ? route($routeBase.'.update', $routeParameters + ['schedule' => $schedule])
            : route($routeBase.'.store', $routeParameters) }}"
        class="grid max-w-2xl gap-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($schedule->exists)
            @method('PUT')
        @endif

        <div class="grid gap-2">
            <label for="day_of_week" class="text-sm font-medium">Día de atención</label>
            <select id="day_of_week" name="day_of_week" required
                class="rounded-md border border-slate-300 px-3 py-2">
                <option value="">Selecciona un día</option>
                @foreach (\App\Models\Schedule::DAYS_OF_WEEK as $number => $day)
                    <option value="{{ $number }}" @selected((string) old('day_of_week', $schedule->day_of_week) === (string) $number)>
                        {{ $day }}
                    </option>
                @endforeach
            </select>
            @error('day_of_week')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <label for="start_time" class="text-sm font-medium">Hora de inicio</label>
                <input id="start_time" name="start_time" type="time" required
                    value="{{ old('start_time', $schedule->start_time ? substr($schedule->start_time, 0, 5) : '') }}"
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('start_time')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="end_time" class="text-sm font-medium">Hora de término</label>
                <input id="end_time" name="end_time" type="time" required
                    value="{{ old('end_time', $schedule->end_time ? substr($schedule->end_time, 0, 5) : '') }}"
                    class="rounded-md border border-slate-300 px-3 py-2">
                @error('end_time')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <p class="text-sm text-slate-600">La hora de término debe ser posterior a la de inicio.</p>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                {{ $schedule->exists ? 'Guardar cambios' : 'Agregar horario' }}
            </button>
            <a href="{{ route($routeBase.'.index', $routeParameters) }}"
                class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-50">
                Cancelar
            </a>
        </div>
    </form>
@endsection
