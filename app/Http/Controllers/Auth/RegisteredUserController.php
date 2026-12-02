<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pendaftaran tertutup (PRD AUTH-01): akun baru berstatus "menunggu" dan baru bisa masuk setelah disetujui super admin.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'education' => ['required', Rule::in(array_keys(User::EDUCATIONS))],
            'province' => ['required', Rule::in(config('provinces'))],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'education' => $request->education,
            'province' => $request->province,
            'password' => Hash::make($request->password),
        ]);
        $user->status = 'menunggu';
        $user->save();

        $user->assignRole(AppPermissions::ROLE_PESERTA);

        event(new Registered($user));

        return redirect()->route('login')->with('status', 'Pendaftaran terkirim. Akunmu aktif setelah disetujui admin Tongkrongan IT.');
    }
}
