@extends('layouts.admin')

@section('title', 'Reviews')
@section('breadcrumb', 'Customers / Reviews')

@section('content')
    <x-admin.page-header title="Product Reviews" subtitle="Reviews only come from customers who received the product. Approve them to show on the storefront." />

    <div class="mb-4 flex gap-2 text-sm">
        @foreach (['pending' => 'Pending ('.$pendingCount.')', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $key]) }}" class="rounded-lg border px-3.5 py-1.5 {{ $status === $key ? 'border-zinc-950 bg-zinc-950 text-white dark:border-white dark:bg-white dark:text-zinc-950' : 'border-zinc-200 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800' }}">{{ $label }}</a>
        @endforeach
    </div>

    <x-admin.card :padded="false">
        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @forelse ($reviews as $review)
                <li class="flex flex-wrap items-start justify-between gap-4 px-5 py-4 text-sm">
                    <div class="min-w-0 flex-1">
                        <p class="text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                            <span class="ml-2 text-xs text-zinc-500">{{ $review->user?->name }} on <a href="{{ route('product.show', $review->product->slug) }}" target="_blank" class="underline">{{ $review->product->name }}</a></span>
                        </p>
                        @if ($review->title)<p class="mt-1 font-semibold">{{ $review->title }}</p>@endif
                        <p class="mt-1 whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $review->body }}</p>
                        <p class="mt-1 text-xs text-zinc-400">{{ $review->created_at?->format('M d, Y H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-admin.badge :variant="$review->status->value === 'approved' ? 'success' : ($review->status->value === 'rejected' ? 'danger' : 'warning')">{{ $review->status->label() }}</x-admin.badge>
                        @if ($review->status->value !== 'approved')
                            <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}">@csrf<input type="hidden" name="status" value="approved"><button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Approve</button></form>
                        @endif
                        @if ($review->status->value !== 'rejected')
                            <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}">@csrf<input type="hidden" name="status" value="rejected"><button class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold">Reject</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review permanently?')">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-zinc-500 hover:text-rose-600"><i data-lucide="trash-2" class="h-4 w-4"></i></button></form>
                    </div>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-zinc-500">No reviews here.</li>
            @endforelse
        </ul>
        @if ($reviews->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">{{ $reviews->links() }}</div>
        @endif
    </x-admin.card>
@endsection
