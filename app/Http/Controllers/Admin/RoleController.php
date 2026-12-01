<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AppPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $roles = Role::withCount(['users', 'permissions'])
            ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('admin.roles.index', compact('roles', 'search'));
    }

    public function create(): View
    {
        return view('admin.roles.create', ['role' => new Role]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('status', "Role \"{$role->name}\" berhasil dibuat.");
    }

    public function edit(Role $role): View
    {
        $role->load('permissions');

        return view('admin.roles.edit', compact('role'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validated($request, $role);

        if (! $this->isSystemRole($role)) {
            $role->update(['name' => $data['name']]);
        }

        if ($role->name !== AppPermissions::ROLE_ADMIN) {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        return redirect()->route('admin.roles.index')->with('status', "Role \"{$role->name}\" berhasil diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($this->isSystemRole($role)) {
            return back()->withErrors(['role' => 'Role bawaan sistem tidak dapat dihapus.']);
        }

        if ($role->users()->exists()) {
            return back()->withErrors(['role' => "Role \"{$role->name}\" masih dipakai pengguna. Pindahkan pengguna ke role lain terlebih dulu."]);
        }

        $role->delete();

        return back()->with('status', 'Role berhasil dihapus.');
    }

    /**
     * @return array{name: string, permissions?: list<string>}
     */
    private function validated(Request $request, ?Role $role = null): array
    {
        $request->merge(['name' => Str::slug((string) $request->input('name', $role?->name))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($role?->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(AppPermissions::all())],
        ]);
    }

    private function isSystemRole(Role $role): bool
    {
        return in_array($role->name, AppPermissions::SYSTEM_ROLES, true);
    }
}
