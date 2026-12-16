<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Models\User;
use App\Services\ResumeSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('resumes.index');
        }

        return view('pages.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $remember = $request->boolean('remember', true);

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            if (Auth::user()->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'));
            }

            return redirect()->intended(route('resumes.index'));
        }

        return back()->withErrors([
            'email' => 'These credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('resumes.index');
        }

        return view('pages.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        // Convert guest resume draft from session or form input if present
        $draft = session()->pull('guest_resume');
        if (! $draft && $request->filled('guest_resume')) {
            $decoded = json_decode($request->input('guest_resume'), true);
            if (is_array($decoded)) {
                $draft = $decoded;
            }
        }

        if ($draft && is_array($draft) && ! empty($draft['data'])) {
            $resume = Resume::create([
                'user_id' => $user->id,
                'title' => $draft['title'] ?? 'My First Resume',
                'name' => $draft['title'] ?? 'My First Resume',
                'template' => $draft['template'] ?? 'classic',
                'color' => $draft['color'] ?? '#3b82f6',
                'section_order' => $draft['section_order'] ?? null,
                'data' => $draft['data'] ?? [],
            ]);

            app(ResumeSyncService::class)->syncToRelational($resume);

            return redirect()->route('resumes.edit', $resume)->with('success', 'Your resume draft was saved to your new account!');
        }

        return redirect()->route('resumes.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
