<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreStaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('staff.index', [
            'staff' => User::query()
                ->staff()
                ->withCount('stockMovements')
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->paginate(config('shop.per_page')),
        ]);
    }

    public function create(): View
    {
        return view('staff.create');
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        // The "hashed" cast on the model hashes the password.
        $staff = new User($request->safe()->only(['name', 'email', 'password']));

        // Forced here, never read from the request.
        $staff->forceFill([
            'role' => UserRole::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('staff.index')->with('success', "Staff account for {$staff->name} was created.");
    }

    public function deactivate(User $user): RedirectResponse
    {
        $user->deactivate();

        return redirect()->route('staff.index')
            ->with('success', "{$user->name} was deactivated and signed out. Their stock history is preserved.");
    }

    public function activate(User $user): RedirectResponse
    {
        $user->activate();

        return redirect()->route('staff.index')->with('success', "{$user->name} was reactivated.");
    }
}
