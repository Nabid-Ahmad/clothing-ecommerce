@extends('layouts.admin')

@section('title', 'Activity Logs')
@section('breadcrumb', 'System / Activity Logs')

@section('content')
    <x-admin.page-header
        title="Activity Logs"
        subtitle="Audit trail of administrative authentication and system mutations."
    />

    <x-admin.card :padded="false">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50/70 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:bg-zinc-950/50 dark:text-zinc-400">
                    <tr>
                        <th class="px-5 py-3">Channel</th>
                        <th class="px-5 py-3">Event</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3">Actor</th>
                        <th class="px-5 py-3">IP</th>
                        <th class="px-5 py-3">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800/70">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs uppercase text-zinc-500 dark:text-zinc-400">{{ $log->log_name }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5"><x-admin.badge>{{ $log->event }}</x-admin.badge></td>
                            <td class="px-5 py-3.5 text-zinc-700 dark:text-zinc-300">{{ $log->description }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-zinc-600 dark:text-zinc-400">{{ $log->causer?->name ?? 'System' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-zinc-500">{{ $log->ip_address }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-zinc-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-zinc-500">No logs recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-zinc-200/80 px-5 py-3 dark:border-zinc-800">
                {{ $logs->links() }}
            </div>
        @endif
    </x-admin.card>
@endsection

