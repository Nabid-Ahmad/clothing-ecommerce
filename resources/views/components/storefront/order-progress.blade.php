@props(['order'])

@php
    use App\Enums\OrderStatus;

    $steps = [
        [
            'label' => 'Order Placed',
            'icon' => 'clock',
            'statuses' => [OrderStatus::Pending->value, OrderStatus::Confirmed->value],
        ],
        [
            'label' => 'Processing',
            'icon' => 'package',
            'statuses' => [OrderStatus::Processing->value, OrderStatus::Packed->value],
        ],
        [
            'label' => 'On the Way',
            'icon' => 'truck',
            'statuses' => [OrderStatus::Shipped->value, OrderStatus::OutForDelivery->value],
        ],
        [
            'label' => 'Delivered',
            'icon' => 'check',
            'statuses' => [OrderStatus::Delivered->value],
        ],
    ];

    $currentStatus = $order->status->value;
    $isCancelled = $currentStatus === OrderStatus::Cancelled->value;
    $isReturnedOrRefunded = in_array($currentStatus, [OrderStatus::Returned->value, OrderStatus::Refunded->value], true);
    $isTerminal = $isCancelled || $isReturnedOrRefunded;

    $historyDates = [];
    foreach ($order->statusHistories as $history) {
        $statusKey = $history->to_status instanceof OrderStatus ? $history->to_status->value : (string) $history->to_status;
        if ($history->created_at) {
            $historyDates[$statusKey] = $history->created_at->format('M d, h:i A');
        }
    }
    if (! isset($historyDates[OrderStatus::Pending->value]) && $order->placed_at) {
        $historyDates[OrderStatus::Pending->value] = $order->placed_at->format('M d, h:i A');
    }

    $currentIndex = -1;
    foreach ($steps as $idx => $step) {
        if (in_array($currentStatus, $step['statuses'], true)) {
            $currentIndex = $idx;
            break;
        }
    }

    if ($currentIndex === -1) {
        foreach ($steps as $idx => $step) {
            foreach ($step['statuses'] as $statusKey) {
                if (isset($historyDates[$statusKey])) {
                    $currentIndex = $idx;
                }
            }
        }
    }

    $stepTimestamp = static function (array $step) use ($historyDates): ?string {
        foreach (array_reverse($step['statuses']) as $statusKey) {
            if (isset($historyDates[$statusKey])) {
                return $historyDates[$statusKey];
            }
        }

        return null;
    };
@endphp

<div class="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Order Progress</h2>
        <span class="text-xs font-medium text-slate-500">
            Current Stage: <strong class="text-ink">{{ $order->status->label() }}</strong>
        </span>
    </div>

    @if ($isTerminal)
        <div class="mb-6 flex items-start gap-3 rounded-xl border p-4 {{ $isCancelled ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $isCancelled ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white' }}">
                <i data-lucide="{{ $isCancelled ? 'x' : 'refresh-ccw' }}" class="h-4 w-4"></i>
            </span>
            <div>
                <p class="text-sm font-bold">Order {{ $order->status->label() }}</p>
                <p class="mt-0.5 text-xs opacity-90">
                    @if ($isCancelled)
                        This order has been cancelled. If you have any questions, please contact our support team.
                    @else
                        This order has been marked as {{ strtolower($order->status->label()) }}.
                    @endif
                </p>
            </div>
        </div>
    @endif

    {{-- Desktop Horizontal Stepper --}}
    <div class="hidden md:block">
        <div class="relative grid grid-cols-4 gap-3">
            @foreach ($steps as $index => $step)
                @php
                    $isDone = $isTerminal
                        ? ($index <= $currentIndex)
                        : ($currentStatus === OrderStatus::Delivered->value ? $index <= $currentIndex : $index < $currentIndex);
                    $isCurrent = ! $isTerminal && $currentStatus !== OrderStatus::Delivered->value && $index === $currentIndex;
                    $lineDone = $index < $currentIndex;
                    $stepDate = $stepTimestamp($step);
                @endphp

                <div class="relative flex flex-col items-center text-center">
                    @if (! $loop->last)
                        <div
                            aria-hidden="true"
                            class="absolute left-1/2 top-5 h-0.5 w-full {{ $lineDone ? 'bg-brand' : 'bg-slate-200' }}"
                        ></div>
                    @endif

                    <div
                        class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full transition-all {{ $isDone
                            ? 'bg-brand text-white shadow-sm'
                            : ($isCurrent
                                ? 'bg-brand text-white ring-4 ring-brand/20 shadow-sm'
                                : 'border-2 border-slate-200 bg-white text-slate-400') }}"
                    >
                        @if ($isDone)
                            <i data-lucide="check" class="h-4 w-4"></i>
                        @else
                            <i data-lucide="{{ $step['icon'] }}" class="h-4 w-4"></i>
                        @endif
                    </div>

                    <p class="mt-2.5 text-xs font-bold leading-tight {{ ($isDone || $isCurrent) ? 'text-ink' : 'text-slate-400' }}">
                        {{ $step['label'] }}
                    </p>
                    @if ($isCurrent)
                        <span class="mt-1 inline-block rounded-full bg-brand-soft px-2 py-0.5 text-[10px] font-bold text-brand">
                            In Progress
                        </span>
                    @elseif ($stepDate)
                        <span class="mt-1 text-[11px] text-slate-400">
                            {{ $stepDate }}
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Mobile Vertical Stepper --}}
    <div class="md:hidden">
        <ol class="space-y-4">
            @foreach ($steps as $index => $step)
                @php
                    $isDone = $isTerminal
                        ? ($index <= $currentIndex)
                        : ($currentStatus === OrderStatus::Delivered->value ? $index <= $currentIndex : $index < $currentIndex);
                    $isCurrent = ! $isTerminal && $currentStatus !== OrderStatus::Delivered->value && $index === $currentIndex;
                    $lineDone = $index < $currentIndex;
                    $stepDate = $stepTimestamp($step);
                @endphp

                <li class="relative flex items-start gap-3.5">
                    @if (! $loop->last)
                        <div
                            aria-hidden="true"
                            class="absolute left-[17px] top-9 h-[calc(100%-12px)] w-0.5 {{ $lineDone ? 'bg-brand' : 'bg-slate-200' }}"
                        ></div>
                    @endif

                    <div
                        class="relative z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $isDone
                            ? 'bg-brand text-white'
                            : ($isCurrent
                                ? 'bg-brand text-white ring-4 ring-brand/20'
                                : 'border-2 border-slate-200 bg-white text-slate-400') }}"
                    >
                        @if ($isDone)
                            <i data-lucide="check" class="h-4 w-4"></i>
                        @else
                            <i data-lucide="{{ $step['icon'] }}" class="h-4 w-4"></i>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 pt-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-bold {{ ($isDone || $isCurrent) ? 'text-ink' : 'text-slate-400' }}">
                                {{ $step['label'] }}
                            </p>
                            @if ($isCurrent)
                                <span class="rounded-full bg-brand-soft px-2 py-0.5 text-[10px] font-bold text-brand">
                                    In Progress
                                </span>
                            @elseif ($stepDate)
                                <span class="text-[11px] text-slate-400">
                                    {{ $stepDate }}
                                </span>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</div>
