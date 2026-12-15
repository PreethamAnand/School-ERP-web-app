<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }

        $sampleAccounts = User::query()
            ->with(['school', 'assignedClasses'])
            ->orderBy('school_id')
            ->orderByRaw("FIELD(role, 'principal', 'teacher')")
            ->orderBy('email')
            ->get();

        return view('auth.login', [
            'sampleAccounts' => $sampleAccounts,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->only('email', 'password'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->with('error', 'Sign-in failed. Please check your email and password.');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        return $this->redirectForUser($user)
            ->with('success', "Welcome back, {$user->name}.");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'You have been signed out.');
    }

    private function redirectForUser(User $user): RedirectResponse
    {
        if ($user->isPrincipal()) {
            return redirect()->intended(route('principal.requests.index'));
        }

        return redirect()->intended(route('teacher.attendance.index'));
    }
}
