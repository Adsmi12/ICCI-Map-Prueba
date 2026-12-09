@extends('admin.layout')

@section('title', 'Horarios de atención')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-medium">{{ $ownerName }}</p>
            <p class="text-sm text-slate-600">{{ $ownerDescription }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $backUrl }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
                Volver
            </a>
            <a href="{{ route($routeBase.'.create', $routeParameters) }}"
                class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                Agregar bloque
            </a>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Día</th>
                    <th class="px-4 py-3">Desde</th>
                    <th class="px-4 py-3">Hasta</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($schedules as $schedule)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ \App\Models\Schedule::DAYS_OF_WEEK[$schedule->day_of_week] }}</td>
                        <td class="px-4 py-3">{{ substr($schedule->start_time, 0, 5) }}</td>
                        <td class="px-4 py-3">{{ substr($schedule->end_time, 0, 5) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-3">
                                <a class="text-blue-700 hover:underline"
                                    href="{{ route($routeBase.'.edit', $routeParameters + ['schedule' => $schedule]) }}">Editar</a>
                                <form method="POST"
                                    action="{{ route($routeBase.'.destroy', $routeParameters + ['schedule' => $schedule]) }}"
                                    onsubmit="return confirm('¿Eliminar este bloque horario?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-700 hover:underline" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8 text-center text-slate-500" colspan="4">No hay horarios cargados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
