@extends('layouts.admin')

@section('title', 'Roles & Permissions')
@section('breadcrumb', 'System / Roles & Permissions')

@section('content')
    <x-admin.page-header
        title="Roles & Permissions"
        subtitle="Configured RBAC roles and grouped permissions for the admin guard."
    />

    <div class="space-y-6">
        @foreach ($roles as $role)
            @php $granted = $role->permissions->pluck('name')->all(); $locked = $role->name === 'Super Admin'; @endphp
            <x-admin.card :title="$role->name.' — '.$role->permissions_count.' permissions'">
                @can('roles.manage', 'admin')
                    <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                        @csrf
                        @method('PUT')
                @endcan
                <div class="space-y-4">
                    @foreach ($permissionsByGroup as $group => $permissions)
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">{{ $group }}</h3>
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1.5">
                                @foreach ($permissions as $permission)
                                    <label class="flex items-center gap-1.5 text-xs">
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->name }}"
                                            @checked($locked || in_array($permission->name, $granted, true))
                                            @disabled($locked)
                                            class="h-4 w-4 rounded"
                                        >
                                        <span>{{ $permission->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @can('roles.manage', 'admin')
                        @unless ($locked)
                            <button type="submit" class="mt-4 rounded-lg bg-zinc-950 px-4 py-2 text-xs font-semibold text-white dark:bg-white dark:text-zinc-950">Save {{ $role->name }}</button>
                        @endunless
                    </form>
                @endcan
            </x-admin.card>
        @endforeach
    </div>
@endsection

