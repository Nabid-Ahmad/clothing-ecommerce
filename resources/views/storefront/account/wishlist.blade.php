@extends('layouts.storefront')

@section('title', 'My Wishlist')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-[1360px] px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950">My Wishlist</h1>

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-4">
            <x-storefront.account-nav />

            <div class="lg:col-span-3">
                @if ($wishlistItems->isNotEmpty())
                    <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3">
                        @foreach ($wishlistItems as $item)
                            <x-storefront.product-card :product="$item->product" :wishlist-ids="$wishlistProductIds" />
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-zinc-300 bg-surface-subtle p-12 text-center text-sm text-zinc-500">
                        Your wishlist is empty. Save your favorite pieces while browsing.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

