@extends('admin.layout')

@section('title', 'Panel de administración')

@section('content')
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('admin.buildings.index') }}"
            class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm hover:border-blue-400">
            <h2 class="text-lg font-semibold">Edificios, pisos y salas</h2>
            <p class="mt-2 text-sm text-slate-600">Administra los lugares y su información pública.</p>
        </a>
        <a href="{{ route('admin.edges.index') }}"
            class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm hover:border-blue-400">
            <h2 class="text-lg font-semibold">Tramos del grafo</h2>
            <p class="mt-2 text-sm text-slate-600">Revisa el mapa exterior y actualiza los cierres peatonales.</p>
        </a>
        <a href="{{ route('admin.notices.index') }}"
            class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm hover:border-blue-400">
            <h2 class="text-lg font-semibold">Avisos</h2>
            <p class="mt-2 text-sm text-slate-600">Publica y retira avisos de edificios y tramos.</p>
        </a>
    </section>
@endsection
