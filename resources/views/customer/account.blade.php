@extends('layouts.auth')

@section('title', 'My Account')
@section('heading', 'Customer Account')
@section('subheading', 'Signed in as '.$customer->name)

@section('content')
    <div class="space-y-4 text-sm">
        <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
            <p class="font-medium text-zinc-900 dark:text-white">{{ $customer->name }}</p>
            <p class="text-zinc-500">{{ $customer->email }}</p>
            @if ($customer->phone)
                <p class="text-zinc-500">{{ $customer->phone }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                Sign Out
            </button>
        </form>
    </div>
@endsection

