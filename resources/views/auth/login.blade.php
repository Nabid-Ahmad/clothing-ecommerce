@extends('layouts.auth')

@section('title', 'Customer Sign In')
@section('heading', 'Sign In')
@section('subheading', 'Access your customer account')

@section('content')
    @if ($errors->any())
        <x-admin.alert type="error" class="mb-5">
            {{ $errors->first() }}
        </x-admin.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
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
                class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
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
                class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
            >
        </div>

        <button
            type="submit"
            class="w-full rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950"
        >
            Sign In
        </button>

        <p class="text-center text-xs text-zinc-500">
            New customer?
            <a href="{{ route('register') }}" class="font-medium text-zinc-900 underline dark:text-white">Create an account</a>
        </p>
    </form>
@endsection

