<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Leave\LeaveWorkflow;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RolePermissionsController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeHead($request);

        return Inertia::render('hris/role-permissions', [
            'roles' => Role::query()->whereIn('name', ['HR Office', 'HRMO Head'])->orderBy('name')
                ->get()->map(fn (Role $role) => [
                    'id' => $role->id, 'name' => $role->name, 'create' => $role->canCreateTravel(),
                    'approve' => $role->approve_travel_requests ?? $role->name === 'HRMO Head',
                ])->values(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeHead($request);
        abort_unless(in_array($role->name, ['HR Office', 'HRMO Head'], true), 403);
        $data = $request->validate(['create' => ['required', 'boolean'], 'approve' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $role, $data): void {
            $role->forceFill([
                'create_travel_requests' => $data['create'],
                'approve_travel_requests' => $data['approve'],
            ])->save();
            LeaveWorkflow::audit($request->user(), 'travel_permissions_updated', $role, $data);
        });

        return back();
    }

    private function authorizeHead(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->role?->name === 'HRMO Head', 403);
    }
}
