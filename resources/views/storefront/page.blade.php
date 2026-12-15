@extends('layouts.storefront')

@section('title', $title)
@section('meta_description', $title.' — '.($storeSettings['general.site_name'] ?? config('app.name')))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-semibold tracking-tight text-zinc-950">{{ $title }}</h1>
        <div class="mt-8 space-y-8">
            @foreach ($sections as [$heading, $body])
                <section>
                    <h2 class="text-base font-semibold text-zinc-950">{{ $heading }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600">{{ $body }}</p>
                </section>
            @endforeach
            <section>
                <h2 class="text-base font-semibold text-zinc-950">Contact</h2>
                <p class="mt-2 text-sm leading-relaxed text-zinc-600">
                    {{ $storeSettings['general.support_phone'] ?? '' }}
                    @if (! empty($storeSettings['general.support_email'])) · {{ $storeSettings['general.support_email'] }} @endif
                </p>
            </section>
        </div>
    </div>
@endsection
