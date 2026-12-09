<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · Administración UTA</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <main class="mx-auto flex min-h-screen max-w-md items-center px-6 py-12">
        <section class="w-full rounded-xl bg-white p-8 shadow">
            <h1 class="text-2xl font-semibold">Administración del campus</h1>
            <p class="mt-2 text-sm text-slate-600">Ingresa con una cuenta administradora.</p>

            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 grid gap-4">
                @csrf

                <div class="grid gap-1">
                    <label for="email" class="text-sm font-medium">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        autocomplete="username"
                        class="rounded-md border border-slate-300 px-3 py-2 focus:border-blue-600 focus:outline-none">
                </div>

                <div class="grid gap-1">
                    <label for="password" class="text-sm font-medium">Contraseña</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="rounded-md border border-slate-300 px-3 py-2 focus:border-blue-600 focus:outline-none">
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input name="remember" type="checkbox" value="1" class="rounded border-slate-300">
                    Mantener sesión iniciada
                </label>

                @error('email')
                    <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                @error('password')
                    <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                @enderror

                <button type="submit"
                    class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                    Iniciar sesión
                </button>
            </form>
        </section>
    </main>
</body>
</html>
