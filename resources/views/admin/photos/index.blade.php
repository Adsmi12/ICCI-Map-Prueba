@extends('admin.layout')

@section('title', 'Fotos de '.$ownerName)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-medium">{{ $ownerName }}</p>
            <p class="text-sm text-slate-600">{{ $ownerDescription }}</p>
        </div>
        <a href="{{ $backUrl }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">
            Volver
        </a>
    </div>

    <form method="POST" action="{{ route($routeBase.'.store', $routeParameters) }}"
        enctype="multipart/form-data" class="grid max-w-2xl gap-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <label for="photo" class="text-sm font-medium">Subir fotografía (JPG, PNG o WebP; máximo 2 MB)</label>
        <input id="photo" name="photo" type="file" accept=".jpg,.png,.webp,image/jpeg,image/png,image/webp" required
            class="rounded-md border border-slate-300 px-3 py-2">
        @error('photo')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror
        <div>
            <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                Subir foto
            </button>
        </div>
    </form>

    @if ($photos === [])
        <p class="rounded-md border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
            Aún no hay fotos para este lugar.
        </p>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($photos as $index => $photo)
                <li class="grid content-start gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <a href="{{ $photo['url'] }}" target="_blank" rel="noopener">
                        <img src="{{ $photo['thumbnail_url'] ?? $photo['url'] }}"
                            alt="{{ $photo['original_name'] ?: 'Foto de '.$ownerName }}"
                            class="aspect-[4/3] w-full rounded-md bg-slate-100 object-cover">
                    </a>
                    <p class="truncate text-sm font-medium" title="{{ $photo['original_name'] }}">
                        {{ $photo['original_name'] ?: 'Fotografía' }}
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route($routeBase.'.order', $routeParameters + ['photo' => $photo['id']]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" @disabled($index === 0)
                                class="rounded border border-slate-300 px-3 py-1 text-sm enabled:hover:bg-slate-50 disabled:opacity-40"
                                aria-label="Mover {{ $photo['original_name'] }} hacia arriba">
                                ↑
                            </button>
                        </form>
                        <form method="POST" action="{{ route($routeBase.'.order', $routeParameters + ['photo' => $photo['id']]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" @disabled($index === count($photos) - 1)
                                class="rounded border border-slate-300 px-3 py-1 text-sm enabled:hover:bg-slate-50 disabled:opacity-40"
                                aria-label="Mover {{ $photo['original_name'] }} hacia abajo">
                                ↓
                            </button>
                        </form>
                        <form method="POST" action="{{ route($routeBase.'.destroy', $routeParameters + ['photo' => $photo['id']]) }}"
                            onsubmit="return confirm('¿Eliminar esta fotografía?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded px-3 py-1 text-sm text-red-700 hover:bg-red-50">
                                Eliminar
                            </button>
                        </form>
                    </div>
                    <p class="text-xs text-slate-500">Orden: {{ $index + 1 }}</p>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
