<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · Olami admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-aubergine px-4 py-10 text-aubergine">
    <main class="w-full max-w-md">
        <p class="mb-6 text-center font-display text-3xl text-light">Olami Chef Collective</p>
        <div class="rounded-3xl bg-light p-6 sm:p-10">
            <h1 class="adm-h1">Admin sign in</h1>
            <p class="mt-2 text-muted">For the Olami team only.</p>

            @if ($errors->any())
                <div class="mt-6 rounded-2xl border-l-4 border-ember bg-white p-4 font-semibold" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-8 space-y-6" data-once>
                @csrf
                <x-ui.field name="email" label="Email" type="email" required autocomplete="username" :value="old('email')" />
                <x-ui.field name="password" label="Password" type="password" required autocomplete="current-password" />
                <label class="adm-check" for="remember">
                    <input type="checkbox" id="remember" name="remember" value="1">
                    <span>Keep me signed in on this device</span>
                </label>
                <x-ui.button type="submit" class="w-full" data-busy-label="Signing in…"><span data-label>Sign in</span></x-ui.button>
            </form>
        </div>
        <p class="mt-6 text-center"><a href="{{ route('home') }}" class="inline-flex min-h-tap items-center font-semibold text-light underline underline-offset-4">Back to the website</a></p>
    </main>
</body>
</html>
