<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Agency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    /**
     * Profil kini bagian dari Pengaturan Akun; alamat lama dialihkan.
     */
    public function edit(): RedirectResponse
    {
        return Redirect::route('account.edit');
    }

    /**
     * Display the account settings page (password & account deletion).
     */
    public function account(Request $request): View
    {
        return view('profile.account', [
            'user' => $request->user(),
            'agencies' => Agency::active()->orderBy('name')->get(['id', 'name']),
            'targetIds' => $request->user()->targetAgencies()->pluck('agencies.id')->all(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill(collect($request->validated())->except(['photo', 'leaderboard_anonymous'])->all());

        if ($user->isPeserta()) {
            $user->leaderboard_anonymous = $request->boolean('leaderboard_anonymous');
        }

        if ($request->hasFile('photo')) {
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }

            $user->photo_path = $request->file('photo')->store('profile-photos', 'public');
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('account.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
