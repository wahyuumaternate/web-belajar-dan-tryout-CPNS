<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $isMahasiswaPage = $request->route('group') === AppPermissions::ROLE_MAHASISWA;
        $search = $request->string('q')->trim()->toString();
        $selectedRole = $request->string('role')->toString();
        $selectedStatus = $request->string('status')->toString();

        $baseQuery = fn () => $isMahasiswaPage
            ? User::role(AppPermissions::ROLE_MAHASISWA)
            : User::whereDoesntHave('roles', fn ($query) => $query->where('name', AppPermissions::ROLE_MAHASISWA));

        $users = $baseQuery()
            ->with('roles')
            ->when($search, fn ($query) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%")
            ))
            ->when(! $isMahasiswaPage && $selectedRole, fn ($query) => $query->role($selectedRole))
            ->when(in_array($selectedStatus, ['aktif', 'nonaktif'], true), fn ($query) => $query->where('status', $selectedStatus))
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $stats = [
            'total' => $baseQuery()->count(),
            'aktif' => $baseQuery()->where('status', 'aktif')->count(),
            'nonaktif' => $baseQuery()->where('status', 'nonaktif')->count(),
            'baru' => $baseQuery()->where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        if ($isMahasiswaPage) {
            return view('admin.users.mahasiswa', compact('users', 'stats', 'search', 'selectedStatus'));
        }

        $roles = Role::where('name', '!=', AppPermissions::ROLE_MAHASISWA)->orderBy('name')->pluck('name');

        return view('admin.users.index', compact('users', 'roles', 'stats', 'search', 'selectedRole', 'selectedStatus'));
    }

    public function create(Request $request): View
    {
        $defaultRole = $request->query('role') === AppPermissions::ROLE_MAHASISWA ? AppPermissions::ROLE_MAHASISWA : null;

        return view('admin.users.create', [
            'user' => new User(['status' => 'aktif']),
            'roles' => Role::orderBy('name')->pluck('name'),
            'defaultRole' => $defaultRole,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = new User($data);
        $user->status = $data['status'];
        $user->email_verified_at = now();
        $user->save();
        $user->syncRoles([$data['role']]);

        return redirect()->route($this->listRouteFor($data['role']))->with('status', "Pengguna \"{$user->name}\" berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $isSelf = $request->user()->is($user);

        if ($isSelf && ($data['role'] !== $user->getRoleNames()->first() || $data['status'] !== 'aktif')) {
            return back()->withInput()->withErrors(['role' => 'Anda tidak dapat mengubah role atau menonaktifkan akun Anda sendiri.']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->fill($data);
        $user->status = $data['status'];
        $user->save();
        $user->syncRoles([$data['role']]);

        return redirect()->route($this->listRouteFor($data['role']))->with('status', "Pengguna \"{$user->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $user->delete();

        return back()->with('status', 'Pengguna berhasil dihapus.');
    }

    private function listRouteFor(string $role): string
    {
        return $role === AppPermissions::ROLE_MAHASISWA ? 'admin.mahasiswa.index' : 'admin.users.index';
    }

    /**
     * @return array{name: string, email: string, nim: ?string, whatsapp: ?string, role: string, status: string, password?: ?string}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
            'nim' => ['nullable', 'required_if:role,'.AppPermissions::ROLE_MAHASISWA, 'string', 'regex:'.User::NIM_PATTERN, Rule::unique(User::class)->ignore($user?->id)],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ]);
    }
}
