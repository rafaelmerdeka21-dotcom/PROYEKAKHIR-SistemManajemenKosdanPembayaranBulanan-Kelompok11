<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->safe()->except(['profile_photo']);
        $previousPhotoPath = $user->profile_photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->storePublicly('profile-photos', config('filesystems.uploads.public'));

            if ($newPhotoPath === false) {
                return back()->withErrors([
                    'profile_photo' => 'Foto profil gagal disimpan. Silakan coba kembali.',
                ]);
            }

            $validated['profile_photo_path'] = $newPhotoPath;
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if (
            $newPhotoPath !== null
            && $previousPhotoPath !== null
            && ! Storage::disk(config('filesystems.uploads.public'))->delete($previousPhotoPath)
        ) {
            Log::warning('A replaced owner profile photo could not be deleted.', [
                'user_id' => $user->id,
            ]);
        }

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated')
            ->with('toast_success', 'Profil pemilik berhasil diperbarui.');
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
        $profilePhotoPath = $user->profile_photo_path;

        Auth::logout();

        $user->delete();

        if (
            $profilePhotoPath !== null
            && ! Storage::disk(config('filesystems.uploads.public'))->delete($profilePhotoPath)
        ) {
            Log::warning('A deleted owner profile photo could not be removed.', [
                'user_id' => $user->id,
            ]);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
