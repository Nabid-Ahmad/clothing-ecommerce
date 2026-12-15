<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RolePermissionUpdateRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(): View
    {
        $roles = Role::query()
            ->where('guard_name', 'admin')
            ->with('permissions:id,name')
            ->withCount('permissions')
            ->orderBy('name')
            ->get();

        $permissionsByGroup = Permission::query()
            ->where('guard_name', 'admin')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get()
            ->groupBy('group_name');

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissionsByGroup' => $permissionsByGroup,
        ]);
    }

    public function update(RolePermissionUpdateRequest $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'admin', 404);

        if ($role->name === 'Super Admin') {
            return back()->withErrors(['role' => 'The Super Admin role always has every permission and cannot be edited.']);
        }

        $permissions = $request->validated('permissions', []) ?? [];
        $role->syncPermissions($permissions);

        $this->activityLogger->log(
            logName: 'role',
            event: 'permissions_updated',
            description: "Updated permissions for role {$role->name} (".count($permissions).' granted).',
            causer: $request->user('admin'),
            subject: $role,
            properties: ['permissions' => $permissions],
        );

        return back()->with('status', "Permissions updated for {$role->name}.");
    }
}
