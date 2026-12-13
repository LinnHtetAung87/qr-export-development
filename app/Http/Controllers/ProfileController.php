<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{

    public function dashboard()
    {
        // Dashboard shows catalogue totals/recent products: admin/editor
        // only. Plain users land on their own profile instead of a 403
        // (this is the post-login HOME route).
        if (!auth()->user()->hasAnyRole(['admin', 'editor'])) {
            return redirect()->route('admin.profile.edit');
        }
        return view('dashboard');
    }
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
        $request->validate(['profile_image' => 'nullable|image|max:5120']);
        $user = $request->user();
        $profile_image = $user->profile_image;
        if ($request->hasFile('profile_image')) {
            if ($profile_image && str_starts_with($profile_image, 'storage/')) {
                Storage::disk('public')->delete(substr($profile_image, 8));
            }
            $path = $request->file('profile_image')->store('profile', 'public');
            $profile_image = 'storage/' . $path;
        }
        $user->fill($request->validated());
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->mode = $request->mode ?: ($user->mode ?: 'dark');
        $user->profile_image = $profile_image;
        $user->save();
        return redirect()->route('admin.profile.edit')->with('status', 'profile-updated');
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


    public function removeProfilePhoto($user_id)
    {
        $user = User::where('id', $user_id)->firstOrFail();
        abort_unless(auth()->id() === $user->id || auth()->user()->hasRole('admin'), 403);
        if ($user->profile_image && str_starts_with($user->profile_image, 'storage/')) {
            Storage::disk('public')->delete(substr($user->profile_image, 8));
        }
        $user->profile_image = null;
        $user->save();
        return redirect()->back()->with('success', 'Profile photo removed successfully.');
    }


    

}
