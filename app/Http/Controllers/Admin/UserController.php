<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\SkdResultService;
use App\Support\AppPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Kelola pengguna: persetujuan pendaftaran tertutup, buat akun langsung, lihat detail beserta riwayat nilai, ubah,
 * nonaktifkan (PRD AUTH-01).
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $selectedRole = $request->string('role')->toString();
        $selectedStatus = $request->string('status')->toString();

        $users = User::query()
            ->with('roles')
            ->when($search, fn ($query) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
            ))
            ->when(array_key_exists($selectedRole, AppPermissions::ROLE_LABELS), fn ($query) => $query->role($selectedRole))
            ->when(array_key_exists($selectedStatus, User::STATUSES), fn ($query) => $query->where('status', $selectedStatus))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        $stats = [
            'total' => User::count(),
            'menunggu' => User::where('status', 'menunggu')->count(),
            'aktif' => User::where('status', 'aktif')->count(),
            'nonaktif' => User::where('status', 'nonaktif')->count(),
        ];

        return view('admin.users.index', compact('users', 'stats', 'search', 'selectedRole', 'selectedStatus'));
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'user' => new User(['status' => 'aktif']),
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

        return redirect()->route('admin.users.index')->with('status', "Pengguna \"{$user->name}\" berhasil ditambahkan.");
    }

    /**
     * Detail pengguna: data profil, instansi incaran, ringkasan nilai, grafik perkembangan, dan riwayat tryout.
     */
    public function show(User $user, SkdResultService $results): View
    {
        $user->load(['roles', 'targetAgencies']);

        return view('admin.users.show', [
            'user' => $user,
            'stats' => $results->summaryFor($user),
            'attempts' => QuizAttempt::finished()
                ->where('user_id', $user->id)
                ->with('quiz:id,title,slug')
                ->latest('submitted_at')
                ->paginate(20),
            'ongoingCount' => $user->quizAttempts()->where('status', 'berlangsung')->count(),
            'completedMaterialCount' => $user->completedMaterials()->count(),
            'progressHistory' => $results->progressHistory($user),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($request->user()->is($user) && ($data['role'] !== $user->getRoleNames()->first() || $data['status'] !== 'aktif')) {
            return back()->withInput()->withErrors(['role' => 'Anda tidak dapat mengubah peran atau menonaktifkan akun Anda sendiri.']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->fill($data);
        $user->status = $data['status'];
        $user->save();
        $user->syncRoles([$data['role']]);

        return redirect()->route('admin.users.index')->with('status', "Pengguna \"{$user->name}\" berhasil diperbarui.");
    }

    /**
     * Setujui pendaftar: akun aktif dan bisa masuk.
     */
    public function approve(User $user): RedirectResponse
    {
        abort_unless($user->isPending(), 404);

        $user->status = 'aktif';
        $user->save();

        return back()->with('status', "Pendaftaran \"{$user->name}\" disetujui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $user->delete();

        return back()->with('status', 'Pengguna berhasil dihapus.');
    }

    /**
     * @return array{name: string, email: string, whatsapp: ?string, education: ?string, major: ?string, province: ?string, role: string, status: string, password?: ?string}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'education' => ['nullable', Rule::in(array_keys(User::EDUCATIONS))],
            'major' => ['nullable', 'string', 'max:150'],
            'province' => ['nullable', Rule::in(config('provinces'))],
            'role' => ['required', Rule::in(AppPermissions::SYSTEM_ROLES)],
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ]);
    }
}
