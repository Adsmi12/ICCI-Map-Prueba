<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Campus UTA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-4">
            <a href="{{ route('admin.dashboard') }}" class="font-semibold">Administración · Campus UTA</a>
            <div class="flex items-center gap-4">
                <span class="hidden text-sm text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit"
                        class="rounded-md border border-slate-300 px-3 py-2 text-sm hover:bg-slate-50">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-7xl gap-6 px-6 py-8">
        <nav class="flex flex-wrap gap-3 text-sm">
            <a href="{{ route('admin.dashboard') }}" class="text-blue-700 hover:underline">Panel</a>
            <a href="{{ route('admin.buildings.index') }}" class="text-blue-700 hover:underline">Edificios</a>
            <a href="{{ route('admin.edges.index') }}" class="text-blue-700 hover:underline">Tramos</a>
            <a href="{{ route('admin.notices.index') }}" class="text-blue-700 hover:underline">Avisos</a>
        </nav>

        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800">
                <ul class="grid list-inside list-disc gap-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h1 class="text-2xl font-semibold">@yield('heading', trim($__env->yieldContent('title')))</h1>
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
