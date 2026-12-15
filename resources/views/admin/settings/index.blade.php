@extends('layouts.admin')

@section('title', 'Settings')
@section('breadcrumb', 'System / Settings')

@section('content')
    <x-admin.page-header
        title="Website Settings"
        subtitle="Store configuration used across the storefront, shipping and SEO."
    />

    @can('settings.edit', 'admin')
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
    @endcan

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($settingsByGroup as $group => $settings)
            <x-admin.card :title="ucfirst($group).' Settings'" :padded="false">
                <dl class="divide-y divide-zinc-200/80 text-sm dark:divide-zinc-800">
                    @foreach ($settings as $setting)
                        @php
                            $editable = in_array($setting->type, [\App\Enums\SettingType::String, \App\Enums\SettingType::Integer, \App\Enums\SettingType::Boolean], true);
                            $name = "settings[{$group}][{$setting->key}]";
                        @endphp
                        <div class="flex items-center justify-between gap-4 px-5 py-3">
                            <dt class="font-medium text-zinc-600 dark:text-zinc-400">{{ str_replace('_', ' ', $setting->key) }}</dt>
                            <dd class="text-right">
                                @if (! $editable)
                                    <span class="font-mono text-xs text-zinc-500">{{ $setting->type === \App\Enums\SettingType::Encrypted ? '••••••••' : 'managed in code' }}</span>
                                @elseif ($setting->type === \App\Enums\SettingType::Boolean)
                                    <input type="hidden" name="{{ $name }}" value="0">
                                    <input type="checkbox" name="{{ $name }}" value="1" @checked(old("settings.{$group}.{$setting->key}", $setting->value) == '1') class="h-4 w-4 rounded">
                                @else
                                    <input
                                        type="{{ $setting->type === \App\Enums\SettingType::Integer ? 'number' : 'text' }}"
                                        name="{{ $name }}"
                                        value="{{ old("settings.{$group}.{$setting->key}", $setting->value) }}"
                                        class="w-56 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                                    >
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-admin.card>
        @endforeach
    </div>

    @can('settings.edit', 'admin')
            <div class="mt-6">
                <button type="submit" class="rounded-lg bg-zinc-950 px-5 py-2 text-sm font-semibold text-white dark:bg-white dark:text-zinc-950">Save Settings</button>
            </div>
        </form>
    @endcan
@endsection
