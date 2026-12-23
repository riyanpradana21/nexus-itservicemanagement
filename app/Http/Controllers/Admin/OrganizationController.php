<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class OrganizationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $organizations = Organization::withCount(['units', 'users', 'tickets', 'projects'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->organizationIds()))
            ->orderBy('name')
            ->paginate(12);

        return view('admin.organizations.index', compact('organizations'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Organization::class);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:40', 'unique:organizations,code'],
            'type' => ['required', 'in:' . implode(',', array_keys(Organization::TYPES))],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ]);

        Organization::create($validated);

        return back()->with('success', 'Organisasi berhasil ditambahkan.');
    }

    public function show(Organization $organization)
    {
        Gate::authorize('view', $organization);
        $organization->load(['units' => fn ($q) => $q->orderBy('unit_type')->orderBy('name'), 'users.roles']);
        $roles = Role::orderBy('name')->get();

        return view('admin.organizations.show', compact('organization', 'roles'));
    }

    public function storeUnit(Request $request, Organization $organization)
    {
        Gate::authorize('update', $organization);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:40'],
            'unit_type' => ['required', 'in:' . implode(',', array_keys(OrganizationUnit::UNIT_TYPES))],
        ]);

        $organization->units()->create($validated);

        return back()->with('success', 'Unit kerja berhasil ditambahkan.');
    }

    public function users(Request $request)
    {
        $user = auth()->user();
        $users = User::with(['roles', 'organizations'])
            ->when(! $user->isSuperAdmin(), function ($q) use ($user) {
                $orgIds = $user->organizationIds();
                $q->where(function ($sub) use ($orgIds) {
                    $sub->whereIn('default_organization_id', $orgIds)
                        ->orWhereHas('organizations', fn ($o) => $o->whereIn('organizations.id', $orgIds));
                });
            })
            ->orderBy('name')
            ->paginate(15);

        $organizations = Organization::when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->organizationIds()))->orderBy('name')->get();
        $roles = Role::when(! $user->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', Role::SUPER_ADMIN))->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'organizations', 'roles'));
    }

    public function storeUser(Request $request)
    {
        $actor = auth()->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8'],
            'organization_id' => ['required', 'exists:organizations,id'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        if (! $actor->isSuperAdmin() && ! $actor->belongsToOrganization((int) $validated['organization_id'])) {
            abort(403);
        }

        $role = Role::findOrFail($validated['role_id']);
        if (! $actor->isSuperAdmin() && $role->slug === Role::SUPER_ADMIN) {
            abort(403);
        }

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'password' => Hash::make($validated['password']),
            'default_organization_id' => $validated['organization_id'],
            'is_active' => true,
        ]);

        $newUser->organizations()->syncWithoutDetaching([
            $validated['organization_id'] => ['is_primary' => true, 'joined_at' => now()],
        ]);
        $newUser->roles()->attach($role->id, ['organization_id' => $role->slug === Role::SUPER_ADMIN ? null : $validated['organization_id']]);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }
}
