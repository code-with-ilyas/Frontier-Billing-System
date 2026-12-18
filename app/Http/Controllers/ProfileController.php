<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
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
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Upload (or replace) the user's profile photo.
     *
     * The image is center-cropped to a square and resized to 256x256
     * with GD, then stored on the public disk under avatars/. The old
     * file is deleted on replace. Requires `php artisan storage:link`.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validateWithBag('avatar', [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $path = $this->storeAvatar($request->file('avatar'), $user->id);

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->forceFill(['avatar' => $path])->save();

        return Redirect::route('profile.edit')->with('status', 'avatar-updated');
    }

    /**
     * Remove the user's profile photo.
     */
    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->forceFill(['avatar' => null])->save();
        }

        return Redirect::route('profile.edit')->with('status', 'avatar-removed');
    }

    /**
     * Center-crop an uploaded image to a square, resize to 256x256 and
     * store it on the public disk. Falls back to storing the original
     * file when GD cannot process it.
     */
    private function storeAvatar(UploadedFile $file, int $userId): string
    {
        $filename = 'avatars/'.$userId.'-'.now()->timestamp.'.jpg';
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            return $file->store('avatars', 'public');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $x = (int) (($width - $side) / 2);
        $y = (int) (($height - $side) / 2);

        $square = imagecreatetruecolor(256, 256);
        $white = imagecolorallocate($square, 255, 255, 255);
        imagefill($square, 0, 0, $white);
        imagecopyresampled($square, $source, 0, 0, $x, $y, 256, 256, $side, $side);

        ob_start();
        imagejpeg($square, null, 88);
        $binary = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($square);

        Storage::disk('public')->put($filename, $binary);

        return $filename;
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

        // The last administrator can never delete their own account,
        // otherwise nobody could manage users or settings.
        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return Redirect::route('profile.edit')
                ->with('error', 'You are the last administrator. Create another admin before deleting this account.');
        }

        Auth::logout();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
