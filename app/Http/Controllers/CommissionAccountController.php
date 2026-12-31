<?php

// app/Http/Controllers/CommissionAccountController.php

namespace App\Http\Controllers;

use App\Models\CommissionMember;
use App\Services\CommissionAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CommissionAccountController extends Controller
{
    public function __construct(private CommissionAccount $accounts) {}

    /**
     * The dashboard button in the welcome email (a signed link): straight to
     * their dashboard, to log in, or to choose a password, whichever fits when
     * they press it.
     */
    public function enter(Request $request, CommissionMember $member): RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        if ($member->hasAccount()) {
            return redirect()->route('login');
        }

        $this->accounts->emailProved($member);

        return redirect()->route('teacher-commission.password');
    }

    public function create(): Response|RedirectResponse
    {
        $member = $this->accounts->waiting();

        return $member
            ? Inertia::render('auth/ChoosePassword', ['firstName' => $member->firstName(), 'email' => $member->email])
            : redirect()->route('login');
    }

    public function store(Request $request): RedirectResponse
    {
        $member = $this->accounts->waiting();

        if (! $member) {
            return redirect()->route('login');
        }

        Auth::login($this->accounts->open($member, $request->only('password', 'password_confirmation')));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
