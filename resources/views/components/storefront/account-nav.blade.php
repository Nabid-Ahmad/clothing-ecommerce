<aside class="space-y-1.5">
    @foreach ([
        ['route' => 'customer.account', 'label' => 'Dashboard'],
        ['route' => 'customer.orders', 'label' => 'Order History'],
        ['route' => 'customer.addresses', 'label' => 'Address Book'],
        ['route' => 'customer.wishlist', 'label' => 'Wishlist'],
        ['route' => 'customer.profile', 'label' => 'Profile & Settings'],
    ] as $link)
        <a
            href="{{ route($link['route']) }}"
            @class([
                'block rounded-lg px-4 py-2.5 text-sm font-medium transition',
                'bg-zinc-950 text-white' => request()->routeIs($link['route']),
                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' => ! request()->routeIs($link['route']),
            ])
        >
            {{ $link['label'] }}
        </a>
    @endforeach

    <form method="POST" action="{{ route('logout') }}" class="pt-3">
        @csrf
        <button type="submit" class="w-full rounded-lg border border-zinc-200 px-4 py-2.5 text-left text-sm font-medium text-rose-600 hover:bg-rose-50">
            Sign Out
        </button>
    </form>
</aside>

