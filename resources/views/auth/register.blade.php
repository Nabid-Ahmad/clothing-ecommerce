@extends('layouts.auth')

@section('title', 'Create Account')
@section('heading', 'Create Customer Account')
@section('subheading', 'Register with your email and Bangladesh mobile number')

@section('content')
    @if ($errors->any())
        <x-admin.alert type="error" class="mb-5">
            {{ $errors->first() }}
        </x-admin.alert>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Full Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
        </div>

        <div>
            <label for="email" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
        </div>

        <div>
            <label for="phone" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Mobile (Optional)</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="017XXXXXXXX" class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
        </div>

        <div>
            <label for="password" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Password</label>
            <input id="password" name="password" type="password" required class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-medium uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Confirm Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1.5 block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
        </div>

        <button type="submit" class="w-full rounded-lg bg-zinc-950 px-4 py-2.5 text-sm font-medium text-white hover:bg-zinc-800 dark:bg-white dark:text-zinc-950">
            Create Account
        </button>

        <p class="text-center text-xs text-zinc-500">
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-zinc-900 underline dark:text-white">Sign in</a>
        </p>
    </form>
@endsection

