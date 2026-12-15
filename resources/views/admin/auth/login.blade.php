@extends('layouts.auth')

@section('title', 'Admin Sign In')
@section('heading', 'Administrator Console')
@section('subheading', 'Sign in with your authorized staff credentials')

@section('content')
    @if ($errors->any())
        <x-admin.alert type="error" class="mb-5">
            {{ $errors->first() }}
        </x-admin.alert>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">
                Email Address
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/10 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:focus:border-white"
            >
        </div>

        <div>
            <label for="password" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">
                Password
            </label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/10 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white dark:focus:border-white"
            >
        </div>

        <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
            <input
                type="checkbox"
                name="remember"
                value="1"
                @checked(old('remember'))
                class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-950"
            >
            Keep me signed in
        </label>

        <button
            type="submit"
            class="w-full rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-zinc-800 focus:outline-none focus:ring-2 focus:ring-zinc-900/20 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200"
        >
            Sign in to Admin Console
        </button>
    </form>
@endsection

