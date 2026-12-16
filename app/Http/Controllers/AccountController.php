<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function index()
    {
        $user = Auth::user()->load('candidate');

        return view('pages.account', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'bio' => 'nullable|string|max:2000',
            'linkedin_url' => 'nullable|url|max:255',
            'portfolio_url' => 'nullable|url|max:255',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $user->candidate()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'bio' => $validated['bio'] ?? null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'portfolio_url' => $validated['portfolio_url'] ?? null,
            ]
        );

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $hasExistingPassword = ! empty($user->password);

        $rules = [
            'password' => ['required', 'confirmed', Password::min(8)],
        ];

        if ($hasExistingPassword) {
            $rules['current_password'] = 'required|current_password';
        }

        $request->validate($rules);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $message = $hasExistingPassword
            ? 'Password updated successfully.'
            : 'Password created successfully. You can now also log in using your email and password.';

        return back()->with('success', $message);
    }

    public function destroy(Request $request)
    {
        $user = Auth::user();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user) {
            DB::transaction(function () use ($user) {
                // Delete all user resumes and associated relational records & uploaded photos
                foreach ($user->resumes()->withTrashed()->get() as $resume) {
                    if ($resume->photo_path && ! Str::startsWith($resume->photo_path, ['http://', 'https://'])) {
                        $cleanPath = str_replace('/storage/', '', $resume->photo_path);
                        Storage::disk('public')->delete($cleanPath);
                    }

                    $resume->basicInfo()->delete();
                    $resume->experiences()->delete();
                    $resume->education()->delete();
                    $resume->skills()->delete();
                    $resume->projects()->delete();
                    $resume->certificates()->delete();
                    $resume->languages()->delete();
                    $resume->hobbies()->delete();

                    $resume->forceDelete();
                }

                // Delete candidate profile and user review
                $user->candidate()?->delete();
                $user->review()?->delete();

                // Finally delete the user
                $user->delete();
            });
        }

        return redirect()->route('home')->with('success', 'Your account and all associated resumes have been permanently deleted.');
    }
}
