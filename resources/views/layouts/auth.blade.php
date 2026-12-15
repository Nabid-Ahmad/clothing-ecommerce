<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Sign In') — {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center bg-zinc-50 px-4 py-12 font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 text-sm font-bold tracking-tight text-white dark:bg-white dark:text-zinc-950">
                EC
            </div>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">@yield('heading')</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">@yield('subheading')</p>
        </div>

        <div class="rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:p-8">
            @yield('content')
        </div>
    </div>
</body>
</html>

